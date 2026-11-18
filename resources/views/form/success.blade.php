@if($includeStyles)@include('section-engine-audience::form.styles')@endif
@php
    $email = isset($email) && $email !== '' ? $email : null;
    $at = $email === null ? false : mb_strpos($message, $email);
@endphp
<div class="sea-newsletter" @isset($anchor) id="{{ $anchor }}" @endisset lang="{{ $locale }}">
    <div class="sea-newsletter__message" id="newsletter-{{ $formId }}" role="status" aria-live="polite" tabindex="-1" data-sea-newsletter-success autofocus>
        @if(!empty($title))<h2 class="sea-newsletter__title">{{ $title }}</h2>@endif
        <p class="sea-newsletter__text">@if($at === false){{ $message }}@else{{ mb_substr($message, 0, $at) }}<mark class="sea-newsletter__email">{{ $email }}</mark>{{ mb_substr($message, $at + mb_strlen($email)) }}@endif</p>
        @if(!empty($changeUrl) && !empty($changeLabel))
            <p class="sea-newsletter__change"><a href="{{ $changeUrl }}" data-sea-newsletter-change>{{ $changeLabel }}</a></p>
        @endif
    </div>
</div>
@if($includeScript)@include('section-engine-audience::form.script')@endif
