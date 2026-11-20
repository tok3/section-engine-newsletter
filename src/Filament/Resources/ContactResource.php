<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ManageContacts;
use Tok3\SectionEngineAudience\Support\ContactProofPresenter;

/** @extends AuthorizedResource<Contact> */
class ContactResource extends AuthorizedResource
{
    protected static ?int $navigationSort = 30;

    protected static ?string $model = Contact::class;

    protected static ?string $slug = 'audience-contacts';

    public static function getModelLabel(): string
    {
        return __('section-engine-audience::admin.contact');
    }

    public static function getPluralModelLabel(): string
    {
        return __('section-engine-audience::admin.contacts');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            ViewEntry::make('proof')
                ->view('section-engine-audience::admin.proof-entry')
                ->viewData(fn (Contact $record): array => [
                    'proof' => app(ContactProofPresenter::class)->present($record),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('email')->label(__('section-engine-audience::newsletter.email'))->searchable()->sortable(),
            TextColumn::make('subscriptions.list.name')->label(__('section-engine-audience::admin.lists'))->listWithLineBreaks()->limitList(2)->expandableLimitedList(),
            TextColumn::make('subscriptions.status')->label(__('section-engine-audience::admin.status'))->badge()->formatStateUsing(fn (SubscriptionStatus $state): string => $state->label())->color(fn (SubscriptionStatus $state): string => $state->color())->listWithLineBreaks()->limitList(2)->expandableLimitedList(),
        ])->modifyQueryUsing(fn (Builder $query) => $query->with(['subscriptions.list']))->filters([
            Filter::make('subscription')->label(__('section-engine-audience::admin.subscription'))->schema([
                Select::make('list_id')->label(__('section-engine-audience::admin.list'))->options(fn () => NewsletterList::withTrashed()->pluck('name', 'id')),
                Select::make('status')->label(__('section-engine-audience::admin.status'))->options(collect(SubscriptionStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()),
                TextInput::make('tag')->label(__('section-engine-audience::admin.tag')),
                TextInput::make('source_page_id')->label(__('section-engine-audience::admin.source_page_id'))->numeric(),
                DatePicker::make('from')->label(__('section-engine-audience::admin.from')),
                DatePicker::make('until')->label(__('section-engine-audience::admin.until')),
            ])->query(fn (Builder $query, array $data): Builder => $query->whereIn('id', app(ManageContacts::class)->filter(Subscription::query(), $data)->select('contact_id'))),
        ])->recordUrl(fn (Contact $record): string => self::getUrl('view', ['record' => $record]))->recordActions([
            ActionGroup::make([
                Action::make('proof')->label(__('section-engine-audience::proof.export'))->icon('heroicon-o-arrow-down-tray')->url(fn (Contact $record) => route('section-engine-audience.proof', $record))->openUrlInNewTab(),
                Action::make('unsubscribe')->label(__('section-engine-audience::newsletter.unsubscribe'))->icon('heroicon-o-no-symbol')->requiresConfirmation()->schema([
                    Select::make('subscription_id')->label(__('section-engine-audience::admin.subscription'))->required()->options(fn (Contact $record) => $record->subscriptions->mapWithKeys(fn ($s) => [$s->id => $s->list->name.' · '.$s->status->label()])->all()),
                ])->action(fn (Contact $record, array $data) => app(ManageContacts::class)->unsubscribe($record, (int) $data['subscription_id'])),
            ])->tooltip(__('section-engine-audience::tables.more_actions')),
        ])->toolbarActions([
            BulkActionGroup::make([
                BulkAction::make('erase')
                    ->label(__('section-engine-audience::admin.erase'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        foreach ($records as $record) {
                            if ($record instanceof Contact) {
                                app(ManageContacts::class)->erase($record);
                            }
                        }
                    })
                    ->deselectRecordsAfterCompletion(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Contacts\Pages\ListContacts::route('/'), 'view' => Contacts\Pages\ViewContact::route('/{record}')];
    }
}
