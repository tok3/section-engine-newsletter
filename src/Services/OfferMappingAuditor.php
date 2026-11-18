<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\Auth;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\OfferMappingAudit;

final class OfferMappingAuditor
{
    public function record(Offer $offer): void
    {
        if (! $offer->wasRecentlyCreated && ! $offer->wasChanged(['delivery_type', 'delivery_config'])) {
            return;
        }

        $before = $offer->wasRecentlyCreated ? null : $this->snapshot(
            $offer->getRawOriginal('delivery_type'),
            $this->decode($offer->getRawOriginal('delivery_config')),
        );
        $after = $this->snapshot($offer->delivery_type, $offer->delivery_config);
        if ($before === $after || ($before === null && $after === null)) {
            return;
        }

        OfferMappingAudit::query()->create([
            'offer_id' => $offer->id,
            'actor_identifier' => Auth::id() === null ? null : (string) Auth::id(),
            'ip' => app()->bound('request') ? request()->ip() : null,
            'user_agent' => app()->bound('request') ? request()->userAgent() : null,
            'before_mapping' => $before,
            'after_mapping' => $after,
            'created_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $config
     * @return array<string, mixed>|null
     */
    private function snapshot(DeliveryType|string|null $type, array $config): ?array
    {
        $value = $type instanceof DeliveryType ? $type->value : $type;
        if ($value !== DeliveryType::ExternalRedirect->value) {
            return null;
        }

        return [
            'mode' => $config['mode'] ?? 'anonymous',
            'mappings' => is_array($config['mappings'] ?? null) ? array_values($config['mappings']) : [],
            'personal_data_acknowledged' => ($config['personal_data_acknowledged'] ?? false) === true,
        ];
    }

    /** @return array<string, mixed> */
    private function decode(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value)) {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
