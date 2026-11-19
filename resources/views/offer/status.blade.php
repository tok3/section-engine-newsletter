@if($includeStyles)@include('section-engine-audience::form.styles')@endif
<div class="sea-newsletter sea-audience-offer{{ $standalone ? ' sea-newsletter--page' : '' }}" id="{{ $anchor }}" lang="{{ $locale }}">
    <div class="sea-newsletter__message sea-audience-offer__status" role="status" aria-live="polite" tabindex="-1" data-sea-newsletter-success data-sea-audience-success autofocus>
        @if($standalone)
            <h1 class="sea-newsletter__title sea-audience-offer__title">{{ $title }}</h1>
        @else
            <h2 class="sea-newsletter__title sea-audience-offer__title">{{ $title }}</h2>
        @endif
        <p class="sea-newsletter__text sea-audience-offer__text">{{ $message }}</p>
    </div>
</div>
@if($includeScript)@include('section-engine-audience::form.script')@endif
