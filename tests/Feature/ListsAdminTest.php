<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\CreateNewsletterList;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\EditNewsletterList;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\ListNewsletterLists;
use Tok3\SectionEngineAudience\Filament\Resources\NewsletterListResource;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\CreateOffer;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class ListsAdminTest extends AdminTestCase
{
    public function test_list_form_uses_two_independent_responsive_stacks(): void
    {
        Livewire::test(CreateNewsletterList::class)
            ->assertSchemaComponentExists('list-form-layout', null, fn ($component): bool => $component instanceof Grid
                && $component->getColumns('default') === 1
                && $component->getColumns('lg') === 2
                && $component->getColumnSpan('default') === 'full')
            ->assertSchemaComponentExists('list-primary-stack', null, fn ($component): bool => $component instanceof Group)
            ->assertSchemaComponentExists('list-copy-stack', null, fn ($component): bool => $component instanceof Group)
            ->assertFormFieldExists('active');
    }

    public function test_plugin_registers_resource_and_access_requires_core_access(): void
    {
        $this->assertContains(NewsletterListResource::class, Filament::getCurrentPanel()->getResources());
        $this->assertTrue(NewsletterListResource::canViewAny());
        auth()->logout();
        $this->assertFalse(NewsletterListResource::canViewAny());
        $this->get('/admin/audience-lists')->assertRedirect('/admin/login');
    }

    public function test_table_counts_each_subscription_status(): void
    {
        $list = NewsletterList::factory()->create();
        foreach (['pending', 'confirmed', 'unsubscribed'] as $status) {
            Subscription::factory()->create(['list_id' => $list->id, 'status' => $status]);
        }
        $component = Livewire::test(ListNewsletterLists::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$list])
            ->assertTableColumnStateSet('subscription_counts', '1 · 1 · 1', $list)
            ->assertTableActionExists('copy_snippet', fn (Action $action): bool => $action->getView() === Action::ICON_BUTTON_VIEW
                && $action->getTooltip() === __('section-engine-audience::admin.copy_snippet'), $list)
            ->assertTableActionDoesNotExist(['edit', 'delete', 'export', 'export_complete', 'reconcile', 'new_offer'])
            ->assertTableBulkActionExists('delete');

        $this->assertSame(
            NewsletterListResource::getUrl('edit', ['record' => $list]),
            $component->instance()->getTable()->getRecordUrl($list),
        );
        $this->assertCount(1, $component->instance()->getTable()->getRecordActions());
        $this->assertLessThanOrEqual(4, count($component->instance()->getTable()->getColumns()));
    }

    public function test_create_validates_key_and_default_locale_consent_and_unique_key(): void
    {
        NewsletterList::factory()->create(['key' => 'taken']);
        Livewire::test(CreateNewsletterList::class)->fillForm(['key' => 'bad key', 'name' => 'News', 'consent_text' => ['de' => 'Einwilligung']])->call('create')->assertHasFormErrors(['key']);
        Livewire::test(CreateNewsletterList::class)->fillForm(['key' => 'taken', 'name' => 'News', 'consent_text' => ['de' => 'Einwilligung']])->call('create')->assertHasFormErrors(['key']);
        Livewire::test(CreateNewsletterList::class)->fillForm(['key' => 'valid_key', 'name' => 'News', 'consent_text' => ['de' => 'Einwilligung']])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('section_engine_audience_lists', ['key' => 'valid_key']);
    }

    public function test_name_generates_an_editable_key_and_updates_the_embed_code_live(): void
    {
        Livewire::test(CreateNewsletterList::class)
            ->fillForm(['name' => 'KI im Unternehmen'])
            ->assertFormSet(['key' => 'ki-im-unternehmen'])
            ->assertSee('{{ newsletter:ki-im-unternehmen }}')
            ->fillForm(['key' => 'ki-news'])
            ->fillForm(['name' => 'KI Newsletter'])
            ->assertFormSet(['key' => 'ki-news'])
            ->assertSee('{{ newsletter:ki-news }}');
    }

    public function test_key_change_warns_when_the_list_has_subscriptions_or_saved_usages(): void
    {
        $withSubscription = NewsletterList::factory()->create(['key' => 'subscribed-list']);
        Subscription::factory()->create(['list_id' => $withSubscription->id]);

        Livewire::test(EditNewsletterList::class, ['record' => $withSubscription->id])
            ->fillForm(['key' => 'renamed-list'])
            ->assertSchemaComponentVisible('list-key-change-warning')
            ->assertSee(__('section-engine-audience::admin.key_change_warning'));

        $embedded = NewsletterList::factory()->create(['key' => 'embedded-list']);
        DB::table('section_engine_pages')->insert([
            'id' => 2,
            'external_id' => 'embedded-list-page',
            'title' => 'Embedded list page',
            'slug' => 'embedded-list',
            'lang' => 'de',
            'blocks' => json_encode([['type' => 'html', 'data' => ['editorContent' => '{{ newsletter:embedded-list }}']]]),
        ]);

        Livewire::test(EditNewsletterList::class, ['record' => $embedded->id])
            ->fillForm(['key' => 'new-embedded-list'])
            ->assertSchemaComponentVisible('list-key-change-warning');

        $unused = NewsletterList::factory()->create(['key' => 'unused-list']);
        Livewire::test(EditNewsletterList::class, ['record' => $unused->id])
            ->fillForm(['key' => 'renamed-unused-list'])
            ->assertSchemaComponentHidden('list-key-change-warning');
    }

    public function test_single_site_locale_uses_plain_fields_without_language_suffixes(): void
    {
        config([
            'section-engine.locales.default' => 'de',
            'section-engine.locales.available' => ['de' => 'Deutsch'],
        ]);

        Livewire::test(CreateNewsletterList::class)
            ->assertSchemaComponentDoesNotExist('locale-tabs')
            ->assertFormFieldExists('consent_text.de', fn (Textarea $field): bool => $field->getLabel() === __('section-engine-audience::admin.consent') && $field->isRequired())
            ->assertFormFieldExists('success_text.de', fn (Textarea $field): bool => $field->getLabel() === __('section-engine-audience::admin.success') && filled($field->getHelperTextId()))
            ->assertFormFieldDoesNotExist('consent_text.en');
    }

    public function test_multiple_site_locales_use_named_tabs_and_only_core_default_consent_is_required(): void
    {
        config([
            'section-engine.locales.default' => 'en',
            'section-engine.locales.available' => ['de' => 'Deutsch', 'en' => 'English', 'es' => 'Español'],
        ]);

        Livewire::test(CreateNewsletterList::class)
            ->assertSchemaComponentExists('locale-tabs', checkComponentUsing: fn ($component): bool => $component instanceof Tabs)
            ->assertSchemaComponentExists('locale-de', checkComponentUsing: fn ($component): bool => $component instanceof Tab && $component->getLabel() === 'Deutsch')
            ->assertSchemaComponentExists('locale-en', checkComponentUsing: fn ($component): bool => $component instanceof Tab && $component->getLabel() === 'English')
            ->assertSchemaComponentExists('locale-es', checkComponentUsing: fn ($component): bool => $component instanceof Tab && $component->getLabel() === 'Español')
            ->assertFormFieldExists('consent_text.de', fn (Textarea $field): bool => ! $field->isRequired())
            ->assertFormFieldExists('consent_text.en', fn (Textarea $field): bool => $field->isRequired())
            ->assertFormFieldExists('consent_text.es', fn (Textarea $field): bool => ! $field->isRequired())
            ->assertFormFieldExists('success_text.es')
            ->assertFormFieldExists('confirmation_subject.es')
            ->assertFormFieldExists('confirmation_intro.es');
    }

    public function test_create_prefills_all_list_texts_for_german_english_and_spanish(): void
    {
        config([
            'section-engine.locales.default' => 'de',
            'section-engine.locales.available' => ['de' => 'Deutsch', 'en' => 'English', 'es' => 'Español'],
        ]);

        Livewire::test(CreateNewsletterList::class)->assertFormSet([
            'consent_text' => [
                'de' => 'Ich möchte Newsletter-Updates erhalten.',
                'en' => 'I would like to receive newsletter updates.',
                'es' => 'Quiero recibir novedades por correo electrónico.',
            ],
            'success_text' => [
                'de' => 'Wir haben dir eine E-Mail an :email geschickt. Erst wenn du die Anmeldung dort bestätigst, bist du eingetragen.',
                'en' => "We've sent an email to :email. You are only subscribed once you confirm there.",
                'es' => 'Te hemos enviado un correo electrónico a :email. Solo quedarás suscrito cuando confirmes la suscripción allí.',
            ],
            'confirmation_subject' => [
                'de' => 'Bitte bestätige deine Newsletter-Anmeldung',
                'en' => 'Please confirm your newsletter subscription',
                'es' => 'Confirma tu suscripción al boletín',
            ],
            'confirmation_intro' => [
                'de' => 'Bitte bestätige, dass du diesen Newsletter erhalten möchtest.',
                'en' => 'Please confirm that you would like to receive this newsletter.',
                'es' => 'Confirma que deseas recibir este boletín.',
            ],
        ]);
    }

    public function test_unknown_site_language_prefills_english_list_texts(): void
    {
        config([
            'section-engine.locales.default' => 'fr',
            'section-engine.locales.available' => ['fr' => 'Français'],
        ]);

        Livewire::test(CreateNewsletterList::class)->assertFormSet([
            'consent_text.fr' => 'I would like to receive newsletter updates.',
            'success_text.fr' => "We've sent an email to :email. You are only subscribed once you confirm there.",
            'confirmation_subject.fr' => 'Please confirm your newsletter subscription',
            'confirmation_intro.fr' => 'Please confirm that you would like to receive this newsletter.',
        ]);
    }

    public function test_embedded_on_section_is_only_visible_while_editing_and_has_an_empty_state(): void
    {
        $list = NewsletterList::factory()->create();

        Livewire::test(CreateNewsletterList::class)
            ->assertSchemaComponentHidden('usage-section');

        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->assertSchemaComponentVisible('usage-section')
            ->assertSee(__('section-engine-audience::admin.no_embeds'));
    }

    public function test_list_detail_exposes_the_four_context_actions_and_new_offer_preselects_the_list(): void
    {
        $list = NewsletterList::factory()->create();

        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->assertActionExists('export')
            ->assertActionExists('export_complete')
            ->assertActionExists('reconcile')
            ->assertActionExists('new_offer', fn (Action $action): bool => $action->getUrl() === OfferResource::getUrl('create', ['list' => $list->id]));

        request()->query->set('list', (string) $list->id);
        Livewire::test(CreateOffer::class)
            ->assertFormSet(['audience_list' => (string) $list->id]);
    }

    public function test_edit_and_soft_delete_list(): void
    {
        $list = NewsletterList::factory()->create();
        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->fillForm(['name' => 'Updated'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Updated', $list->fresh()->name);
        Livewire::test(EditNewsletterList::class, ['record' => $list->id])->callAction('delete');
        $this->assertSoftDeleted($list);

        $bulkList = NewsletterList::factory()->create();
        Livewire::test(ListNewsletterLists::class)->callTableBulkAction('delete', [$bulkList]);
        $this->assertSoftDeleted($bulkList);
    }

    public function test_embedded_usage_is_obtained_from_documented_finder(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'news']);
        DB::table('section_engine_pages')->insert(['id' => 1, 'external_id' => 'test-page', 'title' => 'A page', 'slug' => 'test', 'lang' => 'en', 'blocks' => json_encode([['type' => 'html', 'data' => ['editorContent' => '{{ newsletter:news }}']]])]);
        $html = NewsletterListResource::usageHtml($list)->toHtml();
        $this->assertStringContainsString('A page', $html);
        $this->assertStringContainsString('/admin/pages/1/edit', $html);
    }
}
