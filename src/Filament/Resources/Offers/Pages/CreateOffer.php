<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages;

use Filament\Resources\Pages\CreateRecord;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;

class CreateOffer extends CreateRecord
{
    protected static string $resource = OfferResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['list_id'] = ($data['consent_mode'] ?? null) === ConsentMode::NoList->value ? null : ($data['list_id'] ?? null);
        if (($data['delivery_type'] ?? null) === DeliveryType::PrivateFile->value) {
            $data['delivery_config']['disk'] = config('audience.private_disk');
        } elseif (($data['delivery_type'] ?? null) === DeliveryType::ExternalRedirect->value) {
            $data['delivery_config']['url'] = $data['delivery_config']['external_url'] ?? null;
            unset($data['delivery_config']['external_url']);
            $data['delivery_config'] = app(ExternalMappingConfiguration::class)->validateForEditor($data['delivery_config']);
        }

        return $data;
    }
}
