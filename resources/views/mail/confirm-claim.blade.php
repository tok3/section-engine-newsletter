<x-mail::message>
# {{ $offerTitle }}

{{ $intro }}

<x-mail::button :url="$confirmationUrl">
{{ $buttonText }}
</x-mail::button>
</x-mail::message>
