@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page">
    @isset($branding)@include('section-engine-audience::form.branding', ['branding' => $branding, 'list' => $subscription->list])@endisset
    <h1 class="sea-newsletter__title">{{ $title }}</h1>
    @if($expired)
        <p class="sea-newsletter__text sea-newsletter__message">{{ $expiredMessage }}</p>
        {!! $form !!}
    @else
        <p class="sea-newsletter__text">{{ $text ?? '' }}</p>
        <form method="post" action="{{ route('section-engine-audience.confirm', ['subscription' => $subscription, 'token' => $token]) }}">
            @csrf
            <button class="sea-newsletter__button" type="submit">{{ $confirmLabel }}</button>
        </form>
    @endif
</section>
