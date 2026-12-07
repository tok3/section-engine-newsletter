<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Rules\AllowedExternalReturnUrl;
use Tok3\SectionEngineAudience\Rules\ValidExternalOrigin;
use Tok3\SectionEngineAudience\Support\ExternalEmbedSnippet;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

/** @extends AuthorizedResource<ExternalEmbed> */
class ExternalEmbedResource extends AuthorizedResource
{
    protected static ?int $navigationSort = 30;

    protected static ?string $model = ExternalEmbed::class;

    protected static ?string $slug = 'audience-external-embeds';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';

    public static function getModelLabel(): string
    {
        return __('section-engine-audience::admin.external_embeds.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('section-engine-audience::admin.external_embeds.plural');
    }

    /** @return Builder<ExternalEmbed> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('list');
    }

    public static function form(Schema $schema): Schema
    {
        /** @var array<string, string> $locales */
        $locales = config('section-engine.locales.available', ['de' => 'Deutsch', 'en' => 'English']);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->columnSpanFull()
                ->schema([
                    Section::make(__('section-engine-audience::admin.external_embeds.settings'))
                        ->schema([
                            TextInput::make('name')
                                ->label(__('section-engine-audience::admin.name'))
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
                            TextInput::make('key')
                                ->label(__('section-engine-audience::admin.key'))
                                ->helperText(__('section-engine-audience::admin.external_embeds.key_help'))
                                ->required()->maxLength(255)->regex('/\A[a-z0-9_-]+\z/')->unique(ignoreRecord: true),
                            Select::make('list_id')
                                ->label(__('section-engine-audience::admin.list'))
                                ->options(fn (): array => NewsletterList::query()->where('active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->default(fn (): ?string => self::requestedListId())
                                ->required()->searchable(),
                            Select::make('locale')
                                ->label(__('section-engine-audience::admin.locale'))
                                ->options($locales)
                                ->default(fn (): string => (string) (config('audience.default_locale') ?: config('section-engine.locales.default', 'en')))
                                ->required(),
                            Toggle::make('active')
                                ->label(__('section-engine-audience::admin.active'))
                                ->helperText(__('section-engine-audience::admin.external_embeds.active_help'))
                                ->default(true),
                        ]),
                    Section::make(__('section-engine-audience::admin.external_embeds.website'))
                        ->description(__('section-engine-audience::admin.external_embeds.website_help'))
                        ->schema([
                            TagsInput::make('allowed_origins')
                                ->label(__('section-engine-audience::admin.external_embeds.allowed_origins'))
                                ->helperText(__('section-engine-audience::admin.external_embeds.allowed_origins_help'))
                                ->required()->rules(['array', 'min:1'])
                                ->nestedRecursiveRules(['required', 'string', new ValidExternalOrigin]),
                            TextInput::make('return_url')
                                ->label(__('section-engine-audience::admin.external_embeds.return_url'))
                                ->helperText(__('section-engine-audience::admin.external_embeds.return_url_help'))
                                ->url()
                                ->rule(fn (Get $get): AllowedExternalReturnUrl => new AllowedExternalReturnUrl((array) $get('allowed_origins'))),
                        ]),
                    Section::make(__('section-engine-audience::admin.external_embeds.installation'))
                        ->description(__('section-engine-audience::admin.external_embeds.installation_help'))
                        ->columnSpanFull()
                        ->visibleOn('edit')
                        ->schema([
                            TextInput::make('integration_snippet')
                                ->label(__('section-engine-audience::admin.external_embeds.snippet'))
                                ->afterStateHydrated(fn (TextInput $component, ?ExternalEmbed $record) => $component->state($record ? app(ExternalEmbedSnippet::class)->for($record) : ''))
                                ->readOnly()->dehydrated(false)->copyable(copyMessage: __('section-engine-audience::admin.external_embeds.copied')),
                        ]),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeFormData(array $data): array
    {
        $origins = is_array($data['allowed_origins'] ?? null) ? $data['allowed_origins'] : [];
        $data['allowed_origins'] = collect($origins)
            ->map(fn (mixed $origin): ?string => is_string($origin) ? ExternalOrigin::normalize($origin) : null)
            ->filter()->unique()->values()->all();
        $data['return_url'] = filled($data['return_url'] ?? null) ? trim((string) $data['return_url']) : null;

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('section-engine-audience::admin.name'))->searchable(['name', 'key'])->description(fn (ExternalEmbed $record): string => $record->key),
            TextColumn::make('list.name')->label(__('section-engine-audience::admin.list')),
            TextColumn::make('allowed_origins')->label(__('section-engine-audience::admin.external_embeds.website'))->listWithLineBreaks()->limitList(2),
            IconColumn::make('active')->label(__('section-engine-audience::admin.active'))->boolean(),
        ])->recordUrl(fn (ExternalEmbed $record): string => self::getUrl('edit', ['record' => $record]))->recordActions([
            Action::make('copy_snippet')
                ->label(__('section-engine-audience::admin.external_embeds.copy'))
                ->icon('heroicon-o-clipboard-document')->iconButton()
                ->tooltip(__('section-engine-audience::admin.external_embeds.copy'))
                ->alpineClickHandler(fn (ExternalEmbed $record): string => 'event.stopPropagation(); window.navigator.clipboard.writeText('.Js::from(app(ExternalEmbedSnippet::class)->for($record)).'); $tooltip('.Js::from(__('section-engine-audience::admin.external_embeds.copied')).', { timeout: 1500 });'),
        ])->toolbarActions([
            BulkActionGroup::make([DeleteBulkAction::make()]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ExternalEmbeds\Pages\ListExternalEmbeds::route('/'),
            'create' => ExternalEmbeds\Pages\CreateExternalEmbed::route('/create'),
            'edit' => ExternalEmbeds\Pages\EditExternalEmbed::route('/{record}/edit'),
        ];
    }

    private static function requestedListId(): ?string
    {
        $id = request()->integer('list');

        return $id > 0 && NewsletterList::query()->whereKey($id)->where('active', true)->exists() ? (string) $id : null;
    }
}
