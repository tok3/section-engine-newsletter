<div class="sea-audience-proof">
    <style>
        .sea-audience-proof { display: grid; gap: 1.5rem; color: inherit; }
        .sea-audience-proof h1, .sea-audience-proof h2, .sea-audience-proof h3, .sea-audience-proof p { margin: 0; }
        .sea-audience-proof__intro { display: grid; gap: .35rem; }
        .sea-audience-proof__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 24rem), 1fr)); gap: 1rem; }
        .sea-audience-proof__card { display: grid; gap: 1rem; padding: 1.25rem; border: 1px solid color-mix(in srgb, currentColor 16%, transparent); border-radius: .75rem; break-inside: avoid; }
        .sea-audience-proof__card--wide { grid-column: 1 / -1; }
        .sea-audience-proof__facts { display: grid; grid-template-columns: minmax(9rem, .45fr) minmax(0, 1fr); gap: .55rem 1rem; margin: 0; }
        .sea-audience-proof__facts dt { font-weight: 650; }
        .sea-audience-proof__facts dd { min-width: 0; margin: 0; overflow-wrap: anywhere; }
        .sea-audience-proof__consent { margin: 0; padding: .85rem 1rem; border-inline-start: .25rem solid currentColor; white-space: pre-wrap; overflow-wrap: anywhere; }
        .sea-audience-proof__timeline { display: grid; gap: 1rem; margin: 0; padding: 0; list-style: none; }
        .sea-audience-proof__event { display: grid; grid-template-columns: minmax(9rem, auto) minmax(0, 1fr); gap: .25rem 1rem; padding-inline-start: 1rem; border-inline-start: .2rem solid color-mix(in srgb, currentColor 24%, transparent); }
        .sea-audience-proof__event time { font-variant-numeric: tabular-nums; }
        .sea-audience-proof__event-body { display: grid; gap: .25rem; }
        .sea-audience-proof__event-details { display: flex; flex-wrap: wrap; gap: .2rem 1rem; margin: 0; }
        .sea-audience-proof__event-details div { display: flex; gap: .3rem; overflow-wrap: anywhere; }
        .sea-audience-proof__event-details dt { font-weight: 650; }
        .sea-audience-proof__event-details dd { margin: 0; }
        @media (max-width: 48rem) {
            .sea-audience-proof__facts, .sea-audience-proof__event { grid-template-columns: 1fr; }
        }
        @media print {
            .sea-audience-proof__card { border-color: #bbb; }
        }
    </style>

    <header class="sea-audience-proof__intro">
        <h1>{{ __('section-engine-audience::proof.title') }}</h1>
        <p>{{ __('section-engine-audience::proof.subtitle') }}</p>
    </header>

    <section class="sea-audience-proof__card" aria-labelledby="sea-audience-proof-contact">
        <h2 id="sea-audience-proof-contact">{{ __('section-engine-audience::proof.contact') }}</h2>
        <dl class="sea-audience-proof__facts">
            <dt>{{ __('section-engine-audience::proof.email') }}</dt><dd>{{ $proof['contact']['email'] }}</dd>
            <dt>{{ __('section-engine-audience::proof.reference') }}</dt><dd>{{ $proof['contact']['reference'] }}</dd>
            <dt>{{ __('section-engine-audience::proof.locale') }}</dt><dd>{{ $proof['contact']['locale'] }}</dd>
            <dt>{{ __('section-engine-audience::proof.created_at') }}</dt><dd>{{ $proof['contact']['created_at'] ?? '—' }}</dd>
            <dt>{{ __('section-engine-audience::proof.verified_at') }}</dt><dd>{{ $proof['contact']['verified_at'] ?? '—' }}</dd>
        </dl>
    </section>

    <section aria-labelledby="sea-audience-proof-subscriptions">
        <h2 id="sea-audience-proof-subscriptions">{{ __('section-engine-audience::proof.subscriptions') }}</h2>
        <div class="sea-audience-proof__grid">
            @forelse($proof['subscriptions'] as $subscription)
                <article class="sea-audience-proof__card">
                    <h3>{{ $subscription['list'] }}</h3>
                    <dl class="sea-audience-proof__facts">
                        <dt>{{ __('section-engine-audience::proof.status') }}</dt><dd>{{ $subscription['status'] }}</dd>
                        <dt>{{ __('section-engine-audience::proof.requested_at') }}</dt><dd>{{ $subscription['requested_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.confirmed_at') }}</dt><dd>{{ $subscription['confirmed_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.unsubscribed_at') }}</dt><dd>{{ $subscription['unsubscribed_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.locale') }}</dt><dd>{{ $subscription['locale'] }}</dd>
                        <dt>{{ __('section-engine-audience::proof.source_page') }}</dt><dd>{{ $subscription['source_page'] }}</dd>
                        <dt>{{ __('section-engine-audience::proof.source_url') }}</dt>
                        <dd>
                            @if($subscription['source_url_is_safe'])
                                <a href="{{ $subscription['source_url'] }}" rel="noreferrer">{{ $subscription['source_url'] }}</a>
                            @else
                                {{ $subscription['source_url'] ?? '—' }}
                            @endif
                        </dd>
                        <dt>{{ __('section-engine-audience::proof.source_tag') }}</dt><dd>{{ $subscription['tag'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.consent_hash') }}</dt><dd>{{ $subscription['consent_hash'] }}</dd>
                        <dt>{{ __('section-engine-audience::proof.requested_ip') }}</dt><dd>{{ $subscription['requested_ip'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.confirmed_ip') }}</dt><dd>{{ $subscription['confirmed_ip'] ?? '—' }}</dd>
                    </dl>
                    <div>
                        <h3>{{ __('section-engine-audience::proof.consent_text') }}</h3>
                        <blockquote class="sea-audience-proof__consent">{{ $subscription['consent_text'] }}</blockquote>
                    </div>
                </article>
            @empty
                <p>{{ __('section-engine-audience::proof.no_subscriptions') }}</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="sea-audience-proof-claims">
        <h2 id="sea-audience-proof-claims">{{ __('section-engine-audience::proof.claims') }}</h2>
        <div class="sea-audience-proof__grid">
            @forelse($proof['claims'] as $claim)
                <article class="sea-audience-proof__card">
                    <h3>{{ $claim['offer'] }}</h3>
                    <dl class="sea-audience-proof__facts">
                        <dt>{{ __('section-engine-audience::proof.status') }}</dt><dd>{{ $claim['status'] }}</dd>
                        <dt>{{ __('section-engine-audience::proof.requested_at') }}</dt><dd>{{ $claim['requested_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.confirmed_at') }}</dt><dd>{{ $claim['confirmed_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.fulfilled_at') }}</dt><dd>{{ $claim['fulfilled_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.expired_at') }}</dt><dd>{{ $claim['expired_at'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.delivery_status') }}</dt><dd>{{ $claim['delivery_status'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.source_tag') }}</dt><dd>{{ $claim['source_tag'] ?? '—' }}</dd>
                        <dt>{{ __('section-engine-audience::proof.source_url') }}</dt>
                        <dd>
                            @if($claim['source_url_is_safe'])
                                <a href="{{ $claim['source_url'] }}" rel="noreferrer">{{ $claim['source_url'] }}</a>
                            @else
                                {{ $claim['source_url'] ?? '—' }}
                            @endif
                        </dd>
                    </dl>
                </article>
            @empty
                <p>{{ __('section-engine-audience::proof.no_claims') }}</p>
            @endforelse
        </div>
    </section>

    <section class="sea-audience-proof__card sea-audience-proof__card--wide" aria-labelledby="sea-audience-proof-timeline">
        <h2 id="sea-audience-proof-timeline">{{ __('section-engine-audience::proof.timeline') }}</h2>
        <ol class="sea-audience-proof__timeline">
            @forelse($proof['timeline'] as $event)
                <li class="sea-audience-proof__event">
                    <time>{{ $event['at'] }}</time>
                    <div class="sea-audience-proof__event-body">
                        <strong>{{ $event['title'] }}</strong>
                        <span>{{ $event['context'] }}</span>
                        @if($event['details'])
                            <dl class="sea-audience-proof__event-details">
                                @foreach($event['details'] as $label => $value)
                                    <div><dt>{{ $label }}:</dt><dd>{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </li>
            @empty
                <li>{{ __('section-engine-audience::proof.no_events') }}</li>
            @endforelse
        </ol>
    </section>
</div>
