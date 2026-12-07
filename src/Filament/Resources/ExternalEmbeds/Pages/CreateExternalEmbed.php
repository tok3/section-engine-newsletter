<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages;

use Filament\Resources\Pages\CreateRecord;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;

class CreateExternalEmbed extends CreateRecord
{
    protected static string $resource = ExternalEmbedResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ExternalEmbedResource::normalizeFormData($data);
    }
}
