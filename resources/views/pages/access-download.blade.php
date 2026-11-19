@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page" aria-labelledby="audience-access-download-title">
    <h1 class="sea-newsletter__title" id="audience-access-download-title">{{ $title }}</h1>
    <p class="sea-newsletter__text">{{ $text }}</p>
    <p><a class="sea-newsletter__button" href="{{ $downloadUrl }}">{{ $downloadButton }}</a></p>
    <p><a href="{{ $homeUrl }}">{{ $homeLabel }}</a></p>
</section>
