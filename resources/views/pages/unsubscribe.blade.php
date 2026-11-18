@if(config('section-engine-audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page">
    <h1 class="sea-newsletter__title">{{ $title }}</h1>
    <p class="sea-newsletter__text">{{ $text ?? '' }}</p>
    <form method="post" action="{{ request()->fullUrl() }}">
        @csrf
        <button class="sea-newsletter__button" type="submit">{{ $buttonLabel }}</button>
    </form>
</section>
