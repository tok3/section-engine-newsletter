@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page" aria-labelledby="audience-access-expired-title">
    <h1 class="sea-newsletter__title" id="audience-access-expired-title">{{ __('section-engine-audience::offers.access_expired_title') }}</h1>
    <p class="sea-newsletter__text">{{ $message }}</p>
    @if($offerUrl !== null)
        <p><a class="sea-newsletter__button" href="{{ $offerUrl }}">{{ $requestAgain }}</a></p>
    @else
        <p class="sea-newsletter__text">{{ $requestAgainUnavailable }}</p>
    @endif
</section>
