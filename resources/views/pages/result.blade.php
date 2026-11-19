@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page">
    <h1 class="sea-newsletter__title" tabindex="-1" autofocus>{{ $title ?? $message }}</h1>
    @isset($title)
        <p class="sea-newsletter__text sea-newsletter__message" role="status">{{ $message }}</p>
    @endisset
    @if(!empty($returnUrl))
        <p><a class="sea-newsletter__button" href="{{ $returnUrl }}">{{ $returnLabel }}</a></p>
    @endif
</section>
