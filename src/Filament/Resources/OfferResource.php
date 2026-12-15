<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngine\Support\LiveTagUsageFinder;
use Tok3\SectionEngineAudience\Actions\Offers\DuplicateOffer;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\ExternalMappingSource;
use Tok3\SectionEngineAudience\Enums\ExternalRedirectMode;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\DeriveOfferDraft;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Services\StartOfferTestRun;
use Tok3\SectionEngineAudience\Support\AutomaticOfferPage;
use Tok3\SectionEngineAudience\Support\OfferPreviewRenderer;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;

/** @extends AuthorizedResource<Offer> */
class OfferResource extends AuthorizedResource
{
    protected static ?int $navigationSort = 10;

    protected static ?string $model = Offer::class;

    protected static ?string $slug = 'audience-offers';

    public static function getModelLabel(): string
    {
        return __('section-engine-audience::offers.offer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('section-engine-audience::offers.offers');
    }

    /** @return array<string, string> */
    public static function consentModeOptions(): array
    {
        return [
            ConsentMode::ListRequired->value => __('section-engine-audience::offers.consent_modes.list_required'),
            ConsentMode::ListOptional->value => __('section-engine-audience::offers.consent_modes.list_optional'),
            ConsentMode::NoList->value => __('section-engine-audience::offers.consent_modes.no_list'),
        ];
    }

    public static function internalDestinationWarning(): string
    {
        return __('section-engine-audience::offers.internal_unprotected');
    }

    public static function form(Schema $schema): Schema
    {
        if ($schema->getOperation() === 'create') {
            return $schema->components(self::createFormComponents());
        }

        return self::editForm($schema);
    }

    private static function editForm(Schema $schema): Schema
    {
        /** @var array<string, string> $locales */
        $locales = config('section-engine.locales.available', ['de' => 'Deutsch', 'en' => 'English', 'es' => 'Español']);
        $texts = Section::make(__('section-engine-audience::admin.texts_section'))
            ->description(__('section-engine-audience::offers.standard_texts_active'))
            ->key('offer-texts-section', isInheritable: false)
            ->schema([
                Tabs::make()->key('offer-locale-tabs', isInheritable: false)->tabs(
                    collect($locales)->map(
                        fn (string $label, string $locale): Tab => Tab::make($label)
                            ->key('offer-locale-'.$locale, isInheritable: false)
                            ->schema(self::localeCopyFields($locale)),
                    )->values()->all(),
                ),
            ])->collapsed();
        $advanced = Section::make(__('section-engine-audience::offers.advanced'))
            ->description(__('section-engine-audience::offers.for_experts'))
            ->key('offer-advanced-section', isInheritable: false)
            ->schema([
                TextInput::make('title')->label(__('section-engine-audience::admin.name'))->required()->maxLength(255)->live(onBlur: true),
                TextInput::make('key')->label(__('section-engine-audience::admin.key'))->required()->maxLength(255)->regex('/\A[a-z0-9_-]+\z/')->unique(ignoreRecord: true)->live(debounce: 300),
                Placeholder::make('key_change_warning')
                    ->key('offer-key-change-warning')
                    ->hiddenLabel()
                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::offers.key_change_warning')).'</strong>'))
                    ->visible(fn (Get $get, ?Offer $record): bool => $record !== null
                        && filled($get('key'))
                        && $get('key') !== $record->getRawOriginal('key')
                        && self::offerKeyHasDependencies($record)),
                Select::make('consent_mode')->label(__('section-engine-audience::offers.consent_mode'))->options(self::consentModeOptions())
                    ->helperText(__('section-engine-audience::offers.consent_mode_help'))->required()->live()
                    ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $state === ConsentMode::NoList->value ? $set('list_id', null) : null),
                Select::make('list_id')->label(__('section-engine-audience::admin.list'))->options(fn () => NewsletterList::query()->where('active', true)->pluck('name', 'id'))->searchable()
                    ->required(fn (Get $get): bool => $get('consent_mode') !== ConsentMode::NoList->value)
                    ->visible(fn (Get $get): bool => $get('consent_mode') !== ConsentMode::NoList->value),
                Select::make('delivery_type')->label(__('section-engine-audience::offers.delivery_type'))->options([
                    DeliveryType::PrivateFile->value => __('section-engine-audience::offers.delivery_types.private_file'),
                    DeliveryType::InternalRedirect->value => __('section-engine-audience::offers.delivery_types.internal_redirect'),
                    DeliveryType::ExternalRedirect->value => __('section-engine-audience::offers.delivery_types.external_redirect'),
                ])->required()->live(),
                FileUpload::make('delivery_config.path')->label(__('section-engine-audience::offers.delivery_types.private_file'))
                    ->disk(fn (): string => (string) (config('audience.private_disk') ?: config('filesystems.default', 'local')))
                    ->directory('offers')->visibility('private')
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::PrivateFile->value),
                TextInput::make('delivery_config.url')->label(__('section-engine-audience::offers.delivery_types.internal_redirect'))
                    ->helperText(self::internalDestinationWarning())
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::InternalRedirect->value),
                TextInput::make('delivery_config.external_url')->label(__('section-engine-audience::offers.delivery_types.external_redirect'))
                    ->url()->required(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)->live(onBlur: true),
                Select::make('delivery_config.mode')->label(__('section-engine-audience::offers.external_mode'))->options([
                    ExternalRedirectMode::Anonymous->value => __('section-engine-audience::offers.external_modes.anonymous'),
                    ExternalRedirectMode::Parameterized->value => __('section-engine-audience::offers.external_modes.parameterized'),
                ])->default(ExternalRedirectMode::Anonymous->value)->required()
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)->live(),
                Repeater::make('delivery_config.mappings')->label(__('section-engine-audience::offers.external_mappings'))
                    ->schema([
                        TextInput::make('parameter')->label(__('section-engine-audience::offers.mapping_parameter'))->required()->maxLength(128)->live(onBlur: true),
                        Select::make('source')->label(__('section-engine-audience::offers.mapping_source'))
                            ->options(fn (): array => app(ExternalMappingConfiguration::class)->sourceOptions())->required()->live(),
                        TextInput::make('value')->label(__('section-engine-audience::offers.mapping_value'))
                            ->visible(fn (Get $get): bool => $get('source') === ExternalMappingSource::Fixed->value)->live(onBlur: true),
                    ])
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value
                        && $get('delivery_config.mode') === ExternalRedirectMode::Parameterized->value)
                    ->default([]),
                Placeholder::make('personal_data_warning')->key('personal-data-warning')
                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::offers.personal_data_warning')).'</strong>'))
                    ->visible(fn (Get $get): bool => self::mapsEmail($get)),
                Toggle::make('delivery_config.personal_data_acknowledged')
                    ->label(__('section-engine-audience::offers.personal_data_acknowledgement'))
                    ->helperText(__('section-engine-audience::offers.personal_data_warning'))
                    ->accepted()->required()->visible(fn (Get $get): bool => self::mapsEmail($get)),
                Placeholder::make('external_preview')->label(__('section-engine-audience::offers.external_preview'))
                    ->content(fn (Get $get): string => self::externalPreview($get))
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value),
                TextInput::make('access_lifetime_days')->label(__('section-engine-audience::offers.access_lifetime'))->numeric()->minValue(1)->maxValue(365)->required(),
                TagsInput::make('allowed_source_values')->label(__('section-engine-audience::offers.allowed_sources')),
                TextInput::make('default_source_tag')->label(__('section-engine-audience::offers.default_source'))->maxLength(64),
                Toggle::make('exclude_from_search_engines')->label(__('section-engine-audience::offers.exclude_search'))->helperText(__('section-engine-audience::offers.exclude_search_help'))->default(false),
                Placeholder::make('snippet')->label(__('section-engine-audience::offers.leadmagnet_tag'))->content(fn (Get $get): string => filled($get('key')) ? '{{ leadmagnet:'.$get('key').' }}' : '—'),
                Placeholder::make('usage')->hiddenLabel()->content(fn (?Offer $record): HtmlString|string => $record ? self::usageHtml($record) : ''),
            ])->collapsed();

        $preview = Section::make(__('section-engine-audience::offers.preview_heading'))
            ->description(__('section-engine-audience::offers.preview_help'))
            ->key('preview-section', isInheritable: false)
            ->schema([
                Tabs::make()->key('offer-preview-tabs', isInheritable: false)->tabs([
                    self::previewTab('offer_page', __('section-engine-audience::offers.preview_tabs.offer_page')),
                    self::previewTab('confirmation_mail', __('section-engine-audience::offers.preview_tabs.confirmation_mail')),
                    self::previewTab('delivery_mail', __('section-engine-audience::offers.preview_tabs.delivery_mail')),
                    self::previewTab('thank_you', __('section-engine-audience::offers.preview_tabs.thank_you')),
                ]),
            ]);

        $share = Section::make(__('section-engine-audience::offers.share_link'))
            ->key('share-section', isInheritable: false)
            ->schema([
                TextInput::make('automatic_page_url')
                    ->hiddenLabel()
                    ->formatStateUsing(fn (?Offer $record): string => $record ? self::automaticPageUrl($record) : '—')
                    ->readOnly()->dehydrated(false)
                    ->copyable(fn (?Offer $record): bool => $record?->status === OfferStatus::Published)
                    ->extraInputAttributes(fn (?Offer $record): array => $record?->status === OfferStatus::Draft
                        ? ['style' => 'text-decoration: line-through;']
                        : [])
                    ->helperText(fn (?Offer $record): string => $record?->status === OfferStatus::Published
                        ? __('section-engine-audience::offers.published_help')
                        : __('section-engine-audience::offers.draft_link_help')),
            ]);

        $test = Section::make(__('section-engine-audience::offers.test'))
            ->description(__('section-engine-audience::offers.test_help'))
            ->key('test-section', isInheritable: false)
            ->schema([
                SchemaActions::make([
                    Action::make('send_test_run')
                        ->label(__('section-engine-audience::offers.test_to_me'))
                        ->action(function (Offer $record): void {
                            $user = auth()->user();
                            abort_unless($user instanceof Authenticatable, 403);
                            app(StartOfferTestRun::class)->handle($record, $user, app()->getLocale());
                            Notification::make()->title(__('section-engine-audience::offers.test_sent'))->success()->send();
                        }),
                ])->key('test-actions', isInheritable: false),
            ]);

        $status = Section::make(__('section-engine-audience::offers.status.label'))
            ->description(fn (?Offer $record): string => $record?->status === OfferStatus::Published
                ? __('section-engine-audience::offers.published_help')
                : __('section-engine-audience::offers.status.draft'))
            ->key('status-section', isInheritable: false)
            ->schema([
                Placeholder::make('personal_data_mapping_disabled_warning')
                    ->hiddenLabel()
                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::offers.personal_data_mapping_disabled_warning')).'</strong>'))
                    ->visible(fn (?Offer $record): bool => $record !== null && self::hasDisabledPersonalDataMapping($record)),
                SchemaActions::make([
                    Action::make('publish')->label(__('section-engine-audience::offers.publish'))->color('primary')
                        ->visible(fn (?Offer $record): bool => $record?->status === OfferStatus::Draft)
                        ->action(function (Offer $record): void {
                            $record->update(['status' => OfferStatus::Published, 'automatic_page_enabled' => true]);
                            Notification::make()->title(__('section-engine-audience::offers.published'))->success()->send();
                        }),
                    Action::make('unpublish')->label(__('section-engine-audience::offers.return_to_draft'))->color('gray')
                        ->visible(fn (?Offer $record): bool => $record?->status === OfferStatus::Published)
                        ->action(function (Offer $record): void {
                            $record->update(['status' => OfferStatus::Draft]);
                            Notification::make()->title(__('section-engine-audience::offers.returned_to_draft'))->success()->send();
                        }),
                    self::newEpisodeAction(),
                ])->key('status-actions', isInheritable: false),
            ]);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->key('offer-detail-layout', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Group::make([$preview])
                        ->key('offer-preview-stack', isInheritable: false)->columnSpan(['lg' => 2]),
                    Group::make([$share, $test, $status, $texts, $advanced])
                        ->key('offer-action-stack', isInheritable: false)->columnSpan(['lg' => 1]),
                ]),
        ]);
    }

    /** @return array<int, Section> */
    private static function createFormComponents(): array
    {
        return [
            Section::make(__('section-engine-audience::offers.create.heading'))
                ->description(__('section-engine-audience::offers.create.intro'))
                ->key('offer-create-card', isInheritable: false)
                ->schema([
                    TextInput::make('title')
                        ->label(__('section-engine-audience::offers.create.title'))
                        ->helperText(__('section-engine-audience::offers.create.title_help'))
                        ->required()
                        ->maxLength(255),
                    ToggleButtons::make('resource_kind')
                        ->label(__('section-engine-audience::offers.create.resource'))
                        ->options([
                            'file' => __('section-engine-audience::offers.create.resource_file'),
                            'link' => __('section-engine-audience::offers.create.resource_link'),
                        ])
                        ->icons(['file' => 'heroicon-o-document-arrow-up', 'link' => 'heroicon-o-link'])
                        ->grouped()
                        ->inline()
                        ->required()
                        ->default('file')
                        ->live(),
                    FileUpload::make('resource_file')
                        ->label(__('section-engine-audience::offers.create.file'))
                        ->helperText(__('section-engine-audience::offers.create.file_help'))
                        ->disk(fn (): string => (string) (config('audience.private_disk') ?: config('filesystems.default', 'local')))
                        ->directory('offers')
                        ->visibility('private')
                        ->required(fn (Get $get): bool => $get('resource_kind') === 'file')
                        ->visible(fn (Get $get): bool => $get('resource_kind') === 'file'),
                    TextInput::make('resource_url')
                        ->label(__('section-engine-audience::offers.create.url'))
                        ->url()
                        ->required(fn (Get $get): bool => $get('resource_kind') === 'link')
                        ->visible(fn (Get $get): bool => $get('resource_kind') === 'link'),
                    Select::make('audience_list')
                        ->label(__('section-engine-audience::offers.create.list'))
                        ->helperText(__('section-engine-audience::offers.create.list_help'))
                        ->options(fn (): array => ['none' => __('section-engine-audience::offers.create.no_list')]
                            + NewsletterList::query()->where('active', true)->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn (string $name, int $id): array => [(string) $id => $name])->all())
                        ->default(fn (): string => self::defaultAudienceList())
                        ->required()
                        ->searchable(),
                ]),
        ];
    }

    private static function defaultAudienceList(): string
    {
        $requestedListId = request()->integer('list');
        if ($requestedListId > 0 && NewsletterList::query()->whereKey($requestedListId)->where('active', true)->exists()) {
            return (string) $requestedListId;
        }

        $lastUsedListId = Offer::query()
            ->whereNotNull('list_id')
            ->latest('id')
            ->value('list_id');

        $listId = $lastUsedListId === null
            ? null
            : NewsletterList::query()
                ->whereKey($lastUsedListId)
                ->where('active', true)
                ->value('id');

        $listId ??= NewsletterList::query()
            ->where('active', true)
            ->latest('id')
            ->value('id');

        return $listId === null ? 'none' : (string) $listId;
    }

    private static function previewTab(string $name, string $label): Tab
    {
        return Tab::make($label)
            ->key('offer-preview-'.$name, isInheritable: false)
            ->schema([
                View::make('section-engine-audience::filament.offers.preview-frame')
                    ->key('offer-preview-frame-'.$name, isInheritable: false)
                    ->viewData(fn (Get $get, Offer $record): array => [
                        'title' => $label,
                        'html' => self::previewHtml($record, $get, $name),
                    ]),
            ]);
    }

    private static function newEpisodeAction(): Action
    {
        return Action::make('new_episode')
            ->label('+ '.__('section-engine-audience::offers.new_episode'))
            ->link()
            ->schema([
                TextInput::make('title')->label(__('section-engine-audience::offers.create.title'))->required(),
                ToggleButtons::make('resource_kind')->label(__('section-engine-audience::offers.create.resource'))
                    ->options([
                        'file' => __('section-engine-audience::offers.create.resource_file'),
                        'link' => __('section-engine-audience::offers.create.resource_link'),
                    ])->required()->default('file')->grouped()->live(),
                FileUpload::make('resource_file')->label(__('section-engine-audience::offers.create.file'))
                    ->disk(fn (): string => (string) (config('audience.private_disk') ?: config('filesystems.default', 'local')))
                    ->directory('offers')->visibility('private')
                    ->required(fn (Get $get): bool => $get('resource_kind') === 'file')
                    ->visible(fn (Get $get): bool => $get('resource_kind') === 'file'),
                TextInput::make('resource_url')->label(__('section-engine-audience::offers.create.url'))->url()
                    ->required(fn (Get $get): bool => $get('resource_kind') === 'link')
                    ->visible(fn (Get $get): bool => $get('resource_kind') === 'link'),
            ])->action(function (array $data, Offer $record, EditOffer $livewire): void {
                $delivery = app(DeriveOfferDraft::class)->deliveryFromInput($data);
                $duplicate = app(DuplicateOffer::class)->handle($record, (string) $data['title'], $delivery);
                $livewire->redirect(self::getUrl('edit', ['record' => $duplicate]));
            });
    }

    private static function previewHtml(Offer $offer, Get $get, string $name): string
    {
        $copy = $get('copy');
        $copy = is_array($copy) ? $copy : null;
        $locale = (string) config('section-engine.locales.default', app()->getLocale());

        return app(OfferPreviewRenderer::class)->render($offer, $locale, $copy)[$name];
    }

    /** @return array<int, TextInput|Textarea> */
    private static function localeCopyFields(string $locale): array
    {
        $fields = [
            Textarea::make('copy.'.$locale.'.intro')->label(__('section-engine-audience::offers.copy.intro')),
            TextInput::make('copy.'.$locale.'.cta')->label(__('section-engine-audience::offers.copy.cta')),
            Textarea::make('copy.'.$locale.'.consent_text')->label(__('section-engine-audience::offers.copy.consent_text')),
            TextInput::make('copy.'.$locale.'.consent_label')->label(__('section-engine-audience::offers.copy.consent_label')),
            TextInput::make('copy.'.$locale.'.confirmation_subject')->label(__('section-engine-audience::offers.copy.confirmation_subject')),
            Textarea::make('copy.'.$locale.'.confirmation_intro')->label(__('section-engine-audience::offers.copy.confirmation_intro')),
            Textarea::make('copy.'.$locale.'.result_text')->label(__('section-engine-audience::offers.copy.result_text')),
            TextInput::make('copy.'.$locale.'.delivery_subject')->label(__('section-engine-audience::offers.copy.delivery_subject')),
            Textarea::make('copy.'.$locale.'.delivery_intro')->label(__('section-engine-audience::offers.copy.delivery_intro')),
            TextInput::make('copy.'.$locale.'.button_text')->label(__('section-engine-audience::offers.copy.button_text')),
            TextInput::make('copy.'.$locale.'.download_title')->label(__('section-engine-audience::offers.copy.download_title')),
            Textarea::make('copy.'.$locale.'.download_text')->label(__('section-engine-audience::offers.copy.download_text')),
            TextInput::make('copy.'.$locale.'.download_button')->label(__('section-engine-audience::offers.copy.download_button')),
            TextInput::make('copy.'.$locale.'.download_home')->label(__('section-engine-audience::offers.copy.download_home')),
        ];

        foreach ($fields as $field) {
            $key = (string) str($field->getName())->afterLast('.');
            if ($key !== 'consent_text') {
                $field->placeholder(fn (?Offer $record): ?string => self::standardText($record, $locale, $key));
            }
            $field->helperText(__('section-engine-audience::offers.empty_uses_standard'))->live(onBlur: true);
        }

        return $fields;
    }

    private static function standardText(?Offer $offer, string $locale, string $key): ?string
    {
        if ($offer === null) {
            return null;
        }

        $standard = $offer->replicate();
        $standard->forceFill(['copy' => null]);
        $standard->setRelation('list', $offer->list);

        return app(OfferTextResolver::class)->forOffer($standard, $locale)[$key] ?? null;
    }

    private static function mapsEmail(Get $get): bool
    {
        if ($get('delivery_config.mode') !== ExternalRedirectMode::Parameterized->value) {
            return false;
        }

        $mappings = $get('delivery_config.mappings');

        return is_array($mappings) && collect($mappings)->contains(
            fn ($mapping): bool => is_array($mapping) && ($mapping['source'] ?? null) === ExternalMappingSource::Email->value,
        );
    }

    private static function hasDisabledPersonalDataMapping(Offer $offer): bool
    {
        if (config('audience.allow_personal_data_in_urls', false)) {
            return false;
        }

        if ($offer->delivery_type !== DeliveryType::ExternalRedirect) {
            return false;
        }

        $config = $offer->delivery_config;
        if (($config['mode'] ?? null) !== ExternalRedirectMode::Parameterized->value) {
            return false;
        }

        $mappings = $config['mappings'] ?? null;

        return is_array($mappings) && collect($mappings)->contains(
            fn ($mapping): bool => is_array($mapping) && ($mapping['source'] ?? null) === ExternalMappingSource::Email->value,
        );
    }

    private static function externalPreview(Get $get): string
    {
        $config = $get('delivery_config');
        $offerKey = $get('key');
        if (! is_array($config) || ! is_string($offerKey) || $offerKey === '') {
            return '—';
        }

        $config['url'] = $config['external_url'] ?? null;
        unset($config['external_url']);
        $listId = $get('list_id');
        $listKey = is_numeric($listId)
            ? NewsletterList::query()->withTrashed()->find((int) $listId)?->key
            : null;

        try {
            return app(ExternalUrlBuilder::class)->previewConfiguration($config, $offerKey, $listKey);
        } catch (ValidationException) {
            return '—';
        }
    }

    public static function automaticPageUrl(Offer $offer): string
    {
        return app(AutomaticOfferPage::class)->url($offer);
    }

    public static function usageHtml(Offer $offer): HtmlString
    {
        $html = app(LiveTagUsageFinder::class)->usagesFor('leadmagnet', $offer->key)
            ->map(fn ($usage): string => '<p>'.($usage['url'] ? '<a href="'.e($usage['url']).'">'.e($usage['label']).'</a>' : e($usage['label'])).' ('.e($usage['status']).')</p>')
            ->implode('');

        return new HtmlString($html !== '' ? $html : '<p>'.e(__('section-engine-audience::offers.no_embeds')).'</p>');
    }

    private static function offerKeyHasDependencies(Offer $offer): bool
    {
        return $offer->status === OfferStatus::Published
            || $offer->claims()->exists()
            || app(LiveTagUsageFinder::class)->usagesFor('leadmagnet', (string) $offer->getRawOriginal('key'))->isNotEmpty();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'claims',
                'claims as confirmed_claims_count' => fn ($claims) => $claims->whereNotNull('confirmed_at'),
            ]))
            ->columns([
                TextColumn::make('title')
                    ->label(__('section-engine-audience::admin.name'))
                    ->searchable()
                    ->description(fn (Offer $record): ?string => self::hasDisabledPersonalDataMapping($record)
                        ? __('section-engine-audience::offers.delivery_blocked')
                        : null)
                    ->color(fn (Offer $record): ?string => self::hasDisabledPersonalDataMapping($record) ? 'danger' : null),
                TextColumn::make('list.name')->label(__('section-engine-audience::admin.list')),
                TextColumn::make('status')
                    ->label(__('section-engine-audience::offers.status.label'))
                    ->badge()
                    ->formatStateUsing(fn (OfferStatus $state): string => __('section-engine-audience::offers.status.'.$state->value))
                    ->color(fn (OfferStatus $state): string => $state === OfferStatus::Published ? 'success' : 'warning'),
                TextColumn::make('requests')
                    ->label(__('section-engine-audience::offers.requests.label'))
                    ->state(fn (Offer $record): string => $record->status === OfferStatus::Draft
                        ? '—'
                        : __('section-engine-audience::offers.requests.count', [
                            'requests' => (int) $record->claims_count,
                            'confirmed' => (int) $record->confirmed_claims_count,
                        ])),
            ])
            ->emptyState(fn () => view('section-engine-audience::filament.offers.empty-state', [
                'createUrl' => self::getUrl('create'),
            ]))
            ->recordUrl(fn (Offer $record): string => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('copy_link')
                    ->label(__('section-engine-audience::offers.copy_link'))
                    ->icon('heroicon-o-link')
                    ->iconButton()
                    ->tooltip(__('section-engine-audience::offers.copy_link'))
                    ->visible(fn (Offer $record): bool => $record->status === OfferStatus::Published)
                    ->alpineClickHandler(fn (Offer $record): string => 'event.stopPropagation(); window.navigator.clipboard.writeText('.Js::from(self::automaticPageUrl($record)).'); $tooltip('.Js::from(__('section-engine-audience::offers.link_copied')).', { timeout: 1500 });'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->modalDescription(__('section-engine-audience::offers.delete_warning')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Offers\Pages\ListOffers::route('/'),
            'create' => Offers\Pages\CreateOffer::route('/create'),
            'edit' => EditOffer::route('/{record}/edit'),
        ];
    }
}
