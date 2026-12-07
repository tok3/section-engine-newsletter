<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;

class ListExternalEmbeds extends ListRecords
{
    protected static string $resource = ExternalEmbedResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
