@php($id = 'newsletter-'.$data['form_id'])
@if($includeStyles)@include('section-engine-audience::form.styles')@endif
@if(isset($feedback['form_id']))<span id="newsletter-{{ $feedback['form_id'] }}"></span>@endif
<div class="sea-newsletter sea-newsletter--{{ $variant }}" id="newsletter-{{ $data['list'] }}-{{ $data['instance'] }}" lang="{{ $data['locale'] }}">
    @isset($branding)@include('section-engine-audience::form.branding', ['branding' => $branding, 'list' => $list])@endisset
    @if($preview)<small class="sea-newsletter__preview">{{ __('section-engine-audience::newsletter.preview', ['list' => $list->name], $data['locale']) }}{{ $data['tag'] ? ', Tag: '.$data['tag'] : '' }}</small>@endif
    <form class="sea-newsletter__form" id="{{ $id }}" action="{{ $formAction ?? url(trim(config('audience.route_prefix'), '/').'/subscribe') }}" method="post" data-sea-newsletter-form data-error-message="{{ __('section-engine-audience::newsletter.network_error', [], $data['locale']) }}">
        @if($includeCsrf ?? true)<input type="hidden" name="_token" value="{{ csrf_token() }}" @disabled($preview)>@endif
        <input type="hidden" name="context" value="{{ $encryptedContext }}" @disabled($preview)>
        <div class="sea-newsletter__honeypot" aria-hidden="true">
            <label for="{{ $id }}-website">{{ __('section-engine-audience::newsletter.website', [], $data['locale']) }}</label>
            <input id="{{ $id }}-website" type="text" name="website" tabindex="-1" autocomplete="off" @disabled($preview)>
        </div>
        <div class="sea-newsletter__field sea-newsletter__field--email">
            <label class="sea-newsletter__label" for="{{ $id }}-email">{{ __('section-engine-audience::newsletter.email', [], $data['locale']) }}</label>
            <input class="sea-newsletter__input" id="{{ $id }}-email" type="email" name="email" autocomplete="email" maxlength="254" value="{{ $feedback['email'] ?? '' }}" @if(isset($feedback['errors']['email'])) aria-invalid="true" autofocus @endif required aria-describedby="{{ $id }}-email-error" @disabled($preview)>
            <div class="sea-newsletter__error" id="{{ $id }}-email-error" data-error="email">{{ implode(' ', $feedback['errors']['email'] ?? []) }}</div>
        </div>
        <p class="sea-newsletter__consent" id="{{ $id }}-consent-text">{{ $consent }}</p>
        @if(config('audience.require_checkbox'))
            <div class="sea-newsletter__field sea-newsletter__field--checkbox">
                <input class="sea-newsletter__checkbox" id="{{ $id }}-consent" type="checkbox" name="consent" value="1" required @if(isset($feedback['errors']['consent'])) aria-invalid="true" autofocus @endif aria-describedby="{{ $id }}-consent-text {{ $id }}-consent-error" @disabled($preview)>
                <label class="sea-newsletter__label" for="{{ $id }}-consent">{{ $checkboxLabel }}</label>
                <div class="sea-newsletter__error" id="{{ $id }}-consent-error" data-error="consent">{{ implode(' ', $feedback['errors']['consent'] ?? []) }}</div>
            </div>
        @endif
        <button class="sea-newsletter__button" type="submit" @disabled($preview)>{{ __('section-engine-audience::newsletter.subscribe', [], $data['locale']) }}</button>
        <div class="sea-newsletter__message" id="{{ $id }}-status" role="status" aria-live="polite" tabindex="-1" data-sea-newsletter-status @if(isset($feedback['message']) || isset($feedback['errors']['context'])) autofocus @endif>{{ $feedback['message'] ?? implode(' ', $feedback['errors']['context'] ?? []) }}</div>
    </form>
</div>
@if($includeScript)@include('section-engine-audience::form.script')@endif
