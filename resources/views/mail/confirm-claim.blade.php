<x-mail::message>
@include('section-engine-audience::mail.branding-header')

# {{ $offerTitle }}

{{ $intro }}

<x-mail::button :url="$confirmationUrl">
{{ $buttonText }}
</x-mail::button>

@include('section-engine-audience::mail.branding-footer')
</x-mail::message>
