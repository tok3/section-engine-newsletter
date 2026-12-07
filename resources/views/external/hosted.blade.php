@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page">
    @include('section-engine-audience::form.branding', ['branding' => $branding, 'list' => $list])
    <h1 class="sea-newsletter__title">{{ $list->name }}</h1>
    @if(filled($list->description))
        <p class="sea-newsletter__text">{{ $list->description }}</p>
    @endif
    {!! $form !!}
</section>
@include('section-engine-audience::form.script')
