<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Database\Eloquent\Builder;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncPreview;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Models\NewsletterList;

final class PreviewUnsubscribeSync
{
    public function __construct(
        private readonly UnsubscribeSyncCandidates $candidates,
        private readonly UnsubscribeSyncPreviewToken $tokens,
    ) {}

    public function handle(NewsletterList $list, UnsubscribeSyncInput $input): UnsubscribeSyncPreview
    {
        $known = $list->subscriptions()->getQuery()
            ->whereHas('contact', fn (Builder $query): Builder => $query->whereIn('email', $input->emails))
            ->with('contact')
            ->get();
        $knownEmails = $known->pluck('contact.email')->unique()->all();
        $candidateIds = $this->candidates->query($list, $input)->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $confirmedSubscriptions = $list->subscriptions()->where('status', SubscriptionStatus::Confirmed)->count();
        $requiresHighImpactConfirmation = $input->mode === UnsubscribeSyncMode::KeepSupplied
            && $confirmedSubscriptions > 0
            && count($candidateIds) * 2 > $confirmedSubscriptions;

        if ($input->mode === UnsubscribeSyncMode::UnsubscribeSupplied) {
            $alreadyUnsubscribed = $known->where('status', SubscriptionStatus::Unsubscribed)->count();
            $notConfirmed = $known->where('status', SubscriptionStatus::Pending)->count();
            $protectedAfterCutoff = 0;
        } else {
            $alreadyUnsubscribed = 0;
            $notConfirmed = $list->subscriptions()->where('status', SubscriptionStatus::Pending)->count();
            $protectedAfterCutoff = $list->subscriptions()
                ->where('status', SubscriptionStatus::Confirmed)
                ->where('confirmed_at', '>', $input->cutoff?->utc())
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
            willUnsubscribe: count($candidateIds),
            alreadyUnsubscribed: $alreadyUnsubscribed,
            notConfirmed: $notConfirmed,
            protectedAfterCutoff: $protectedAfterCutoff,
            confirmedSubscriptions: $confirmedSubscriptions,
            requiresHighImpactConfirmation: $requiresHighImpactConfirmation,
            token: $this->tokens->issue($list, $input, $candidateIds),
        );
    }
}
