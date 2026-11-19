<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ManageContacts;
use Tok3\SectionEngineAudience\Support\ContactProofPresenter;
use Tok3\SectionEngineAudience\Support\SourcePage;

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
            TextColumn::make('subscriptions.list.name')->label(__('section-engine-audience::admin.lists')),
            TextColumn::make('subscriptions.status')->label(__('section-engine-audience::admin.status'))->badge()->formatStateUsing(fn (SubscriptionStatus $state): string => $state->label())->color(fn (SubscriptionStatus $state): string => $state->color()),
            TextColumn::make('subscriptions.tag')->label(__('section-engine-audience::admin.tag')),
            TextColumn::make('sources')->label(__('section-engine-audience::admin.source'))->html()->state(fn (Contact $record): HtmlString => new HtmlString($record->subscriptions->map(fn ($subscription): string => app(SourcePage::class)->html($subscription)->toHtml())->implode('<br>'))),
            TextColumn::make('subscriptions.requested_at')->label(__('section-engine-audience::admin.requested_at'))->dateTime(),
            TextColumn::make('subscriptions.confirmed_at')->label(__('section-engine-audience::admin.confirmed_at'))->dateTime(),
            TextColumn::make('subscriptions.unsubscribed_at')->label(__('section-engine-audience::admin.unsubscribed_at'))->dateTime(),
        ])->modifyQueryUsing(fn (Builder $query) => $query->with(['subscriptions.list']))->filters([
            Filter::make('subscription')->label(__('section-engine-audience::admin.subscription'))->schema([
                Select::make('list_id')->label(__('section-engine-audience::admin.list'))->options(fn () => NewsletterList::withTrashed()->pluck('name', 'id')),
                Select::make('status')->label(__('section-engine-audience::admin.status'))->options(collect(SubscriptionStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()),
                TextInput::make('tag')->label(__('section-engine-audience::admin.tag')),
                TextInput::make('source_page_id')->label(__('section-engine-audience::admin.source_page_id'))->numeric(),
                DatePicker::make('from')->label(__('section-engine-audience::admin.from')),
                DatePicker::make('until')->label(__('section-engine-audience::admin.until')),
            ])->query(fn (Builder $query, array $data): Builder => $query->whereIn('id', app(ManageContacts::class)->filter(Subscription::query(), $data)->select('contact_id'))),
        ])->recordActions([
            ViewAction::make(),
            Action::make('proof')->label(__('section-engine-audience::admin.proof'))->url(fn (Contact $record) => route('section-engine-audience.proof', $record))->openUrlInNewTab(),
            Action::make('unsubscribe')->label(__('section-engine-audience::newsletter.unsubscribe'))->requiresConfirmation()->schema([
                Select::make('subscription_id')->label(__('section-engine-audience::admin.subscription'))->required()->options(fn (Contact $record) => $record->subscriptions->mapWithKeys(fn ($s) => [$s->id => $s->list->name.' · '.$s->status->label()])->all()),
            ])->action(fn (Contact $record, array $data) => app(ManageContacts::class)->unsubscribe($record, (int) $data['subscription_id'])),
            DeleteAction::make()->label(__('section-engine-audience::admin.erase'))->requiresConfirmation()->action(fn (Contact $record) => app(ManageContacts::class)->erase($record)),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Contacts\Pages\ListContacts::route('/'), 'view' => Contacts\Pages\ViewContact::route('/{record}')];
    }
}
