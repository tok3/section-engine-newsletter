<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Contacts\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Tok3\SectionEngineAudience\Filament\Resources\ContactResource;
use Tok3\SectionEngineAudience\Models\Contact;

class ViewContact extends ViewRecord
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_proof')
                ->label(__('section-engine-audience::proof.export'))
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('section-engine-audience.proof', $this->contact()))
                ->openUrlInNewTab(),
        ];
    }

    private function contact(): Contact
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Contact, 404);

        return $record;
    }
}
