<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Database\Eloquent\Builder;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;

final class UnsubscribeSyncCandidates
{
    /** @return Builder<Subscription> */
    public function query(NewsletterList $list, UnsubscribeSyncInput $input): Builder
    {
        $query = $list->subscriptions()->getQuery()->where('status', SubscriptionStatus::Confirmed);
        if ($input->mode === UnsubscribeSyncMode::UnsubscribeSupplied) {
            return $query->whereHas('contact', fn (Builder $contact): Builder => $contact->whereIn('email', $input->emails));
        }

        $query->where('confirmed_at', '<=', $input->cutoff?->utc());
        if ($input->emails !== []) {
            $query->whereDoesntHave('contact', fn (Builder $contact): Builder => $contact->whereIn('email', $input->emails));
        }

        return $query;
    }
}
