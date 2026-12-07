<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Tok3\SectionEngine\Support\LiveTagUsageFinder;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Support\ListTextDefaults;

/** @extends AuthorizedResource<NewsletterList> */
class NewsletterListResource extends AuthorizedResource
{
    protected static ?int $navigationSort = 20;

    protected static ?string $model = NewsletterList::class;

    protected static ?string $slug = 'audience-lists';

    public static function getModelLabel(): string
    {
        return __('section-engine-audience::admin.list');
    }

    public static function getPluralModelLabel(): string
    {
        return __('section-engine-audience::admin.lists');
    }

    /** @return Builder<NewsletterList> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount([
            'subscriptions as pending_count' => fn (Builder $q) => $q->where('status', 'pending'),
            'subscriptions as confirmed_count' => fn (Builder $q) => $q->where('status', 'confirmed'),
            'subscriptions as unsubscribed_count' => fn (Builder $q) => $q->where('status', 'unsubscribed'),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        /** @var array<string, string> $locales */
        $locales = config('section-engine.locales.available', []);
        $defaultLocale = (string) config('section-engine.locales.default', 'en');
        $textComponents = count($locales) === 1
            ? self::localeFields((string) array_key_first($locales), $defaultLocale)
            : [Tabs::make()
                ->key('locale-tabs', isInheritable: false)
                ->tabs(collect($locales)->map(
                    fn (string $label, string $locale): Tab => Tab::make($label)
                        ->key('locale-'.$locale, isInheritable: false)
                        ->schema(self::localeFields($locale, $defaultLocale)),
                )->values()->all())];

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->key('list-form-layout', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make(__('section-engine-audience::admin.list_section'))
                            ->key('list-section', isInheritable: false)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('section-engine-audience::admin.name'))
                                    ->helperText(__('section-engine-audience::admin.name_help'))
                                    ->required()->maxLength(255)->live(debounce: 300)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation): void {
                                        if ($operation !== 'create') {
                                            return;
                                        }

                                        $key = $get('key');
                                        if (blank($key) || $key === Str::slug((string) $old)) {
                                            $set('key', Str::slug((string) $state));
                                        }
                                    }),
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->key('list-key-layout', isInheritable: false)
                                    ->schema([
                                        TextInput::make('key')->label(__('section-engine-audience::admin.key'))->helperText(__('section-engine-audience::admin.key_help'))->required()->maxLength(255)->regex('/\A[a-z0-9_-]+\z/')->unique(ignoreRecord: true)->live(debounce: 300),
                                        Placeholder::make('embed_code')->label(__('section-engine-audience::admin.embed_code'))->content(fn (Get $get): string => '{{ newsletter:'.((string) $get('key')).' }}'),
                                    ]),
                                Placeholder::make('key_change_warning')
                                    ->key('list-key-change-warning')
                                    ->hiddenLabel()
                                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::admin.key_change_warning')).'</strong>'))
                                    ->visible(fn (Get $get, ?NewsletterList $record): bool => $record !== null
                                        && filled($get('key'))
                                        && $get('key') !== $record->getRawOriginal('key')
                                        && self::listKeyHasDependencies($record)),
                                Toggle::make('active')->label(__('section-engine-audience::admin.active'))->helperText(__('section-engine-audience::admin.active_help'))->default(true),
                                Textarea::make('description')->label(__('section-engine-audience::admin.description'))->helperText(__('section-engine-audience::admin.description_help')),
                            ]),
                        Section::make(__('section-engine-audience::admin.embedded_on'))
                            ->key('usage-section', isInheritable: false)
                            ->visibleOn('edit')
                            ->schema([
                                Placeholder::make('usage')->hiddenLabel()->content(fn (?NewsletterList $record) => $record ? static::usageHtml($record) : ''),
                            ]),
                    ])->key('list-primary-stack', isInheritable: false),
                    Group::make([
                        Section::make(__('section-engine-audience::admin.branding'))
                            ->description(__('section-engine-audience::admin.branding_help'))
                            ->key('list-branding-section', isInheritable: false)
                            ->schema([
                                TextInput::make('brand_name')
                                    ->label(__('section-engine-audience::admin.brand_name'))
                                    ->maxLength(255),
                                FileUpload::make('brand_logo_path')
                                    ->label(__('section-engine-audience::admin.brand_logo'))
                                    ->helperText(__('section-engine-audience::admin.brand_logo_help'))
                                    ->image()
                                    ->disk(fn (): string => (string) config('audience.branding.disk', 'public'))
                                    ->directory(fn (): string => (string) config('audience.branding.directory', 'audience/list-branding'))
                                    ->visibility('public')
                                    ->maxSize(2048),
                                TextInput::make('brand_accent_color')
                                    ->label(__('section-engine-audience::admin.brand_accent_color'))
                                    ->helperText(__('section-engine-audience::admin.brand_accent_color_help'))
                                    ->placeholder('#123abc')
                                    ->regex('/\A#[0-9a-fA-F]{6}\z/'),
                            ])
                            ->collapsed(),
                        Section::make(__('section-engine-audience::admin.texts_section'))
                            ->key('texts-section', isInheritable: false)
                            ->schema($textComponents),
                    ])->key('list-copy-stack', isInheritable: false),
                ]),
        ]);
    }

    /** @return array<int, Textarea|TextInput> */
    private static function localeFields(string $locale, string $defaultLocale): array
    {
        $defaults = ListTextDefaults::forLocale($locale);

        return [
            Textarea::make('consent_text.'.$locale)
                ->label(__('section-engine-audience::admin.consent'))
                ->helperText(__('section-engine-audience::admin.consent_help'))
                ->default(fn (string $operation): ?string => $operation === 'create' ? $defaults['consent_text'] : null)
                ->required($locale === $defaultLocale),
            Textarea::make('success_text.'.$locale)
                ->label(__('section-engine-audience::admin.success'))
                ->helperText(__('section-engine-audience::admin.success_help'))
                ->default(fn (string $operation): ?string => $operation === 'create' ? $defaults['success_text'] : null),
            TextInput::make('confirmation_subject.'.$locale)
                ->label(__('section-engine-audience::admin.subject'))
                ->helperText(__('section-engine-audience::admin.subject_help'))
                ->default(fn (string $operation): ?string => $operation === 'create' ? $defaults['confirmation_subject'] : null)
                ->maxLength(255),
            Textarea::make('confirmation_intro.'.$locale)
                ->label(__('section-engine-audience::admin.intro'))
                ->helperText(__('section-engine-audience::admin.intro_help'))
                ->default(fn (string $operation): ?string => $operation === 'create' ? $defaults['confirmation_intro'] : null),
        ];
    }

    public static function usageHtml(NewsletterList $list): HtmlString
    {
        $html = app(LiveTagUsageFinder::class)->usagesFor('newsletter', $list->key)->map(fn ($usage): string => '<p>'.($usage['url'] ? '<a href="'.e($usage['url']).'">'.e($usage['label']).'</a>' : e($usage['label'])).' ('.e($usage['status']).')</p>')->implode('');

        return new HtmlString($html !== '' ? $html : '<p>'.e(__('section-engine-audience::admin.no_embeds')).'</p>');
    }

    private static function listKeyHasDependencies(NewsletterList $list): bool
    {
        return $list->subscriptions()->exists()
            || app(LiveTagUsageFinder::class)->usagesFor('newsletter', (string) $list->getRawOriginal('key'))->isNotEmpty();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('section-engine-audience::admin.name'))->searchable(['name', 'key'])->description(fn (NewsletterList $record): string => $record->key),
            TextColumn::make('subscription_counts')
                ->label(__('section-engine-audience::tables.subscription_counts'))
                ->state(fn (NewsletterList $record): string => implode(' · ', [
                    (int) $record->getAttribute('confirmed_count'),
                    (int) $record->getAttribute('pending_count'),
                    (int) $record->getAttribute('unsubscribed_count'),
                ])),
        ])->recordUrl(fn (NewsletterList $record): string => self::getUrl('edit', ['record' => $record]))->recordActions([
            Action::make('copy_snippet')
                ->label(__('section-engine-audience::admin.copy_snippet'))
                ->icon('heroicon-o-clipboard-document')
                ->iconButton()
                ->tooltip(__('section-engine-audience::admin.copy_snippet'))
                ->alpineClickHandler(fn (NewsletterList $record): string => 'event.stopPropagation(); window.navigator.clipboard.writeText('.Js::from('{{ newsletter:'.$record->key.' }}').'); $tooltip('.Js::from(__('section-engine-audience::tables.copied')).', { timeout: 1500 });'),
        ])->toolbarActions([
            BulkActionGroup::make([
                DeleteBulkAction::make(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Lists\Pages\ListNewsletterLists::route('/'), 'create' => Lists\Pages\CreateNewsletterList::route('/create'), 'edit' => Lists\Pages\EditNewsletterList::route('/{record}/edit'), 'reconcile' => Lists\Pages\ReconcileUnsubscribes::route('/{record}/reconcile')];
    }
}
