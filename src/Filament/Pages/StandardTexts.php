<?php

namespace Tok3\SectionEngineAudience\Filament\Pages;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\LiveTags\LeadMagnetLiveTagProvider;
use Tok3\SectionEngineAudience\Models\AudienceSettings;
use Tok3\SectionEngineAudience\Models\Offer;

/** @property-read Schema $form */
class StandardTexts extends Page
{
    protected static ?string $slug = 'audience-standard-texts';

    protected static ?int $navigationSort = 40;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected string $view = 'section-engine-audience::filament.pages.standard-texts';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return app(SectionEngineAccess::class)->allows();
    }

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return __('section-engine-audience::admin.audience');
    }

    public static function getNavigationLabel(): string
    {
        return __('section-engine-audience::standard-texts.title');
    }

    public function getTitle(): string
    {
        return __('section-engine-audience::standard-texts.title');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $settings = AudienceSettings::current();
        $this->form->fill([
            'offer_copy' => $settings->offer_copy,
            'mail_brand_name' => $settings->mail_brand_name,
            'mail_logo_path' => $settings->mail_logo_path,
            'mail_logo_width' => $settings->mail_logo_width,
            'mail_accent_color' => $settings->mail_accent_color,
            'mail_footer' => $settings->mail_footer,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var array<string, string> $locales */
        $locales = config('section-engine.locales.available', ['de' => 'Deutsch', 'en' => 'English']);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->key('standard-texts-layout', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make(__('section-engine-audience::standard-texts.defaults'))
                            ->description(__('section-engine-audience::standard-texts.intro'))
                            ->schema([
                                Tabs::make()->key('standard-texts-locales', isInheritable: false)->tabs(
                                    collect($locales)->map(
                                        fn (string $label, string $locale): Tab => Tab::make($label)
                                            ->key('standard-texts-'.$locale, isInheritable: false)
                                            ->schema($this->localeFields($locale)),
                                    )->values()->all(),
                                ),
                            ]),
                        Section::make(__('section-engine-audience::standard-texts.branding'))
                            ->schema([
                                TextInput::make('mail_brand_name')
                                    ->label(__('section-engine-audience::standard-texts.brand_name'))
                                    ->maxLength(255),
                                FileUpload::make('mail_logo_path')
                                    ->label(__('section-engine-audience::standard-texts.logo'))
                                    ->image()
                                    ->disk(fn (): string => (string) config('audience.mail.logo_disk', 'public'))
                                    ->directory('audience-mail')
                                    ->visibility('public'),
                                TextInput::make('mail_logo_width')
                                    ->label(__('section-engine-audience::standard-texts.logo_width'))
                                    ->numeric()->minValue(1)->maxValue(280),
                                ColorPicker::make('mail_accent_color')
                                    ->label(__('section-engine-audience::standard-texts.accent')),
                            ]),
                    ])->key('standard-texts-fields', isInheritable: false),
                    Group::make([
                        Section::make(__('section-engine-audience::standard-texts.preview'))
                            ->schema([
                                View::make('section-engine-audience::filament.offers.standard-texts-preview')
                                    ->key('standard-texts-preview', isInheritable: false)
                                    ->viewData(fn (Get $get): array => ['html' => $this->previewHtml($get)]),
                            ]),
                    ])->key('standard-texts-preview-stack', isInheritable: false),
                ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        AudienceSettings::query()->updateOrCreate(['id' => 1], $data);
        Notification::make()->title(__('section-engine-audience::standard-texts.saved'))->success()->send();
    }

    /** @return array<int, Fieldset> */
    private function localeFields(string $locale): array
    {
        $offerPage = [
            Textarea::make('offer_copy.'.$locale.'.intro')->label(__('section-engine-audience::offers.copy.intro')),
            TextInput::make('offer_copy.'.$locale.'.cta')->label(__('section-engine-audience::offers.copy.cta')),
            TextInput::make('offer_copy.'.$locale.'.consent_label')->label(__('section-engine-audience::offers.copy.consent_label')),
        ];
        $emails = [
            TextInput::make('offer_copy.'.$locale.'.confirmation_subject')->label(__('section-engine-audience::offers.copy.confirmation_subject')),
            Textarea::make('offer_copy.'.$locale.'.confirmation_intro')->label(__('section-engine-audience::offers.copy.confirmation_intro')),
            Textarea::make('offer_copy.'.$locale.'.result_text')->label(__('section-engine-audience::offers.copy.result_text')),
            TextInput::make('offer_copy.'.$locale.'.delivery_subject')->label(__('section-engine-audience::offers.copy.delivery_subject')),
            Textarea::make('offer_copy.'.$locale.'.delivery_intro')->label(__('section-engine-audience::offers.copy.delivery_intro')),
            TextInput::make('offer_copy.'.$locale.'.button_text')->label(__('section-engine-audience::offers.copy.button_text')),
            TextInput::make('mail_footer.'.$locale)->label(__('section-engine-audience::standard-texts.footer')),
        ];
        $download = [
            TextInput::make('offer_copy.'.$locale.'.download_title')->label(__('section-engine-audience::offers.copy.download_title')),
            Textarea::make('offer_copy.'.$locale.'.download_text')->label(__('section-engine-audience::offers.copy.download_text')),
            TextInput::make('offer_copy.'.$locale.'.download_button')->label(__('section-engine-audience::offers.copy.download_button')),
            TextInput::make('offer_copy.'.$locale.'.download_home')->label(__('section-engine-audience::offers.copy.download_home')),
        ];

        foreach ([...$offerPage, ...$emails, ...$download] as $field) {
            if (str_starts_with($field->getName(), 'offer_copy.')) {
                $field->placeholder(__('section-engine-audience::offers.defaults.'.str($field->getName())->afterLast('.'), [], $locale));
            }
            $field->live(onBlur: true);
        }

        return [
            Fieldset::make(__('section-engine-audience::standard-texts.offer_page'))
                ->key('standard-offer-page-'.$locale, isInheritable: false)
                ->schema($offerPage)->columns(1),
            Fieldset::make(__('section-engine-audience::standard-texts.emails'))
                ->key('standard-emails-'.$locale, isInheritable: false)
                ->schema($emails)->columns(1),
            Fieldset::make(__('section-engine-audience::standard-texts.download'))
                ->key('standard-download-'.$locale, isInheritable: false)
                ->schema($download)->columns(1),
        ];
    }

    private function previewHtml(Get $get): string
    {
        $locale = (string) config('section-engine.locales.default', app()->getLocale());
        $offer = new Offer([
            'key' => 'vorschau',
            'title' => __('section-engine-audience::standard-texts.sample_title', [], $locale),
            'status' => OfferStatus::Draft,
            'consent_mode' => ConsentMode::NoList,
            'delivery_type' => DeliveryType::PrivateFile,
            'delivery_config' => ['disk' => 'private', 'path' => 'preview.pdf'],
            'access_lifetime_days' => 7,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => false,
            'copy' => $get('offer_copy'),
        ]);
        $offer->setRelation('list', null);

        return app(LeadMagnetLiveTagProvider::class)->renderOffer(
            $offer,
            LiveTokenRenderContext::editor($locale, url: url('/angebot/vorschau')),
            standalone: true,
        );
    }
}
