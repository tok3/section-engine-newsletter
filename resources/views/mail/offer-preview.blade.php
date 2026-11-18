<x-mail::message>
# {{ __('section-engine-audience::offers.test_mail_heading', [], $audienceLocale) }}

{{ __('section-engine-audience::offers.test_mail_text', ['offer' => $offerTitle], $audienceLocale) }}

<x-mail::button :url="$syntheticAccessUrl">
{{ __('section-engine-audience::offers.test_mail_button', [], $audienceLocale) }}
</x-mail::button>

{{ __('section-engine-audience::offers.test_mail_synthetic', [], $audienceLocale) }}
</x-mail::message>
