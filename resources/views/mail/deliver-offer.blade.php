<x-mail::message>
# {{ $offerTitle }}

{{ $intro }}

<x-mail::button :url="$accessUrl">
{{ $buttonText }}
</x-mail::button>
</x-mail::message>
