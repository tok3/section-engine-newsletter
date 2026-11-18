<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncResult;
use Tok3\SectionEngineAudience\Enums\SubscriptionEventType;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Events\SubscriptionUnsubscribed;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;

final readonly class ExecuteUnsubscribeSync
{
    public function __construct(
        private PreviewUnsubscribeSync $previewer,
        private SectionEngineAccess $access,
    ) {}

    public function handle(
        NewsletterList $list,
        UnsubscribeSyncInput $input,
        Authenticatable $admin,
        RequestProof $proof,
    ): UnsubscribeSyncResult {
        abort_unless($this->access->allows($admin), 403);
        if ($input->previewToken === null || ! hash_equals($this->previewer->tokenFor($input), $input->previewToken)) {
            throw ValidationException::withMessages([
                'preview_token' => 'Preview the unchanged input before executing reconciliation.',
            ]);
        }

        $preview = $this->previewer->handle($list, $input);
        $changed = DB::transaction(function () use ($list, $input, $admin, $proof): array {
            $subscriptions = $this->candidates($list, $input)->lockForUpdate()->get();
            $changed = [];
            foreach ($subscriptions as $subscription) {
                $subscription->forceFill([
                    'status' => SubscriptionStatus::Unsubscribed,
                    'unsubscribed_at' => now(),
                    'unsubscribed_ip' => $proof->ip,
                ])->save();
                $subscription->events()->create([
                    'type' => SubscriptionEventType::UnsubscribedViaSync,
                    'tag' => $subscription->tag,
                    'source_page_id' => $subscription->source_page_id,
                    'source_url' => $subscription->source_url,
                    'ip' => $proof->ip,
                    'user_agent' => $proof->userAgent,
                    'meta' => [
                        'actor_id' => (string) $admin->getAuthIdentifier(),
                        'source_note' => $input->sourceNote,
                        'mode' => $input->mode->value,
                        'input_hash' => $input->fingerprint(),
                    ],
                ]);
                $changed[] = $subscription;
            }

            DB::afterCommit(function () use ($changed): void {
                foreach ($changed as $subscription) {
                    SubscriptionUnsubscribed::dispatch($subscription);
                }
            });

            return $changed;
        });

        return new UnsubscribeSyncResult(
            unsubscribed: count($changed),
            unknownAddresses: $preview->unknownAddresses,
            alreadyUnsubscribed: $preview->alreadyUnsubscribed,
        );
    }

    /** @return Builder<Subscription> */
    private function candidates(NewsletterList $list, UnsubscribeSyncInput $input): Builder
    {
        $query = $list->subscriptions()->getQuery()->where('status', SubscriptionStatus::Confirmed);
        if ($input->mode === UnsubscribeSyncMode::UnsubscribeSupplied) {
            return $query->whereHas('contact', fn (Builder $contact): Builder => $contact->whereIn('email', $input->emails));
        }

        $query->where('confirmed_at', '<=', $input->cutoff);
        if ($input->emails !== []) {
            $query->whereDoesntHave('contact', fn (Builder $contact): Builder => $contact->whereIn('email', $input->emails));
        }

        return $query;
    }
}
