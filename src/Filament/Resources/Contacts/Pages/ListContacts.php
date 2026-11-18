<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Contacts\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Tok3\SectionEngineAudience\Filament\Resources\ContactResource;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Services\ManageContacts;
use Tok3\SectionEngineAudience\Support\FormContext;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label(__('section-engine-audience::admin.add'))->schema([
                TextInput::make('email')->mutateStateForValidationUsing(fn (?string $state): string => mb_strtolower(trim($state ?? '')))->label(__('section-engine-audience::newsletter.email'))->required()->email()->maxLength(254),
                Select::make('list_id')->label(__('section-engine-audience::admin.list'))->required()->options(fn () => NewsletterList::where('active', true)->pluck('name', 'id')),
                TextInput::make('locale')->label(__('section-engine-audience::admin.locale'))->required()->default(FormContext::defaultLocale()),
                TextInput::make('tag')->label(__('section-engine-audience::admin.tag')),
            ])->action(fn (array $data) => app(ManageContacts::class)->add($data)),
            Action::make('csv')->label(__('section-engine-audience::admin.csv'))->action(fn () => app(ManageContacts::class)->csv($this->getFilteredTableQuery(), $this->getTableFilterState('subscription') ?? [])),
        ];
    }
}
