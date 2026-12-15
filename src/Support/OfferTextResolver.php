<?php

namespace Tok3\SectionEngineAudience\Support;

use Tok3\SectionEngineAudience\Models\AudienceSettings;
use Tok3\SectionEngineAudience\Models\Offer;

final class OfferTextResolver
{
    /** @return array<string, string> */
    public function forOffer(Offer $offer, string $locale): array
    {
        $resolved = $this->packageDefaults($locale);
        $resolved['heading'] = $offer->title;
        $settings = AudienceSettings::current();
        $standard = is_array($settings->offer_copy[$locale] ?? null) ? $settings->offer_copy[$locale] : [];
        $overrides = is_array($offer->copy[$locale] ?? null) ? $offer->copy[$locale] : [];

        foreach ([$standard, $overrides] as $layer) {
            foreach ($layer as $key => $value) {
                if (is_string($key) && is_string($value) && trim($value) !== '') {
                    $resolved[$key] = trim($value);
                }
            }
        }

        $resolved = collect($resolved)
            ->map(fn (string $value): string => strtr($value, [
                '{Titel}' => $offer->title,
                '{Title}' => $offer->title,
            ]))
            ->all();
        $resolved['heading'] = $offer->title;

        return $resolved;
    }

    /** @return array<string, string> */
    public function packageDefaults(string $locale): array
    {
        return collect([
            'heading',
            'intro',
            'cta',
            'consent_label',
            'confirmation_subject',
            'confirmation_intro',
            'result_text',
            'delivery_subject',
            'delivery_intro',
            'button_text',
            'download_title',
            'download_text',
            'download_button',
            'download_home',
        ])->mapWithKeys(fn (string $key): array => [
            $key => (string) __('section-engine-audience::offers.defaults.'.$key, [], $locale),
        ])->all();
    }
}
