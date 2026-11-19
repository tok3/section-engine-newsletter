<?php

namespace Tok3\SectionEngineAudience\Support;

final class MailBranding
{
    /** @return array{audienceBrandName: ?string, audienceLogoUrl: ?string, audienceLogoWidth: ?int, audienceAccentColor: ?string, audienceFooter: ?string} */
    public function forLocale(string $locale): array
    {
        $brandName = $this->nonEmptyString(config('audience.mail.brand_name'));
        $logoUrl = $this->nonEmptyString(config('audience.mail.logo_url'));
        $logoWidth = filter_var(
            config('audience.mail.logo_width'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 280]],
        );
        $accentColor = $this->nonEmptyString(config('audience.mail.accent_color'));
        $footerConfig = config('audience.mail.footer');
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
