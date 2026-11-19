<x-mail::message>
@include('section-engine-audience::mail.branding-header')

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
</x-mail::message>
