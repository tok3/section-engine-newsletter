<?php

namespace Tok3\SectionEngineAudience\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Tok3\SectionEngineAudience\Contracts\ListMembershipReader;
use Tok3\SectionEngineAudience\Data\ListMembership;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;

final readonly class ListAudience implements ListMembershipReader
{
    public function __construct(private UnsubscribeUrlGenerator $unsubscribeUrls) {}

    /** @return iterable<ListMembership> */
    public function confirmed(NewsletterList $list, ?CarbonImmutable $confirmedBefore = null): iterable
    {
        $query = $list->subscriptions()->getQuery()->where('status', SubscriptionStatus::Confirmed);
        if ($confirmedBefore !== null) {
            $query->where('confirmed_at', '<=', $confirmedBefore->utc());
        }

        return $this->iterate($query);
    }

    /** @return iterable<ListMembership> */
    public function all(NewsletterList $list): iterable
    {
        return $this->iterate($list->subscriptions()->getQuery());
    }

    /**
     * @param  Builder<Subscription>  $query
     * @return iterable<ListMembership>
     */
    private function iterate(Builder $query): iterable
    {
        foreach ($query->with(['contact', 'events'])->lazyById(200) as $subscription) {
            yield new ListMembership(
                email: $subscription->contact->email,
                status: $subscription->status,
                requestedAt: $subscription->requested_at,
                confirmedAt: $subscription->confirmed_at,
                unsubscribedAt: $subscription->unsubscribed_at,
                sourceTag: $subscription->tag,
                sourcePageId: $subscription->source_page_id,
                sourceUrl: $subscription->source_url,
                locale: $subscription->source_locale,
                contactReference: $subscription->contact->public_reference,
                subscriptionReference: 'subscription:'.$subscription->id,
                proofReferences: $subscription->events->map(
                    fn ($event): string => 'event:'.$event->id,
                )->all(),
                unsubscribeUrl: $this->unsubscribeUrls->for($subscription),
            );
        }
    }
}
