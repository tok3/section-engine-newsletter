<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Filament\Resources\DeliveryResource;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\CreateOffer;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\ListOffers;
use Tok3\SectionEngineAudience\Filament\Widgets\AudienceOverview;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class OffersAdminTest extends AdminTestCase
{
    public function test_new_offer_form_has_exactly_the_three_approved_decisions(): void
    {
        Livewire::test(CreateOffer::class)
            ->assertSchemaComponentExists('offer-create-card', null, fn ($component): bool => $component instanceof Section)
            ->assertFormFieldExists('title')
            ->assertFormFieldExists('resource_kind', fn ($field): bool => $field instanceof ToggleButtons)
            ->assertFormFieldExists('resource_file')
            ->assertFormFieldExists('resource_url')
            ->assertFormFieldExists('audience_list')
            ->assertFormFieldDoesNotExist('key')
            ->assertFormFieldDoesNotExist('status')
            ->assertFormFieldDoesNotExist('consent_mode')
            ->assertFormFieldDoesNotExist('access_lifetime_days')
            ->assertSee(__('section-engine-audience::offers.save_as_draft'));
    }

    public function test_new_offer_defaults_to_the_list_used_by_the_latest_offer(): void
    {
        $lastUsed = NewsletterList::factory()->create(['name' => 'Zuletzt verwendet']);
        NewsletterList::factory()->create(['name' => 'Neuere Liste']);
        Offer::factory()->create(['list_id' => $lastUsed->id]);

        Livewire::test(CreateOffer::class)
            ->assertFormSet(['audience_list' => (string) $lastUsed->id]);
    }

    public function test_new_offer_defaults_to_the_newest_active_list_without_a_previous_offer_list(): void
    {
        NewsletterList::factory()->create(['name' => 'Ältere Liste']);
        $newestActive = NewsletterList::factory()->create(['name' => 'Neueste aktive Liste']);
        NewsletterList::factory()->create(['name' => 'Inaktive Liste', 'active' => false]);

        Livewire::test(CreateOffer::class)
            ->assertFormSet(['audience_list' => (string) $newestActive->id]);
    }

    public function test_new_offer_falls_back_to_the_newest_active_list_when_the_last_used_list_is_inactive(): void
    {
        $previouslyUsed = NewsletterList::factory()->create(['name' => 'Früher verwendet']);
        $newestActive = NewsletterList::factory()->create(['name' => 'Neueste aktive Liste']);
        $inactive = NewsletterList::factory()->create(['name' => 'Zuletzt verwendet', 'active' => false]);
        Offer::factory()->create(['list_id' => $previouslyUsed->id]);
        Offer::factory()->create(['list_id' => $inactive->id]);

        Livewire::test(CreateOffer::class)
            ->assertFormSet(['audience_list' => (string) $newestActive->id]);
    }

    public function test_new_offer_defaults_to_no_list_only_when_no_active_list_exists(): void
    {
        NewsletterList::factory()->create(['active' => false]);

        Livewire::test(CreateOffer::class)
            ->assertFormSet(['audience_list' => 'none']);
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

    public function test_new_offer_is_saved_as_a_derived_draft_and_redirects_to_its_detail(): void
    {
        app()->setLocale('de');

        Livewire::test(CreateOffer::class)
            ->fillForm([
                'title' => 'Video Kurs',
                'resource_kind' => 'link',
                'resource_url' => 'https://video.example/watch/42',
                'audience_list' => 'none',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $offer = Offer::query()->sole();
        $this->assertSame('video-kurs', $offer->key);
        $this->assertSame(OfferStatus::Draft, $offer->status);
        $this->assertSame(DeliveryType::ExternalRedirect, $offer->delivery_type);
        $this->assertSame(['url' => 'https://video.example/watch/42', 'mode' => 'anonymous', 'mappings' => [], 'personal_data_acknowledged' => false], $offer->delivery_config);
        $this->assertSame(ConsentMode::NoList, $offer->consent_mode);
        $this->assertNull($offer->list_id);
        $this->assertSame(7, $offer->access_lifetime_days);
    }

    public function test_offer_key_change_updates_the_tag_and_warns_for_a_published_offer(): void
    {
        $published = Offer::factory()->create(['key' => 'published-offer']);

        Livewire::test(EditOffer::class, ['record' => $published->id])
            ->fillForm(['key' => 'renamed-offer'])
            ->assertSee('{{ leadmagnet:renamed-offer }}')
            ->assertSchemaComponentVisible('offer-key-change-warning')
            ->assertSee(__('section-engine-audience::offers.key_change_warning'));

        $unusedDraft = Offer::factory()->draft()->create(['key' => 'unused-draft']);

        Livewire::test(EditOffer::class, ['record' => $unusedDraft->id])
            ->fillForm(['key' => 'renamed-draft'])
            ->assertSchemaComponentHidden('offer-key-change-warning');
    }

    public function test_offer_list_has_approved_empty_state_and_status_request_columns(): void
    {
        app()->setLocale('de');

        $emptyState = view('section-engine-audience::filament.offers.empty-state', [
            'createUrl' => OfferResource::getUrl('create'),
        ])->render();
        $this->assertStringContainsString('data-sea-audience-empty-state', $emptyState);
        $this->assertStringContainsString('data-sea-audience-empty-steps', $emptyState);
        $this->assertSame(3, substr_count($emptyState, '<div data-sea-audience-empty-step>'));
        $this->assertStringContainsString('grid-template-columns: repeat(3, minmax(0, 1fr))', $emptyState);

        Livewire::test(ListOffers::class)
            ->assertSee(__('section-engine-audience::offers.empty.heading'))
            ->assertSee(__('section-engine-audience::offers.empty.step_title'))
            ->assertSee(__('section-engine-audience::offers.empty.step_resource'))
            ->assertSee(__('section-engine-audience::offers.empty.step_publish'));

        $list = NewsletterList::factory()->create(['key' => 'ki']);
        $draft = Offer::factory()->draft()->create(['list_id' => $list->id, 'key' => 'entwurf']);
        $published = Offer::factory()->create(['list_id' => $list->id, 'key' => 'inventur']);
        Claim::factory()->create(['offer_id' => $published->id, 'status' => ClaimStatus::Pending, 'confirmed_at' => null]);
        Claim::factory()->create(['offer_id' => $published->id, 'status' => ClaimStatus::Fulfilled, 'confirmed_at' => now()]);

        Livewire::test(ListOffers::class)
            ->assertCanSeeTableRecords([$draft, $published])
            ->assertTableColumnStateSet('status', OfferStatus::Draft, $draft)
            ->assertTableColumnStateSet('requests', '—', $draft)
            ->assertTableColumnStateSet('requests', '2 · 1 bestätigt', $published)
            ->assertTableActionExists('copy_link', fn (Action $action): bool => $action->getView() === Action::ICON_BUTTON_VIEW
                && $action->getTooltip() === __('section-engine-audience::offers.copy_link'), $published)
            ->assertTableActionHidden('copy_link', $draft)
            ->assertTableActionDoesNotExist(['open', 'edit', 'delete'])
            ->assertTableBulkActionExists('delete');

        $component = Livewire::test(ListOffers::class);
        $this->assertSame(OfferResource::getUrl('edit', ['record' => $published]), $component->instance()->getTable()->getRecordUrl($published));
        $this->assertCount(1, $component->instance()->getTable()->getRecordActions());
        $this->assertLessThanOrEqual(4, count($component->instance()->getTable()->getColumns()));

        $bulkOffer = Offer::factory()->draft()->create();
        Livewire::test(ListOffers::class)->callTableBulkAction('delete', [$bulkOffer]);
        $this->assertSoftDeleted($bulkOffer);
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
        $blocked = __('section-engine-audience::offers.delivery_blocked');

        $list = Livewire::test(ListOffers::class);
        $this->assertSame(2, substr_count($list->html(), $blocked));
        $this->assertStringNotContainsString($warning, $list->html());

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

        $offer = Offer::factory()->create();

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->assertSchemaComponentExists('offer-locale-tabs')
            ->assertFormFieldDoesNotExist('copy.de.heading')
            ->assertFormFieldExists('copy.de.consent_text')
            ->assertFormFieldExists('copy.de.consent_label')
            ->assertFormFieldExists('copy.de.confirmation_subject')
            ->assertFormFieldExists('copy.de.result_text')
            ->assertFormFieldExists('copy.de.delivery_subject')
            ->assertFormFieldDoesNotExist('copy.en.heading')
            ->assertFormFieldExists('copy.en.delivery_intro')
            ->assertFormFieldExists('copy.en.button_text')
            ->assertFormFieldExists('copy.en.download_title')
            ->assertFormFieldExists('copy.en.download_text')
            ->assertFormFieldExists('copy.en.download_button')
            ->assertFormFieldExists('copy.en.download_home');
    }

    public function test_offer_form_persists_localized_required_consent_label(): void
    {
        $offer = Offer::factory()->create();

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->fillForm(['copy.de.consent_label' => 'Ich fordere den Leitfaden verbindlich an.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'Ich fordere den Leitfaden verbindlich an.',
            $offer->fresh()->copy['de']['consent_label'],
        );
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
