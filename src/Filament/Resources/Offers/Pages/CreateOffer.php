<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Services\DeriveOfferDraft;

class CreateOffer extends CreateRecord
{
    protected static string $resource = OfferResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return app(DeriveOfferDraft::class)->handle($data);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label(__('section-engine-audience::offers.save_as_draft'));
    }
}
