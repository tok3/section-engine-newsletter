<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\ExternalRedirectConfiguration;
use Tok3\SectionEngineAudience\Enums\ExternalMappingSource;

final class ExternalMappingConfiguration
{
    public function emailMappingAvailable(): bool
    {
        return (bool) config('audience.allow_personal_data_in_urls', false)
            && Gate::allows('audience.map-personal-data');
    }

    /** @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function validateForEditor(array $config): array
    {
        $configuration = ExternalRedirectConfiguration::fromArray($config);
        $mapsEmail = collect($configuration->mappings)
            ->contains(fn ($mapping): bool => $mapping->source === ExternalMappingSource::Email);

        if ($mapsEmail && ! $this->emailMappingAvailable()) {
            throw ValidationException::withMessages([
                'delivery_config.mappings' => __('section-engine-audience::offers.validation.personal_data_forbidden'),
            ]);
        }

        return $configuration->toArray();
    }

    /** @return array<string, string> */
    public function sourceOptions(): array
    {
        $sources = [
            ExternalMappingSource::Fixed->value,
            ExternalMappingSource::ContactReference->value,
            ExternalMappingSource::OfferKey->value,
            ExternalMappingSource::ListKey->value,
            ExternalMappingSource::SourceTag->value,
            ExternalMappingSource::ClaimReference->value,
        ];
        if ($this->emailMappingAvailable()) {
            $sources[] = ExternalMappingSource::Email->value;
        }

        return collect($sources)->mapWithKeys(fn (string $source): array => [
            $source => __('section-engine-audience::offers.mapping_sources.'.$source),
        ])->all();
    }
}
