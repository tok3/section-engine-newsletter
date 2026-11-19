<x-section-engine-audience-mail-message :brand-name="$audienceBrandName" :logo-url="$audienceLogoUrl" :logo-width="$audienceLogoWidth" :accent-color="$audienceAccentColor">
# {{ $offerTitle }}

{{ $intro }}

<x-mail::button :url="$confirmationUrl">
{{ $buttonText }}
</x-mail::button>

@include('section-engine-audience::mail.branding-footer')
</x-section-engine-audience-mail-message>
