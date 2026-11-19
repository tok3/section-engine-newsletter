<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;

class ListOffers extends ListRecords
{
    protected static string $resource = OfferResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('section-engine-audience::offers.create_new'))];
    }
}
