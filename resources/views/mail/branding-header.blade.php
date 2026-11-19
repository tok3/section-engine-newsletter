@if($audienceBrandName || $audienceLogoUrl || $audienceAccentColor)
<table data-sea-audience-brand width="100%" cellpadding="0" cellspacing="0" role="presentation" @if($audienceAccentColor) style="border-top: 4px solid {{ $audienceAccentColor }}; margin-bottom: 24px;" @else style="margin-bottom: 24px;" @endif>
<tr><td>
@if($audienceLogoUrl)
<img src="{{ $audienceLogoUrl }}" alt="{{ $audienceBrandName ?? '' }}" style="display: block; max-height: 64px; max-width: 240px;">
@endif
@if($audienceBrandName)
<strong>{{ $audienceBrandName }}</strong>
@endif
</td></tr>
</table>
@endif
