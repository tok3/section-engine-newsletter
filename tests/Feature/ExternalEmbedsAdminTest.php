<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages\CreateExternalEmbed;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages\EditExternalEmbed;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbeds\Pages\ListExternalEmbeds;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\EditNewsletterList;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Support\ExternalEmbedSnippet;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class ExternalEmbedsAdminTest extends AdminTestCase
{
    public function test_plugin_registers_external_embeds_as_a_generic_audience_resource(): void
    {
        $this->assertContains(ExternalEmbedResource::class, Filament::getCurrentPanel()->getResources());
        $this->assertTrue(ExternalEmbedResource::canViewAny());
    }

    public function test_create_form_preselects_list_generates_key_and_validates_exact_https_origins(): void
    {
        $list = NewsletterList::factory()->create(['active' => true]);
        Livewire::withQueryParams(['list' => (string) $list->id])->test(CreateExternalEmbed::class)
            ->assertFormSet(['list_id' => (string) $list->id])
            ->fillForm(['name' => 'Partner Footer'])
            ->assertFormSet(['key' => 'partner-footer'])
            ->fillForm([
                'allowed_origins' => ['http://partner.example'],
                'return_url' => 'https://other.example/thanks',
                'locale' => 'de',
                'active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['allowed_origins.0', 'return_url']);

        Livewire::test(CreateExternalEmbed::class)
            ->fillForm([
                'name' => 'Partner Footer',
                'key' => 'partner-footer',
                'list_id' => (string) $list->id,
                'allowed_origins' => ['https://PARTNER.example/'],
                'return_url' => 'https://partner.example/newsletter-danke',
                'locale' => 'de',
                'active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $embed = ExternalEmbed::query()->firstOrFail();
        $this->assertSame(['https://partner.example'], $embed->allowed_origins);
        $this->assertSame('https://partner.example/newsletter-danke', $embed->return_url);
    }

    public function test_snippet_contains_shadow_component_script_and_no_javascript_fallback(): void
    {
        $embed = ExternalEmbed::factory()->create(['key' => 'partner-footer', 'locale' => 'de']);

        $snippet = app(ExternalEmbedSnippet::class)->for($embed);

        $this->assertSame(<<<'HTML'
<audience-newsletter embed="partner-footer">
    <a href="http://localhost/audience/embed/partner-footer">Anmelden</a>
</audience-newsletter>
<script defer src="http://localhost/audience/embed.js"></script>
HTML, $snippet);
    }

    public function test_table_is_compact_clickable_and_offers_only_the_copy_icon(): void
    {
        $embed = ExternalEmbed::factory()->create();
        $component = Livewire::test(ListExternalEmbeds::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$embed])
            ->assertTableActionExists('copy_snippet', fn (Action $action): bool => $action->getView() === Action::ICON_BUTTON_VIEW
                && $action->getTooltip() === __('section-engine-audience::admin.external_embeds.copy'))
            ->assertTableBulkActionExists('delete');

        $this->assertSame(
            ExternalEmbedResource::getUrl('edit', ['record' => $embed]),
            $component->instance()->getTable()->getRecordUrl($embed),
        );
        $this->assertCount(1, $component->instance()->getTable()->getRecordActions());
        $this->assertLessThanOrEqual(4, count($component->instance()->getTable()->getColumns()));
    }

    public function test_edit_page_shows_copyable_instructions_and_can_disable_or_delete_embed(): void
    {
        $embed = ExternalEmbed::factory()->create();

        Livewire::test(EditExternalEmbed::class, ['record' => $embed->key])
            ->assertFormSet(['integration_snippet' => app(ExternalEmbedSnippet::class)->for($embed)])
            ->fillForm(['active' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse($embed->fresh()->active);

        Livewire::test(EditExternalEmbed::class, ['record' => $embed->key])->callAction('delete');
        $this->assertSoftDeleted($embed);
    }

    public function test_list_detail_has_branding_controls_and_external_embed_shortcut(): void
    {
        $list = NewsletterList::factory()->create();
        config(['audience.branding.disk' => 'public', 'audience.branding.directory' => 'audience/list-branding']);

        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->assertFormFieldExists('brand_name')
            ->assertFormFieldExists('brand_logo_path', fn (FileUpload $field): bool => $field->getDiskName() === 'public'
                && $field->getDirectory() === 'audience/list-branding'
                && $field->getVisibility() === 'public')
            ->assertFormFieldExists('brand_accent_color')
            ->assertActionExists('external_embed', fn (Action $action): bool => $action->getUrl() === ExternalEmbedResource::getUrl('create', ['list' => $list->id]));
    }
}
