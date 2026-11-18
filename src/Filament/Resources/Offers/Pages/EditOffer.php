<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Tok3\SectionEngineAudience\Actions\Offers\DuplicateOffer;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;
use Tok3\SectionEngineAudience\Services\SendOfferTestMail;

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
        if (($data['delivery_type'] ?? null) === DeliveryType::ExternalRedirect->value) {
            $data['delivery_config']['url'] = $data['delivery_config']['external_url'] ?? null;
            unset($data['delivery_config']['external_url']);
            $data['delivery_config'] = app(ExternalMappingConfiguration::class)->validateForEditor($data['delivery_config']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('new_episode')->label(__('section-engine-audience::offers.new_episode'))->schema([
                TextInput::make('title')->required(),
                Select::make('delivery_type')->options([
                    DeliveryType::PrivateFile->value => __('section-engine-audience::offers.delivery_types.private_file'),
                    DeliveryType::InternalRedirect->value => __('section-engine-audience::offers.delivery_types.internal_redirect'),
                    DeliveryType::ExternalRedirect->value => __('section-engine-audience::offers.delivery_types.external_redirect'),
                ])->required(),
                TextInput::make('path_or_url')->required(),
            ])->action(function (array $data): void {
                $type = DeliveryType::from($data['delivery_type']);
                $config = $type === DeliveryType::PrivateFile
                    ? ['disk' => config('audience.private_disk'), 'path' => $data['path_or_url']]
                    : ['url' => $data['path_or_url']];
                $duplicate = app(DuplicateOffer::class)->handle($this->offer(), $data['title'], DeliveryInput::validated($type, $config));
                $this->redirect(OfferResource::getUrl('edit', ['record' => $duplicate]));
            }),
            Action::make('send_test_mail')->label(__('section-engine-audience::offers.send_test_mail'))->schema([
                TextInput::make('email')->email()->required(),
                TextInput::make('locale')->default((string) config('section-engine.locales.default', 'de'))->required(),
            ])->action(fn (array $data) => app(SendOfferTestMail::class)->handle($this->offer(), $data['email'], $data['locale'])),
            DeleteAction::make(),
        ];
    }

    private function offer(): Offer
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Offer, 404);

        return $record;
    }
}
