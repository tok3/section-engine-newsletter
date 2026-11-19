<x-section-engine-audience-mail-message :brand-name="$audienceBrandName" :logo-url="$audienceLogoUrl" :logo-width="$audienceLogoWidth" :accent-color="$audienceAccentColor">
# {{ __('section-engine-audience::offers.test_mail_heading', [], $audienceLocale) }}

{{ __('section-engine-audience::offers.test_mail_text', ['offer' => $offerTitle], $audienceLocale) }}

<x-mail::button :url="$syntheticAccessUrl">
{{ __('section-engine-audience::offers.test_mail_button', [], $audienceLocale) }}
</x-mail::button>

{{ __('section-engine-audience::offers.test_mail_synthetic', [], $audienceLocale) }}

@include('section-engine-audience::mail.branding-footer')
</x-section-engine-audience-mail-message>
