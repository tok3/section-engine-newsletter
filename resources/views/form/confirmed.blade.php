@if($includeStyles)@include('section-engine-audience::form.styles')@endif
<div class="sea-newsletter" lang="{{ $locale }}">
    <div class="sea-newsletter__message" role="status" tabindex="-1" data-sea-newsletter-confirmed @if($autofocus) autofocus @endif>{{ $message }}</div>
</div>
@if($includeScript)@include('section-engine-audience::form.script')@endif
