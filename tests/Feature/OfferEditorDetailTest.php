<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\OfferPreviewRenderer;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class OfferEditorDetailTest extends AdminTestCase
{
    public function test_detail_uses_wide_preview_and_ordered_aside_with_collapsed_editor_sections(): void
    {
        $offer = Offer::factory()->draft()->create();

        $component = Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->assertSchemaComponentExists('offer-detail-layout', null, fn ($component): bool => $component instanceof Grid
                && $component->getColumns('default') === 1
                && $component->getColumns('lg') === 3)
            ->assertSchemaComponentExists('offer-preview-stack', null, fn ($component): bool => $component instanceof Group
                && $component->getColumnSpan('lg') === 2)
            ->assertSchemaComponentExists('offer-action-stack', null, fn ($component): bool => $component instanceof Group
                && $component->getColumnSpan('lg') === 1)
            ->assertSchemaComponentExists('offer-preview-tabs', null, fn ($component): bool => $component instanceof Tabs)
            ->assertSee(__('section-engine-audience::offers.preview_help'))
            ->assertSchemaComponentExists('share-section', null, fn ($component): bool => $component instanceof Section)
            ->assertSchemaComponentExists('test-section', null, fn ($component): bool => $component instanceof Section)
            ->assertSchemaComponentExists('status-section', null, fn ($component): bool => $component instanceof Section)
            ->assertSchemaComponentExists('offer-texts-section', null, fn ($component): bool => $component instanceof Section && $component->isCollapsed())
            ->assertSchemaComponentExists('offer-advanced-section', null, fn ($component): bool => $component instanceof Section && $component->isCollapsed())
            ->assertFormFieldExists('automatic_page_url', fn ($field): bool => $field instanceof TextInput
                && ! $field->isCopyable()
                && str_contains((string) ($field->getExtraInputAttributes()['style'] ?? ''), 'text-decoration: line-through'))
            ->assertSee(__('section-engine-audience::offers.draft_link_help'))
            ->assertFormComponentActionExists('status-actions', 'publish')
            ->assertFormComponentActionExists('status-actions', 'new_episode');

        $heading = $component->instance()->getHeading()->toHtml();
        $this->assertStringContainsString('data-sea-audience-offer-status', $heading);
        $this->assertStringContainsString(__('section-engine-audience::offers.status.draft'), $heading);
    }

    public function test_publish_and_return_to_draft_actions_control_share_link_copying(): void
    {
        $offer = Offer::factory()->draft()->create();

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->callFormComponentAction('status-actions', 'publish')
            ->assertHasNoFormComponentActionErrors();
        $this->assertSame(OfferStatus::Published, $offer->fresh()->status);

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->assertFormFieldExists('automatic_page_url', fn ($field): bool => $field instanceof TextInput && $field->isCopyable())
            ->assertSee(__('section-engine-audience::offers.published_help'))
            ->callFormComponentAction('status-actions', 'unpublish')
            ->assertHasNoFormComponentActionErrors();
        $this->assertSame(OfferStatus::Draft, $offer->fresh()->status);
    }

    public function test_previews_render_real_theme_and_mail_templates_from_current_copy_without_sending_mail(): void
    {
        Mail::fake();
        app()->setLocale('de');
        $offer = Offer::factory()->draft()->create(['title' => 'Vorschau PDF']);
        $copy = ['de' => [
            'intro' => 'Noch nicht gespeicherte Einleitung',
            'cta' => 'PDF jetzt anfordern',
            'consent_text' => 'Ich möchte das PDF und den Newsletter erhalten.',
            'consent_label' => 'Ich akzeptiere die Bedingungen und fordere das PDF an.',
            'confirmation_subject' => 'Vorschau jetzt bestätigen',
            'confirmation_intro' => 'Noch nicht gespeicherte Bestätigung',
            'delivery_subject' => 'Vorschau ist bereit',
            'delivery_intro' => 'Noch nicht gespeicherte Auslieferung',
            'download_text' => 'Noch nicht gespeicherter Dank',
            'download_button' => 'Datei herunterladen',
            'download_home' => 'Zur Startseite',
        ]];

        $previews = app(OfferPreviewRenderer::class)->render($offer, 'de', $copy);

        $this->assertStringContainsString('data-test-theme-layout', $previews['offer_page']);
        $this->assertStringContainsString('<form', $previews['offer_page']);
        $this->assertStringContainsString('name="email"', $previews['offer_page']);
        $this->assertStringContainsString('type="checkbox"', $previews['offer_page']);
        $this->assertStringContainsString('Noch nicht gespeicherte Einleitung', $previews['offer_page']);
        $this->assertStringContainsString('Ich möchte das PDF und den Newsletter erhalten.', $previews['offer_page']);
        $this->assertStringContainsString('Ich akzeptiere die Bedingungen und fordere das PDF an.', $previews['offer_page']);
        $this->assertStringContainsString('PDF jetzt anfordern', $previews['offer_page']);
        $this->assertStringContainsString('Vorschau jetzt bestätigen', $previews['confirmation_mail']);
        $this->assertStringContainsString('Noch nicht gespeicherte Bestätigung', $previews['confirmation_mail']);
        $this->assertStringContainsString('https://example.test/audience/test-confirmation', $previews['confirmation_mail']);
        $this->assertStringContainsString('Vorschau ist bereit', $previews['delivery_mail']);
        $this->assertStringContainsString('Noch nicht gespeicherte Auslieferung', $previews['delivery_mail']);
        $this->assertStringContainsString('https://example.test/audience/test-access', $previews['delivery_mail']);
        $this->assertStringContainsString('data-test-theme-layout', $previews['thank_you']);
        $this->assertStringContainsString('Noch nicht gespeicherter Dank', $previews['thank_you']);
        $this->assertStringContainsString('Datei herunterladen', $previews['thank_you']);
        $this->assertStringContainsString('Zur Startseite', $previews['thank_you']);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_preview_frame_has_a_consumer_independent_full_width_viewport(): void
    {
        $html = view('section-engine-audience::filament.offers.preview-frame', [
            'title' => 'Angebotsseite',
            'html' => '<form><input type="email"></form>',
        ])->render();

        $this->assertStringContainsString('data-sea-audience-preview-frame', $html);
        $this->assertStringContainsString('width: 100%', $html);
        $this->assertStringContainsString('min-height: 36rem', $html);
    }
}
