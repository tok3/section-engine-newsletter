<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Models\AudienceSettings;

final class MailBranding
{
    /** @return array{audienceBrandName: ?string, audienceLogoUrl: ?string, audienceLogoWidth: ?int, audienceAccentColor: ?string, audienceFooter: ?string} */
    public function forLocale(string $locale): array
    {
        $settings = AudienceSettings::current();
        $brandName = $this->nonEmptyString($settings->mail_brand_name)
            ?? $this->nonEmptyString(config('audience.mail.brand_name'));
        $logoPath = $this->nonEmptyString($settings->mail_logo_path);
        $logoUrl = $logoPath === null
            ? $this->nonEmptyString(config('audience.mail.logo_url'))
            : Storage::disk((string) config('audience.mail.logo_disk', 'public'))->url($logoPath);
        if ($logoUrl !== null && Str::startsWith($logoUrl, '/')) {
            $logoUrl = rtrim((string) config('app.url'), '/').'/'.ltrim($logoUrl, '/');
        }
        $logoWidth = filter_var(
            $settings->mail_logo_width ?? config('audience.mail.logo_width'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 280]],
        );
        $accentColor = $this->nonEmptyString($settings->mail_accent_color)
            ?? $this->nonEmptyString(config('audience.mail.accent_color'));
        $footerConfig = $settings->mail_footer ?? config('audience.mail.footer');
        $footer = is_array($footerConfig)
            ? FormContext::localized($footerConfig, $locale)
            : $this->nonEmptyString($footerConfig);

        if ($accentColor !== null && preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{6})\z/i', $accentColor) !== 1) {
            $accentColor = null;
        }

        return [
            'audienceBrandName' => $brandName,
            'audienceLogoUrl' => $logoUrl,
            'audienceLogoWidth' => $logoWidth === false ? null : $logoWidth,
            'audienceAccentColor' => $accentColor,
            'audienceFooter' => $footer,
        ];
    }

    private function nonEmptyString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
