@if(!empty($branding['audienceLogoUrl']) || !empty($branding['audienceBrandName']))
<div class="sea-newsletter__brand" data-sea-audience-brand @if(!empty($branding['audienceAccentColor'])) style="--sea-brand-accent: {{ $branding['audienceAccentColor'] }}" @endif>
    @if(!empty($branding['audienceLogoUrl']))
        <img class="sea-newsletter__brand-logo" src="{{ $branding['audienceLogoUrl'] }}" alt="{{ $branding['audienceBrandName'] ?? $list->name }}" @if(!empty($branding['audienceLogoWidth'])) width="{{ $branding['audienceLogoWidth'] }}" @endif>
    @else
        <strong class="sea-newsletter__brand-name">{{ $branding['audienceBrandName'] }}</strong>
    @endif
</div>
@endif
