<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;

class EditOffer extends EditRecord
{
    protected static string $resource = OfferResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['delivery_type'] ?? null) === DeliveryType::ExternalRedirect->value) {
            $data['delivery_config']['external_url'] = $data['delivery_config']['url'] ?? null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['consent_mode'] ?? null) === ConsentMode::NoList->value) {
            $data['list_id'] = null;
        }
        if (($data['delivery_type'] ?? null) === DeliveryType::ExternalRedirect->value) {
            $data['delivery_config']['url'] = $data['delivery_config']['external_url'] ?? null;
            unset($data['delivery_config']['external_url']);
            $data['delivery_config'] = app(ExternalMappingConfiguration::class)->validateForEditor($data['delivery_config']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    public function getTitle(): string
    {
        return $this->offer()->title;
    }

    public function getHeading(): Htmlable
    {
        return view('section-engine-audience::filament.offers.detail-heading', [
            'offer' => $this->offer(),
        ]);
    }

    public function getSubheading(): ?string
    {
        $offer = $this->offer();
        $list = $offer->list_id === null
            ? __('section-engine-audience::offers.create.no_list')
            : $offer->list->name;
        $resource = match ($offer->delivery_type) {
            DeliveryType::PrivateFile => basename((string) ($offer->delivery_config['path'] ?? '')),
            default => (string) ($offer->delivery_config['url'] ?? ''),
        };

        return __('section-engine-audience::offers.detail_subheading', ['list' => $list, 'resource' => $resource]);
    }

    private function offer(): Offer
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Offer, 404);

        return $record;
    }
}
