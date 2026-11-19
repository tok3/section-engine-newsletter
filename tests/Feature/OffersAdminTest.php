<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\DeliveryResource;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\CreateOffer;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\ListOffers;
use Tok3\SectionEngineAudience\Filament\Widgets\AudienceOverview;
use Tok3\SectionEngineAudience\Mail\OfferPreviewMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\SendOfferTestMail;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class OffersAdminTest extends AdminTestCase
{
    public function test_offer_form_uses_two_stacks_and_keeps_publishing_visible_and_copyable(): void
    {
        Livewire::test(CreateOffer::class)
            ->assertSchemaComponentExists('offer-form-layout', null, fn ($component): bool => $component instanceof Grid
                && $component->getColumns('default') === 1
                && $component->getColumns('lg') === 2
                && $component->getColumnSpan('default') === 'full')
            ->assertSchemaComponentExists('offer-primary-stack', null, fn ($component): bool => $component instanceof Group)
            ->assertSchemaComponentExists('offer-settings-stack', null, fn ($component): bool => $component instanceof Group)
            ->assertSchemaComponentExists('publishing-section', null, function ($component): bool {
                if (! $component instanceof Section || $component->isCollapsed()) {
                    return false;
                }

                $fields = collect($component->getChildComponents())->map(fn ($field): ?string => method_exists($field, 'getName') ? $field->getName() : null);

                return $fields->search('automatic_page_url') < $fields->search('default_source_tag');
            })
            ->assertFormFieldExists('active')
            ->assertFormFieldExists('list_id')
            ->assertFormFieldExists('automatic_page_url', fn ($field): bool => $field instanceof TextInput && $field->isCopyable());
    }

    public function test_plugin_registers_offer_delivery_resources_and_overview_for_core_authorized_users(): void
    {
        $panel = Filament::getCurrentPanel();

        $this->assertContains(OfferResource::class, $panel->getResources());
        $this->assertContains(DeliveryResource::class, $panel->getResources());
        $this->assertContains(AudienceOverview::class, $panel->getWidgets());
        $this->assertTrue(OfferResource::canViewAny());
        $this->assertTrue(DeliveryResource::canViewAny());

        auth()->logout();
        $this->assertFalse(OfferResource::canViewAny());
        $this->assertFalse(DeliveryResource::canViewAny());
    }

    public function test_offer_form_explains_all_consent_modes_and_defaults_to_indexable_automatic_pages(): void
    {
        app()->setLocale('de');

        Livewire::test(CreateOffer::class)
            ->assertSchemaComponentExists('basics-section')
            ->assertSchemaComponentExists('consent-section')
            ->assertSchemaComponentExists('delivery-section')
            ->assertSchemaComponentExists('post-confirmation-section')
            ->assertSchemaComponentExists('publishing-section')
            ->assertFormFieldExists('active', fn (Toggle $field): bool => filled($field->getHelperTextId()))
            ->assertFormFieldExists('consent_mode', fn (Select $field): bool => filled($field->getHelperTextId()))
            ->assertFormFieldExists('exclude_from_search_engines', fn (Toggle $field): bool => filled($field->getHelperTextId()))
            ->assertFormSet([
                'active' => true,
                'automatic_page_enabled' => true,
                'exclude_from_search_engines' => false,
                'access_lifetime_days' => 7,
            ]);

        $this->assertSame([
            'list_required' => 'Newsletter als Gegenleistung',
            'list_optional' => 'Newsletter optional anbieten',
            'no_list' => 'Nur ausliefern, keine Liste',
        ], OfferResource::consentModeOptions());
    }

    public function test_offer_table_exposes_copyable_page_link_tag_and_core_usage(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'ki']);
        $offer = Offer::factory()->create(['list_id' => $list->id, 'key' => 'inventur']);

        Livewire::test(ListOffers::class)
            ->assertCanSeeTableRecords([$offer])
            ->assertTableColumnStateSet('automatic_page_url', 'http://localhost/angebot/ki/inventur', $offer)
            ->assertTableColumnStateSet('snippet', '{{ leadmagnet:inventur }}', $offer);

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->assertFormSet(['automatic_page_url' => 'http://localhost/angebot/ki/inventur'])
            ->assertSee('{{ leadmagnet:inventur }}')
            ->assertSee(__('section-engine-audience::offers.no_embeds'));
    }

    public function test_saved_email_mappings_show_a_persistent_backend_warning_when_runtime_mapping_is_disabled(): void
    {
        config(['audience.allow_personal_data_in_urls' => false]);
        $offers = Offer::factory()->count(2)->create([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/resource',
                'mode' => 'parameterized',
                'mappings' => [['parameter' => 'email', 'source' => 'email']],
                'personal_data_acknowledged' => true,
            ],
        ]);
        $warning = __('section-engine-audience::offers.personal_data_mapping_disabled_warning');

        $list = Livewire::test(ListOffers::class);
        $this->assertSame(2, substr_count($list->html(), $warning));

        foreach ($offers as $offer) {
            Livewire::test(EditOffer::class, ['record' => $offer->id])
                ->assertSee($warning);
        }
    }

    public function test_offer_form_exposes_localized_copy_for_every_configured_site_language(): void
    {
        config([
            'section-engine.locales.default' => 'de',
            'section-engine.locales.available' => ['de' => 'Deutsch', 'en' => 'English'],
        ]);

        Livewire::test(CreateOffer::class)
            ->assertSchemaComponentExists('offer-locale-tabs')
            ->assertFormFieldExists('copy.de.heading')
            ->assertFormFieldExists('copy.de.consent_text')
            ->assertFormFieldExists('copy.de.confirmation_subject')
            ->assertFormFieldExists('copy.de.result_text')
            ->assertFormFieldExists('copy.de.delivery_subject')
            ->assertFormFieldExists('copy.en.heading')
            ->assertFormFieldExists('copy.en.delivery_intro')
            ->assertFormFieldExists('copy.en.button_text')
            ->assertFormFieldExists('copy.en.download_title')
            ->assertFormFieldExists('copy.en.download_text')
            ->assertFormFieldExists('copy.en.download_button')
            ->assertFormFieldExists('copy.en.download_home');
    }

    public function test_test_mail_uses_synthetic_preview_data_and_the_requested_address(): void
    {
        Mail::fake();
        $offer = Offer::factory()->create();

        app(SendOfferTestMail::class)->handle($offer, 'editor@example.org', 'de');

        Mail::assertSent(OfferPreviewMail::class, function (OfferPreviewMail $mail): bool {
            $mail->assertTo('editor@example.org');

            return $mail->offerTitle !== '' && $mail->audienceLocale === 'de' && $mail->syntheticAccessUrl === 'https://example.test/angebot/test-zugriff';
        });
    }

    public function test_overview_separates_claim_states_and_groups_them_by_offer_list_source_and_page(): void
    {
        $offer = Offer::factory()->create();
        foreach ([ClaimStatus::Pending, ClaimStatus::Confirmed, ClaimStatus::Fulfilled, ClaimStatus::Failed] as $status) {
            Claim::factory()->create([
                'offer_id' => $offer->id,
                'status' => $status,
                'source_tag' => 'youtube',
                'source_page_id' => 42,
            ]);
        }

        $counts = app(AudienceOverview::class)->counts();

        $this->assertSame(1, $counts['status']['requested']);
        $this->assertSame(1, $counts['status']['confirmed']);
        $this->assertSame(1, $counts['status']['fulfilled']);
        $this->assertSame(1, $counts['status']['failed']);
        $this->assertSame(4, $counts['offers'][$offer->title]);
        $this->assertSame(4, $counts['lists'][$offer->list->name]);
        $this->assertSame(4, $counts['sources']['youtube']);
        $this->assertSame(4, $counts['pages']['42']);
    }

    public function test_overview_warns_when_queued_deliveries_have_not_started_for_several_minutes(): void
    {
        config(['audience.delivery_queue_warning_minutes' => 5]);
        Delivery::factory()->create([
            'claim_id' => Claim::factory()->create()->id,
            'status' => DeliveryStatus::Queued,
            'created_at' => now()->subMinutes(6),
        ]);
        Delivery::factory()->create([
            'claim_id' => Claim::factory()->create()->id,
            'status' => DeliveryStatus::Queued,
            'created_at' => now()->subMinutes(4),
        ]);
        Delivery::factory()->create([
            'claim_id' => Claim::factory()->create()->id,
            'status' => DeliveryStatus::Succeeded,
            'created_at' => now()->subHour(),
        ]);

        $warning = app(AudienceOverview::class)->queuedDeliveryWarning();

        $this->assertSame(['count' => 1, 'minutes' => 5], $warning);
        Livewire::test(AudienceOverview::class)
            ->assertSee(__('section-engine-audience::queue.stuck_title'))
            ->assertSee(__('section-engine-audience::queue.stuck_help', ['minutes' => 5]));
    }
}
