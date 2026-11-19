<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
@if($logoUrl || $brandName || $accentColor)
<span data-sea-audience-brand style="display: inline-block;@if($accentColor) border-bottom: 4px solid {{ $accentColor }}; padding-bottom: 12px;@endif">
@if($logoUrl)
<img src="{{ $logoUrl }}" alt="{{ $brandName ?? config('app.name') }}" @if($logoWidth) width="{{ $logoWidth }}" @endif style="display: block; height: auto; max-height: 80px; max-width: 100%; width: {{ $logoWidth ? $logoWidth.'px' : 'auto' }};">
@else
{{ $brandName ?? config('app.name') }}
@endif
</span>
@else
{{ config('app.name') }}
@endif
</x-mail::header>
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
