<x-section-engine-audience-mail-message :brand-name="$audienceBrandName" :logo-url="$audienceLogoUrl" :accent-color="$audienceAccentColor">
# {{ $greeting }}

{{ $listText }}

{{ $intro }}

<x-mail::button :url="$confirmationUrl">
{{ $confirmLabel }}
</x-mail::button>

{{ $fallbackLabel }}

[{{ $confirmationUrl }}]({{ $confirmationUrl }})

{{ $ignoreNotice }}

@include('section-engine-audience::mail.branding-footer')
</x-section-engine-audience-mail-message>
