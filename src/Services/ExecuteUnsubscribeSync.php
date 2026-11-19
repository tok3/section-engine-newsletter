<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncResult;
use Tok3\SectionEngineAudience\Enums\SubscriptionEventType;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Events\SubscriptionUnsubscribed;
use Tok3\SectionEngineAudience\Models\NewsletterList;

final readonly class ExecuteUnsubscribeSync
{
    public function __construct(
        private PreviewUnsubscribeSync $previewer,
        private UnsubscribeSyncCandidates $candidates,
        private UnsubscribeSyncPreviewToken $tokens,
        private SectionEngineAccess $access,
    ) {}

    public function handle(
        NewsletterList $list,
        UnsubscribeSyncInput $input,
        Authenticatable $admin,
        RequestProof $proof,
    ): UnsubscribeSyncResult {
        abort_unless($this->access->allows($admin), 403);
        if ($input->previewToken === null || ! $this->tokens->matchesScope($list, $input, $input->previewToken)) {
            throw ValidationException::withMessages([
                'preview_token' => 'Preview the unchanged input before executing reconciliation.',
            ]);
        }

        $preview = $this->previewer->handle($list, $input);
        if ($preview->requiresHighImpactConfirmation && ! $input->highImpactConfirmed) {
            throw ValidationException::withMessages([
                'high_impact_confirmation' => __('section-engine-audience::sync.errors.high_impact_confirmation'),
            ]);
        }
        $inputHash = $input->fingerprint();
        $changed = DB::transaction(function () use ($list, $input, $inputHash, $admin, $proof): array {
            $subscriptions = $this->candidates->query($list, $input)->lockForUpdate()->get();
            $candidateIds = $subscriptions->pluck('id')->map(fn ($id): int => (int) $id)->all();
            if ($candidateIds !== [] && ! $this->tokens->matchesCandidates((string) $input->previewToken, $candidateIds)) {
                throw ValidationException::withMessages([
                    'preview_token' => 'The affected subscriptions changed. Calculate a new preview before executing reconciliation.',
                ]);
            }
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
                        'input_hash' => $inputHash,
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
}
