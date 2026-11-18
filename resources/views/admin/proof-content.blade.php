<h1>{{ __('section-engine-audience::admin.proof') }}: {{ $contact->email }}</h1>
@foreach($contact->subscriptions as $subscription)
<section><h2>{{ $subscription->list->name }} · {{ $subscription->status->label() }}</h2>
<p>{!! app(\Tok3\SectionEngineAudience\Support\SourcePage::class)->html($subscription) !!}</p>
<pre>{{ json_encode($subscription->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
<h3>{{ __('section-engine-audience::admin.history') }}</h3>
@foreach($subscription->events as $event)
<pre>{{ json_encode($event->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
@endforeach
</section>
@endforeach
@foreach($contact->claims as $claim)
<section>
    <h2>{{ $claim->offer_title_snapshot }}</h2>
    <dl>
        <dt>Status</dt><dd>{{ $claim->status->value }}</dd>
        <dt>{{ __('section-engine-audience::admin.requested_at') }}</dt><dd>{{ $claim->requested_at }}</dd>
        <dt>{{ __('section-engine-audience::admin.source') }}</dt><dd>{{ $claim->source_tag ?? '—' }}</dd>
        <dt>{{ __('section-engine-audience::offers.deliveries') }}</dt><dd>{{ $claim->delivery?->status?->value ?? '—' }}</dd>
    </dl>
    <h3>{{ __('section-engine-audience::admin.history') }}</h3>
    @foreach($claim->events as $event)
        <pre>{{ json_encode($event->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    @endforeach
</section>
@endforeach
