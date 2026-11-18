<?php

namespace Tok3\SectionEngineAudience\Data;

use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Enums\ExternalMappingSource;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Offer;

final readonly class ExternalParameterMapping
{
    public function __construct(
        public string $parameter,
        public ExternalMappingSource $source,
        public ?string $value = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $parameter = is_string($data['parameter'] ?? null) ? trim($data['parameter']) : '';
        $source = is_string($data['source'] ?? null) ? ExternalMappingSource::tryFrom($data['source']) : null;
        $value = is_string($data['value'] ?? null) ? $data['value'] : null;

        if ($parameter === '' || mb_strlen($parameter) > 128 || preg_match('/[\x00-\x1F\x7F]/u', $parameter) === 1 || $source === null) {
            throw self::invalid();
        }

        if ($source === ExternalMappingSource::Fixed && ($value === null || mb_strlen($value) > 2048 || preg_match('/[\x00-\x1F\x7F]/u', $value) === 1)) {
            throw self::invalid();
        }

        return new self($parameter, $source, $source === ExternalMappingSource::Fixed ? $value : null);
    }

    /** @return array{parameter: string, source: string, value?: string} */
    public function toArray(): array
    {
        $data = ['parameter' => $this->parameter, 'source' => $this->source->value];
        if ($this->source === ExternalMappingSource::Fixed) {
            $data['value'] = (string) $this->value;
        }

        return $data;
    }

    public function resolve(Claim $claim): string
    {
        return match ($this->source) {
            ExternalMappingSource::Fixed => (string) $this->value,
            ExternalMappingSource::ContactReference => $claim->contact->public_reference,
            ExternalMappingSource::OfferKey => $claim->offer_key_snapshot,
            ExternalMappingSource::ListKey => $claim->list_key_snapshot ?? '',
            ExternalMappingSource::SourceTag => $claim->source_tag ?? '',
            ExternalMappingSource::ClaimReference => $claim->fulfilment_key ?? throw self::invalidValue(),
            ExternalMappingSource::Email => $claim->contact->email,
        };
    }

    public function preview(Offer $offer): string
    {
        return match ($this->source) {
            ExternalMappingSource::Fixed => (string) $this->value,
            ExternalMappingSource::ContactReference => 'contact_test_01HZX4YJ9Q',
            ExternalMappingSource::OfferKey => $offer->key,
            ExternalMappingSource::ListKey => $offer->list_id === null ? 'list_test' : $offer->list->key,
            ExternalMappingSource::SourceTag => 'source_test',
            ExternalMappingSource::ClaimReference => 'claim_test_01HZX4YJ9Q',
            ExternalMappingSource::Email => 'synthetic@example.test',
        };
    }

    private static function invalid(): ValidationException
    {
        return ValidationException::withMessages([
            'delivery_config.mappings' => __('section-engine-audience::offers.validation.external_mapping'),
        ]);
    }

    private static function invalidValue(): ValidationException
    {
        return ValidationException::withMessages([
            'delivery_config.mappings' => __('section-engine-audience::offers.validation.external_mapping_value'),
        ]);
    }
}
