<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Database\Eloquent\Builder;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncPreview;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;

final class PreviewUnsubscribeSync
{
    public function handle(NewsletterList $list, UnsubscribeSyncInput $input): UnsubscribeSyncPreview
    {
        $known = $list->subscriptions()->getQuery()
            ->whereHas('contact', fn (Builder $query): Builder => $query->whereIn('email', $input->emails))
            ->with('contact')
            ->get();
        $knownEmails = $known->pluck('contact.email')->unique()->all();

        if ($input->mode === UnsubscribeSyncMode::UnsubscribeSupplied) {
            $willUnsubscribe = $known->where('status', SubscriptionStatus::Confirmed)->count();
            $alreadyUnsubscribed = $known->where('status', SubscriptionStatus::Unsubscribed)->count();
            $notConfirmed = $known->where('status', SubscriptionStatus::Pending)->count();
            $protectedAfterCutoff = 0;
        } else {
            $willUnsubscribe = $this->modeBCandidates($list, $input)->count();
            $alreadyUnsubscribed = 0;
            $notConfirmed = $list->subscriptions()->where('status', SubscriptionStatus::Pending)->count();
            $protectedAfterCutoff = $list->subscriptions()
                ->where('status', SubscriptionStatus::Confirmed)
                ->where('confirmed_at', '>', $input->cutoff)
                ->count();
        }

        return new UnsubscribeSyncPreview(
            inputRows: $input->inputRows,
            validAddresses: $input->validAddresses,
            duplicateRows: $input->duplicateRows,
            invalidRows: $input->invalidRows,
            blankRows: $input->blankRows,
            unknownAddresses: count(array_diff($input->emails, $knownEmails)),
            knownAddresses: count($knownEmails),
            willUnsubscribe: $willUnsubscribe,
            alreadyUnsubscribed: $alreadyUnsubscribed,
            notConfirmed: $notConfirmed,
            protectedAfterCutoff: $protectedAfterCutoff,
            token: $this->tokenFor($input),
        );
    }

    public function tokenFor(UnsubscribeSyncInput $input): string
    {
        return hash_hmac('sha256', $input->fingerprint(), (string) config('app.key'));
    }

    /** @return Builder<Subscription> */
    private function modeBCandidates(NewsletterList $list, UnsubscribeSyncInput $input): Builder
    {
        $query = $list->subscriptions()->getQuery()
            ->where('status', SubscriptionStatus::Confirmed)
            ->where('confirmed_at', '<=', $input->cutoff);

        if ($input->emails !== []) {
            $query->whereDoesntHave('contact', fn (Builder $contact): Builder => $contact->whereIn('email', $input->emails));
        }

        return $query;
    }
}
