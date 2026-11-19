@if(config('audience.styles', true))@include('section-engine-audience::form.styles')@endif
<section class="sea-newsletter sea-newsletter--page" aria-labelledby="audience-claim-confirm-title">
    <h1 class="sea-newsletter__title" id="audience-claim-confirm-title">{{ $title }}</h1>
    <p class="sea-newsletter__text">{{ $text }}</p>
    <form method="post" action="{{ $action ?? route('section-engine-audience.claim.confirm', ['claim' => $claim, 'verifier' => $verifier]) }}">
        @csrf
        <button class="sea-newsletter__button" type="submit">{{ $buttonText }}</button>
    </form>
</section>
