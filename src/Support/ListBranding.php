<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Models\NewsletterList;

final class ListBranding
{
    public function __construct(private readonly MailBranding $mailBranding) {}

    /** @return array{audienceBrandName: ?string, audienceLogoUrl: ?string, audienceLogoWidth: ?int, audienceAccentColor: ?string, audienceFooter: ?string} */
    public function forList(NewsletterList $list, string $locale): array
    {
        $branding = $this->mailBranding->forLocale($locale);
        $brandName = $this->nonEmptyString($list->brand_name);
        $logoPath = $this->nonEmptyString($list->brand_logo_path);
        $accentColor = $this->nonEmptyString($list->brand_accent_color);

        if ($brandName !== null) {
            $branding['audienceBrandName'] = $brandName;
        }
        if ($logoPath !== null) {
            $logoUrl = Storage::disk((string) config('audience.branding.disk', 'public'))->url($logoPath);
            if (Str::startsWith($logoUrl, '/')) {
                $logoUrl = rtrim((string) config('app.url'), '/').'/'.ltrim($logoUrl, '/');
            }
            $branding['audienceLogoUrl'] = $logoUrl;
            $branding['audienceBrandName'] ??= $list->name;
        }
        if ($accentColor !== null && preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{6})\z/i', $accentColor) === 1) {
            $branding['audienceAccentColor'] = $accentColor;
        }

        return $branding;
    }

    private function nonEmptyString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
