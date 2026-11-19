@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page" aria-labelledby="audience-claim-result-title">
    <h1 class="sea-newsletter__title" id="audience-claim-result-title">{{ $title }}</h1>
    <p class="sea-newsletter__text">{{ $message }}</p>
    @if($accessUrl)
        <p><a class="sea-newsletter__button" href="{{ $accessUrl }}">{{ $buttonText }}</a></p>
    @elseif($returnUrl)
        <p><a class="sea-newsletter__button" href="{{ $returnUrl }}">{{ $returnLabel }}</a></p>
    @endif
</section>
