<section aria-labelledby="audience-access-expired-title">
    <h1 id="audience-access-expired-title">{{ __('section-engine-audience::offers.access_expired_title') }}</h1>
    <p>{{ $message }}</p>
    @if($offerUrl !== null)
        <p><a href="{{ $offerUrl }}">{{ $requestAgain }}</a></p>
    @else
        <p>{{ $requestAgainUnavailable }}</p>
    @endif
</section>
