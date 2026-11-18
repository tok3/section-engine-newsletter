<?php

namespace Tok3\SectionEngineAudience\Services;

use Tok3\SectionEngineAudience\Data\ExternalRedirectConfiguration;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Offer;

final class ExternalUrlBuilder
{
    public function build(Offer $offer, Claim $claim): string
    {
        $configuration = ExternalRedirectConfiguration::fromArray($offer->delivery_config);
        $claim->loadMissing('contact');

        return $configuration->withValues(array_map(
            fn ($mapping): string => $mapping->resolve($claim),
            $configuration->mappings,
        ));
    }

    public function preview(Offer $offer): string
    {
        $offer->loadMissing('list');

        return $this->previewConfiguration(
            $offer->delivery_config,
            $offer->key,
            $offer->list_id === null ? null : $offer->list->key,
        );
    }

    /** @param array<string, mixed> $config */
    public function previewConfiguration(array $config, string $offerKey, ?string $listKey): string
    {
        $configuration = ExternalRedirectConfiguration::fromArray($config, syntheticPreview: true);

        return $configuration->withValues(array_map(
            fn ($mapping): string => $mapping->previewValue($offerKey, $listKey),
            $configuration->mappings,
        ));
    }
}
