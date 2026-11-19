@php($id = 'leadmagnet-'.$data['form_id'])
@if($includeStyles)@include('section-engine-audience::form.styles')@endif
<div class="sea-newsletter sea-newsletter--{{ $variant }} sea-audience-offer sea-audience-offer--{{ $variant }}{{ $standalone ? ' sea-newsletter--page' : '' }}" id="{{ $anchor }}" lang="{{ $data['locale'] }}" aria-labelledby="{{ $id }}-title">
    @if($preview)<small class="sea-newsletter__preview sea-audience-offer__preview">{{ __('section-engine-audience::offers.preview', ['offer' => $offer->title], $data['locale']) }}</small>@endif
    <form class="sea-newsletter__form sea-audience-offer__form" id="{{ $id }}" action="{{ route('section-engine-audience.claim.request', ['offer' => $offer->key]) }}" method="post" data-sea-newsletter-form data-sea-audience-form @if($standalone) data-sea-audience-page @endif data-error-message="{{ __('section-engine-audience::newsletter.network_error', [], $data['locale']) }}">
        @if($standalone)
            <h1 class="sea-newsletter__title sea-audience-offer__title" id="{{ $id }}-title">{{ $heading }}</h1>
        @else
            <h2 class="sea-newsletter__title sea-audience-offer__title" id="{{ $id }}-title">{{ $heading }}</h2>
        @endif
        <p class="sea-newsletter__text sea-audience-offer__intro">{{ $intro }}</p>
        <input type="hidden" name="_token" value="{{ csrf_token() }}" @disabled($preview)>
        <input type="hidden" name="context" value="{{ $encryptedContext }}" @disabled($preview)>
        <div class="sea-newsletter__honeypot sea-audience-offer__honeypot" aria-hidden="true">
            <label for="{{ $id }}-website">{{ __('section-engine-audience::newsletter.website', [], $data['locale']) }}</label>
            <input id="{{ $id }}-website" type="text" name="website" tabindex="-1" autocomplete="off" @disabled($preview)>
        </div>
        <div class="sea-newsletter__field sea-newsletter__field--email sea-audience-offer__field sea-audience-offer__field--email">
            <label class="sea-newsletter__label sea-audience-offer__label" for="{{ $id }}-email">{{ __('section-engine-audience::newsletter.email', [], $data['locale']) }}</label>
            <input class="sea-newsletter__input sea-audience-offer__input" id="{{ $id }}-email" type="email" name="email" autocomplete="email" maxlength="254" value="{{ $feedback['email'] ?? '' }}" @if(isset($feedback['errors']['email'])) aria-invalid="true" autofocus @endif required aria-describedby="{{ $id }}-email-error" @disabled($preview)>
            <div class="sea-newsletter__error sea-audience-offer__error" id="{{ $id }}-email-error" data-error="email">{{ implode(' ', $feedback['errors']['email'] ?? []) }}</div>
        </div>
        @if($requiredMode)
            <p class="sea-newsletter__consent sea-audience-offer__consent" id="{{ $id }}-consent-text">{{ $consent }}</p>
            <div class="sea-newsletter__field sea-newsletter__field--checkbox sea-audience-offer__field sea-audience-offer__field--checkbox">
                <input class="sea-newsletter__checkbox sea-audience-offer__checkbox" id="{{ $id }}-consent" type="checkbox" name="consent" value="1" required @if(isset($feedback['errors']['consent'])) aria-invalid="true" autofocus @endif aria-describedby="{{ $id }}-consent-text {{ $id }}-consent-error" @disabled($preview)>
                <label class="sea-newsletter__label sea-audience-offer__label" for="{{ $id }}-consent">{{ $requiredConsentLabel }}</label>
                <div class="sea-newsletter__error sea-audience-offer__error" id="{{ $id }}-consent-error" data-error="consent">{{ implode(' ', $feedback['errors']['consent'] ?? []) }}</div>
            </div>
        @elseif($optionalMode)
            <p class="sea-newsletter__consent sea-audience-offer__consent" id="{{ $id }}-list-text">{{ $consent }}</p>
            <div class="sea-newsletter__field sea-newsletter__field--checkbox sea-audience-offer__field sea-audience-offer__field--checkbox">
                <input class="sea-newsletter__checkbox sea-audience-offer__checkbox" id="{{ $id }}-list" type="checkbox" name="subscribe_to_list" value="1" aria-describedby="{{ $id }}-list-text {{ $id }}-list-error" @disabled($preview)>
                <label class="sea-newsletter__label sea-audience-offer__label" for="{{ $id }}-list">{{ $optionalConsentLabel }}</label>
                <div class="sea-newsletter__error sea-audience-offer__error" id="{{ $id }}-list-error" data-error="subscribe_to_list">{{ implode(' ', $feedback['errors']['subscribe_to_list'] ?? []) }}</div>
            </div>
        @endif
        <button class="sea-newsletter__button sea-audience-offer__button" type="submit" @disabled($preview)>{{ $cta }}</button>
        <div class="sea-newsletter__message sea-audience-offer__status" id="{{ $id }}-status" role="status" aria-live="polite" tabindex="-1" data-sea-newsletter-status data-sea-audience-status @if(isset($feedback['errors']['context'])) autofocus @endif>{{ implode(' ', $feedback['errors']['context'] ?? []) }}</div>
    </form>
</div>
@if($includeScript)@include('section-engine-audience::form.script')@endif
