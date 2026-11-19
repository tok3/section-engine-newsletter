<?php

namespace Tok3\SectionEngineAudience\Support;

use DateTimeInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\ClaimEvent;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Models\SubscriptionEvent;

final readonly class ContactProofPresenter
{
    public function __construct(private SourcePage $sourcePage) {}

    /** @return array<string, mixed> */
    public function present(Contact $contact): array
    {
        $contact->loadMissing([
            'subscriptions.events',
            'subscriptions.list',
            'claims.offer',
            'claims.delivery',
            'claims.events',
        ]);

        return [
            'contact' => [
                'email' => $contact->email,
                'reference' => $contact->public_reference,
                'locale' => $contact->locale,
                'verified_at' => $this->date($contact->verified_at),
                'created_at' => $this->date($contact->created_at),
            ],
            'subscriptions' => $contact->subscriptions
                ->map(fn (Subscription $subscription): array => $this->subscription($subscription))
                ->all(),
            'claims' => $contact->claims
                ->map(fn (Claim $claim): array => $this->claim($claim))
                ->all(),
            'timeline' => $this->timeline($contact),
        ];
    }

    /** @return array<string, mixed> */
    private function subscription(Subscription $subscription): array
    {
        return [
            'list' => $subscription->list->name,
            'status' => $subscription->status->label(),
            'requested_at' => $this->date($subscription->requested_at),
            'confirmed_at' => $this->date($subscription->confirmed_at),
            'unsubscribed_at' => $this->date($subscription->unsubscribed_at),
            'locale' => $subscription->source_locale,
            'source_page' => $this->sourcePage->label($subscription),
            'source_url' => $subscription->source_url,
            'source_url_is_safe' => $this->safeUrl($subscription->source_url),
            'tag' => $subscription->tag,
            'consent_text' => $subscription->consent_text_snapshot,
            'consent_hash' => $subscription->consent_hash,
            'requested_ip' => $subscription->requested_ip,
            'requested_user_agent' => $subscription->requested_user_agent,
            'confirmed_ip' => $subscription->confirmed_ip,
            'confirmed_user_agent' => $subscription->confirmed_user_agent,
        ];
    }

    /** @return array<string, mixed> */
    private function claim(Claim $claim): array
    {
        return [
            'offer' => $claim->offer_title_snapshot,
            'status' => __('section-engine-audience::proof.claim_status.'.$claim->status->value),
            'requested_at' => $this->date($claim->requested_at),
            'confirmed_at' => $this->date($claim->confirmed_at),
            'fulfilled_at' => $this->date($claim->fulfilled_at),
            'expired_at' => $this->date($claim->expired_at),
            'source_tag' => $claim->source_tag,
            'source_url' => $claim->source_url,
            'source_url_is_safe' => $this->safeUrl($claim->source_url),
            'delivery_status' => $claim->delivery
                ? __('section-engine-audience::proof.delivery_status_values.'.$claim->delivery->status->value)
                : null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function timeline(Contact $contact): array
    {
        $entries = new Collection;

        foreach ($contact->subscriptions as $subscription) {
            foreach ($subscription->events as $event) {
                $entries->push($this->subscriptionEvent($subscription, $event));
            }
        }
        foreach ($contact->claims as $claim) {
            foreach ($claim->events as $event) {
                $entries->push($this->claimEvent($claim, $event));
            }
        }

        return $entries
            ->sortBy(fn (array $entry): string => $entry['sort_at'].'-'.$entry['sort_scope'].'-'.str_pad((string) $entry['sort_id'], 12, '0', STR_PAD_LEFT))
            ->map(fn (array $entry): array => Arr::except($entry, ['sort_at', 'sort_scope', 'sort_id']))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function subscriptionEvent(Subscription $subscription, SubscriptionEvent $event): array
    {
        $type = $event->type->value;
        $meta = is_array($event->getAttribute('meta')) ? $event->getAttribute('meta') : [];
        $action = is_string($meta['action'] ?? null) ? $meta['action'] : null;
        $translation = $type === 'admin_action' && $action
            ? 'events.subscription.admin_'.$action
            : 'events.subscription.'.$type;

        return $this->event(
            event: $event,
            title: __('section-engine-audience::proof.'.$translation),
            context: $subscription->list->name,
            meta: $meta,
            scope: 'subscription',
        );
    }

    /** @return array<string, mixed> */
    private function claimEvent(Claim $claim, ClaimEvent $event): array
    {
        return $this->event(
            event: $event,
            title: __('section-engine-audience::proof.events.claim.'.$event->type),
            context: $claim->offer_title_snapshot,
            meta: is_array($event->meta) ? $event->meta : [],
            scope: 'claim',
        );
    }

    /**
     * @param  SubscriptionEvent|ClaimEvent  $event
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function event(object $event, string $title, string $context, array $meta, string $scope): array
    {
        $details = array_filter([
            __('section-engine-audience::proof.ip') => $event->ip,
            __('section-engine-audience::proof.user_agent') => $event->user_agent,
            __('section-engine-audience::proof.admin') => $this->scalar($meta['actor_id'] ?? null),
            __('section-engine-audience::proof.note') => $this->scalar($meta['source_note'] ?? null),
            __('section-engine-audience::proof.sync_mode') => $this->translatedScalar('sync_mode_values', $meta['mode'] ?? null),
        ], fn (mixed $value): bool => filled($value));

        return [
            'at' => $this->date($event->created_at),
            'title' => $title,
            'context' => $context,
            'details' => $details,
            'sort_at' => $event->created_at->format('Y-m-d H:i:s.u'),
            'sort_scope' => $scope,
            'sort_id' => $event->id,
        ];
    }

    private function translatedScalar(string $group, mixed $value): ?string
    {
        $value = $this->scalar($value);

        return $value === null ? null : __('section-engine-audience::proof.'.$group.'.'.$value);
    }

    private function scalar(mixed $value): ?string
    {
        return is_string($value) || is_numeric($value) ? (string) $value : null;
    }

    private function date(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format('d.m.Y, H:i:s T') : null;
    }

    private function safeUrl(?string $url): bool
    {
        return is_string($url)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
