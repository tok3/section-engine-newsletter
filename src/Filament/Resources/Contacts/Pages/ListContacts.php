<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Contacts\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Tok3\SectionEngineAudience\Filament\Resources\ContactResource;
use Tok3\SectionEngineAudience\Services\ManageContacts;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')->label(__('section-engine-audience::admin.csv'))->action(fn () => app(ManageContacts::class)->csv($this->getFilteredTableQuery(), $this->getTableFilterState('subscription') ?? [])),
        ];
    }
}
