<?php

namespace Tok3\SectionEngineAudience\Filament\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngine\Support\LiveTagUsageFinder;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\ExternalMappingSource;
use Tok3\SectionEngineAudience\Enums\ExternalRedirectMode;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Support\AutomaticOfferPage;

/** @extends AuthorizedResource<Offer> */
class OfferResource extends AuthorizedResource
{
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
        /** @var array<string, string> $locales */
        $locales = config('section-engine.locales.available', ['de' => 'Deutsch', 'en' => 'English', 'es' => 'Español']);

        $basics = Section::make(__('section-engine-audience::offers.basics'))
            ->key('basics-section', isInheritable: false)
            ->schema([
                Placeholder::make('personal_data_mapping_disabled_warning')
                    ->hiddenLabel()
                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::offers.personal_data_mapping_disabled_warning')).'</strong>'))
                    ->visible(fn (?Offer $record): bool => $record !== null && self::hasDisabledPersonalDataMapping($record)),
                TextInput::make('title')->label(__('section-engine-audience::admin.name'))->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('key', Str::slug((string) $state))),
                TextInput::make('key')->label(__('section-engine-audience::admin.key'))->required()->maxLength(255)->regex('/\A[a-z0-9_-]+\z/')->unique(ignoreRecord: true)->live(onBlur: true),
                Toggle::make('active')->label(__('section-engine-audience::admin.active'))->helperText(__('section-engine-audience::offers.active_help'))->default(true),
                Textarea::make('description')->label(__('section-engine-audience::admin.description')),
            ]);
        $consent = Section::make(__('section-engine-audience::offers.consent'))
            ->key('consent-section', isInheritable: false)
            ->schema([
                Select::make('list_id')->label(__('section-engine-audience::admin.list'))->options(fn () => NewsletterList::query()->where('active', true)->pluck('name', 'id'))->searchable()
                    ->required(fn (Get $get): bool => $get('consent_mode') !== ConsentMode::NoList->value)
                    ->visible(fn (Get $get): bool => $get('consent_mode') !== ConsentMode::NoList->value)->live(),
                Select::make('consent_mode')->label(__('section-engine-audience::offers.consent_mode'))->options(self::consentModeOptions())
                    ->helperText(__('section-engine-audience::offers.consent_mode_help'))->default(ConsentMode::ListRequired->value)->required()->live(),
            ]);
        $delivery = Section::make(__('section-engine-audience::offers.delivery'))
            ->key('delivery-section', isInheritable: false)
            ->schema([
                Select::make('delivery_type')->label(__('section-engine-audience::offers.delivery_type'))->options([
                    DeliveryType::PrivateFile->value => __('section-engine-audience::offers.delivery_types.private_file'),
                    DeliveryType::InternalRedirect->value => __('section-engine-audience::offers.delivery_types.internal_redirect'),
                    DeliveryType::ExternalRedirect->value => __('section-engine-audience::offers.delivery_types.external_redirect'),
                ])->default(DeliveryType::PrivateFile->value)->required()->live(),
                FileUpload::make('delivery_config.path')->label(__('section-engine-audience::offers.delivery_types.private_file'))
                    ->disk(fn (): string => (string) (config('audience.private_disk') ?: config('filesystems.default', 'local')))
                    ->visibility('private')
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::PrivateFile->value),
                TextInput::make('delivery_config.url')->label(__('section-engine-audience::offers.delivery_types.internal_redirect'))
                    ->helperText(self::internalDestinationWarning())
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::InternalRedirect->value),
                TextInput::make('delivery_config.external_url')->label(__('section-engine-audience::offers.delivery_types.external_redirect'))
                    ->url()->required(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)
                    ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)->live(onBlur: true),
            ]);
        $dataTransfer = Section::make(__('section-engine-audience::offers.data_transfer'))
            ->key('data-transfer-section', isInheritable: false)
            ->visible(fn (Get $get): bool => $get('delivery_type') === DeliveryType::ExternalRedirect->value)
            ->schema([
                Select::make('delivery_config.mode')->label(__('section-engine-audience::offers.external_mode'))->options([
                    ExternalRedirectMode::Anonymous->value => __('section-engine-audience::offers.external_modes.anonymous'),
                    ExternalRedirectMode::Parameterized->value => __('section-engine-audience::offers.external_modes.parameterized'),
                ])->default(ExternalRedirectMode::Anonymous->value)->required()->live(),
                Repeater::make('delivery_config.mappings')->label(__('section-engine-audience::offers.external_mappings'))
                    ->schema([
                        TextInput::make('parameter')->label(__('section-engine-audience::offers.mapping_parameter'))->required()->maxLength(128)->live(onBlur: true),
                        Select::make('source')->label(__('section-engine-audience::offers.mapping_source'))
                            ->options(fn (): array => app(ExternalMappingConfiguration::class)->sourceOptions())->required()->live(),
                        TextInput::make('value')->label(__('section-engine-audience::offers.mapping_value'))
                            ->visible(fn (Get $get): bool => $get('source') === ExternalMappingSource::Fixed->value)->live(onBlur: true),
                    ])
                    ->visible(fn (Get $get): bool => $get('delivery_config.mode') === ExternalRedirectMode::Parameterized->value)
                    ->default([]),
                Placeholder::make('personal_data_warning')->key('personal-data-warning')
                    ->content(fn (): HtmlString => new HtmlString('<strong>'.e(__('section-engine-audience::offers.personal_data_warning')).'</strong>'))
                    ->visible(fn (Get $get): bool => self::mapsEmail($get)),
                Toggle::make('delivery_config.personal_data_acknowledged')
                    ->label(__('section-engine-audience::offers.personal_data_acknowledgement'))
                    ->helperText(__('section-engine-audience::offers.personal_data_warning'))
                    ->accepted()->required()
                    ->visible(fn (Get $get): bool => self::mapsEmail($get)),
                Placeholder::make('external_preview')->label(__('section-engine-audience::offers.external_preview'))
                    ->content(fn (Get $get): string => self::externalPreview($get)),
            ])->collapsed();
        $postConfirmation = Section::make(__('section-engine-audience::offers.post_confirmation'))
            ->key('post-confirmation-section', isInheritable: false)
            ->schema([
                TextInput::make('access_lifetime_days')->numeric()->minValue(1)->maxValue(365)->default((int) config('audience.access_lifetime_days', 7))->required(),
            ])->collapsed();
        $texts = Section::make(__('section-engine-audience::admin.texts_section'))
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
        $publishing = Section::make(__('section-engine-audience::offers.publishing'))
            ->key('publishing-section', isInheritable: false)
            ->schema([
                Toggle::make('automatic_page_enabled')->label(__('section-engine-audience::offers.automatic_page'))->default(true),
                Toggle::make('exclude_from_search_engines')->label(__('section-engine-audience::offers.exclude_search'))->helperText(__('section-engine-audience::offers.exclude_search_help'))->default(false),
                TextInput::make('default_source_tag')->maxLength(64),
                TagsInput::make('allowed_source_values'),
                TextInput::make('automatic_page_url')->label(__('section-engine-audience::offers.page_link'))
                    ->formatStateUsing(fn (?Offer $record): string => $record ? self::automaticPageUrl($record) : '—')
                    ->readOnly()->dehydrated(false)->copyable(),
                Placeholder::make('snippet')->label(__('section-engine-audience::offers.leadmagnet_tag'))->content(fn (?Offer $record): string => $record ? '{{ leadmagnet:'.$record->key.' }}' : '—'),
                Placeholder::make('usage')->hiddenLabel()->content(fn (?Offer $record): HtmlString|string => $record ? self::usageHtml($record) : ''),
            ]);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->key('offer-form-layout', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Group::make([$basics, $delivery, $dataTransfer, $texts])
                        ->key('offer-primary-stack', isInheritable: false),
                    Group::make([$consent, $publishing, $postConfirmation])
                        ->key('offer-settings-stack', isInheritable: false),
                ]),
        ]);
    }

    /** @return array<int, TextInput|Textarea> */
    private static function localeCopyFields(string $locale): array
    {
        return [
            TextInput::make('copy.'.$locale.'.heading')->label(__('section-engine-audience::offers.copy.heading'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.heading', [], $locale) : null),
            Textarea::make('copy.'.$locale.'.intro')->label(__('section-engine-audience::offers.copy.intro'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.intro', [], $locale) : null),
            TextInput::make('copy.'.$locale.'.cta')->label(__('section-engine-audience::offers.copy.cta'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.cta', [], $locale) : null),
            Textarea::make('copy.'.$locale.'.consent_text')->label(__('section-engine-audience::offers.copy.consent_text')),
            TextInput::make('copy.'.$locale.'.confirmation_subject')->label(__('section-engine-audience::offers.copy.confirmation_subject'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.confirmation_subject', [], $locale) : null),
            Textarea::make('copy.'.$locale.'.confirmation_intro')->label(__('section-engine-audience::offers.copy.confirmation_intro')),
            Textarea::make('copy.'.$locale.'.result_text')->label(__('section-engine-audience::offers.copy.result_text')),
            TextInput::make('copy.'.$locale.'.delivery_subject')->label(__('section-engine-audience::offers.copy.delivery_subject'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.delivery_subject', [], $locale) : null),
            Textarea::make('copy.'.$locale.'.delivery_intro')->label(__('section-engine-audience::offers.copy.delivery_intro')),
            TextInput::make('copy.'.$locale.'.button_text')->label(__('section-engine-audience::offers.copy.button_text'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.button_text', [], $locale) : null),
            TextInput::make('copy.'.$locale.'.download_title')->label(__('section-engine-audience::offers.copy.download_title'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.download_title', [], $locale) : null),
            Textarea::make('copy.'.$locale.'.download_text')->label(__('section-engine-audience::offers.copy.download_text'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.download_text', [], $locale) : null),
            TextInput::make('copy.'.$locale.'.download_button')->label(__('section-engine-audience::offers.copy.download_button'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.download_button', [], $locale) : null),
            TextInput::make('copy.'.$locale.'.download_home')->label(__('section-engine-audience::offers.copy.download_home'))->default(fn (string $operation): ?string => $operation === 'create' ? __('section-engine-audience::offers.defaults.download_home', [], $locale) : null),
        ];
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

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label(__('section-engine-audience::admin.name'))->searchable(),
            TextColumn::make('list.name')->label(__('section-engine-audience::admin.list')),
            TextColumn::make('consent_mode')->label(__('section-engine-audience::offers.consent_mode'))->formatStateUsing(fn (ConsentMode $state): string => self::consentModeOptions()[$state->value]),
            TextColumn::make('personal_data_mapping_warning')
                ->label(__('section-engine-audience::offers.data_transfer'))
                ->state(fn (Offer $record): ?string => self::hasDisabledPersonalDataMapping($record)
                    ? __('section-engine-audience::offers.personal_data_mapping_disabled_warning')
                    : null)
                ->color('danger')
                ->wrap(),
            TextColumn::make('automatic_page_url')->label(__('section-engine-audience::offers.page_link'))->state(fn (Offer $record): string => self::automaticPageUrl($record))->copyable(),
            TextColumn::make('snippet')->label(__('section-engine-audience::offers.leadmagnet_tag'))->state(fn (Offer $record): string => '{{ leadmagnet:'.$record->key.' }}')->copyable(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make()->modalDescription(__('section-engine-audience::offers.delete_warning')),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Offers\Pages\ListOffers::route('/'),
            'create' => Offers\Pages\CreateOffer::route('/create'),
            'edit' => Offers\Pages\EditOffer::route('/{record}/edit'),
        ];
    }
}
