<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;

class EditExternalEmbed extends EditRecord
{
    protected static string $resource = ExternalEmbedResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ExternalEmbedResource::normalizeFormData($data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
