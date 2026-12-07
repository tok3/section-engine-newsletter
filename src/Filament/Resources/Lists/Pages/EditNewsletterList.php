<?php

namespace Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Http\RedirectResponse;
use Tok3\SectionEngineAudience\Enums\ListExportScope;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;
use Tok3\SectionEngineAudience\Filament\Resources\NewsletterListResource;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Models\NewsletterList;

class EditNewsletterList extends EditRecord
{
    protected static string $resource = NewsletterListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('section-engine-audience::sync.list_export'))
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('section-engine-audience.list-export', $this->list())),
            Action::make('new_offer')
                ->label(__('section-engine-audience::offers.create_new'))
                ->icon('heroicon-o-plus')
                ->url(fn (): string => OfferResource::getUrl('create', ['list' => $this->list()->id])),
            Action::make('external_embed')
                ->label(__('section-engine-audience::admin.external_embeds.create'))
                ->icon('heroicon-o-code-bracket')
                ->url(fn (): string => ExternalEmbedResource::getUrl('create', ['list' => $this->list()->id])),
            ActionGroup::make([
                Action::make('export_complete')
                    ->label(__('section-engine-audience::sync.complete_list_export'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->requiresConfirmation()
                    ->modalHeading(__('section-engine-audience::sync.complete_export_heading'))
                    ->modalDescription(__('section-engine-audience::sync.complete_export_warning'))
                    ->modalSubmitActionLabel(__('section-engine-audience::sync.complete_export_confirm'))
                    ->action(fn (): RedirectResponse => redirect()->to(route('section-engine-audience.list-export', [
                        'list' => $this->list(),
                        'scope' => ListExportScope::Complete->value,
                    ]))),
                Action::make('reconcile')
                    ->label(__('section-engine-audience::sync.title'))
                    ->icon('heroicon-o-arrow-path')
                    ->url(fn (): string => NewsletterListResource::getUrl('reconcile', ['record' => $this->list()])),
            ])->tooltip(__('section-engine-audience::tables.more_actions')),
            DeleteAction::make(),
        ];
    }

    private function list(): NewsletterList
    {
        $record = $this->getRecord();
        abort_unless($record instanceof NewsletterList, 404);

        return $record;
    }
}
