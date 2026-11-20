<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tok3\SectionEngineAudience\Filament\Resources\ContactResource;
use Tok3\SectionEngineAudience\Filament\Resources\Contacts\Pages\ListContacts;
use Tok3\SectionEngineAudience\Filament\Resources\Contacts\Pages\ViewContact;
use Tok3\SectionEngineAudience\Filament\Widgets\SignupWidget;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Models\SubscriptionEvent;
use Tok3\SectionEngineAudience\Services\ManageContacts;
use Tok3\SectionEngineAudience\Support\SourcePage;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;
use Tok3\SectionEngineAudience\Tests\Fixtures\AlternatePage;

class ContactsAdminTest extends AdminTestCase
{
    public function test_contacts_backend_has_no_manual_confirmation_request(): void
    {
        Livewire::test(ListContacts::class)
            ->assertActionDoesNotExist('add');
    }

    public function test_filters_apply_to_the_same_subscription_and_csv_respects_them(): void
    {
        $target = Subscription::factory()->create(['status' => 'confirmed', 'tag' => 'topic', 'source_page_id' => 44, 'requested_at' => '2026-11-01']);
        $other = Subscription::factory()->create(['status' => 'pending']);
        Subscription::factory()->create(['contact_id' => $target->contact_id, 'status' => 'pending']);
        $filter = ['list_id' => $target->list_id, 'status' => 'confirmed', 'tag' => 'topic', 'source_page_id' => '44', 'from' => '2026-10-31', 'until' => '2026-11-02'];
        $table = Livewire::test(ListContacts::class)->filterTable('subscription', $filter)->assertCanSeeTableRecords([$target->contact])->assertCanNotSeeTableRecords([$other->contact]);
        $table->callAction('csv')->assertFileDownloaded('audience-contacts.csv');
        foreach (['list_id' => 99999, 'status' => 'pending', 'tag' => 'other', 'source_page_id' => 55, 'from' => '2026-11-02', 'until' => '2026-10-30'] as $field => $value) {
            Livewire::test(ListContacts::class)->filterTable('subscription', array_replace($filter, [$field => $value]))->assertCanNotSeeTableRecords([$target->contact]);
        }
        $response = app(ManageContacts::class)->csv($table->instance()->getFilteredTableQuery(), $filter);
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString($target->contact->email, $csv);
        $this->assertStringNotContainsString($other->contact->email, $csv);
        $this->assertSame(2, count(array_filter(explode("\n", trim($csv)))));
    }

    public function test_manual_unsubscribe_logs_full_admin_proof_and_delete_erases_everything(): void
    {
        $event = SubscriptionEvent::factory()->create();
        $subscription = $event->subscription;
        $component = Livewire::test(ListContacts::class)
            ->assertTableColumnExists('subscriptions.list.name', fn (TextColumn $column): bool => $column->isListWithLineBreaks()
                && $column->getListLimit() === 2
                && $column->isLimitedListExpandable())
            ->assertTableColumnExists('subscriptions.status', fn (TextColumn $column): bool => $column->isListWithLineBreaks()
                && $column->getListLimit() === 2
                && $column->isLimitedListExpandable())
            ->assertTableActionExists('unsubscribe')
            ->assertTableActionExists('proof')
            ->assertTableActionDoesNotExist(['view', 'delete'])
            ->assertTableBulkActionExists('erase');

        $this->assertSame(
            ContactResource::getUrl('view', ['record' => $subscription->contact]),
            $component->instance()->getTable()->getRecordUrl($subscription->contact),
        );
        $this->assertCount(1, $component->instance()->getTable()->getRecordActions());
        $this->assertInstanceOf(ActionGroup::class, $component->instance()->getTable()->getRecordActions()[0]);
        $this->assertLessThanOrEqual(4, count($component->instance()->getTable()->getColumns()));

        $component->callTableAction('unsubscribe', $subscription->contact, ['subscription_id' => $subscription->id]);
        $this->assertSame('unsubscribed', $subscription->fresh()->status->value);
        $this->assertDatabaseHas('section_engine_audience_events', ['type' => 'admin_action']);
        Livewire::test(ViewContact::class, ['record' => $subscription->contact_id])->callAction('erase');
        foreach (['contacts', 'subscriptions', 'events'] as $table) {
            $this->assertDatabaseCount('section_engine_audience_'.$table, 0);
        }

        $bulkSubscription = Subscription::factory()->create();
        Livewire::test(ListContacts::class)->callTableBulkAction('erase', [$bulkSubscription->contact]);
        $this->assertDatabaseMissing('section_engine_audience_contacts', ['id' => $bulkSubscription->contact_id]);
    }

    public function test_consent_proof_is_complete_and_access_protected(): void
    {
        app()->setLocale('de');
        DB::table('section_engine_pages')->insert([
            'id' => 42,
            'external_id' => 'proof-source',
            'title' => 'Kampagnenseite',
            'slug' => 'kampagne',
        ]);
        $subscription = Subscription::factory()->create([
            'status' => 'confirmed',
            'tag' => 'video',
            'source_page_id' => 42,
            'source_url' => 'https://example.org/landing?edition=one',
            'source_locale' => 'de',
            'consent_text_snapshot' => '<b>Historische Einwilligung</b>',
            'requested_at' => '2026-11-19 09:00:00',
            'confirmed_at' => '2026-11-19 11:00:00',
        ]);
        $subscription->contact->forceFill(['verified_at' => '2026-11-19 11:00:00'])->save();
        $subscription->events()->create([
            'type' => 'requested',
            'ip' => '2001:db8::request',
            'user_agent' => '<proof-browser>',
            'created_at' => '2026-11-19 09:00:00',
            'meta' => ['consent_text_snapshot' => '<b>Historische Einwilligung</b>'],
        ]);
        $subscription->events()->create([
            'type' => 'confirmed',
            'ip' => '2001:db8::confirm',
            'created_at' => '2026-11-19 11:00:00',
        ]);
        $subscription->events()->create([
            'type' => 'unsubscribed_via_sync',
            'ip' => '2001:db8::sync',
            'created_at' => '2026-11-19 13:00:00',
            'meta' => ['actor_id' => '1', 'source_note' => 'Abgleich Mailer', 'mode' => 'unsubscribe_supplied'],
        ]);
        $claim = Claim::factory()->create([
            'contact_id' => $subscription->contact_id,
            'status' => 'fulfilled',
            'offer_title_snapshot' => 'KI-Inventur-Check',
            'source_tag' => 'youtube',
            'source_url' => 'https://example.org/ki-check',
            'requested_at' => '2026-11-19 10:00:00',
        ]);
        $claim->events()->create([
            'type' => 'requested',
            'ip' => '2001:db8::claim',
            'user_agent' => '<claim-proof-browser>',
            'created_at' => '2026-11-19 10:00:00',
        ]);
        $claim->events()->create([
            'type' => 'delivery_succeeded',
            'created_at' => '2026-11-19 12:00:00',
        ]);
        $url = route('section-engine-audience.proof', $subscription->contact);

        $this->get($url)
            ->assertOk()
            ->assertSee($subscription->contact->email)
            ->assertSee($subscription->contact->public_reference)
            ->assertSee($subscription->list->name)
            ->assertSee('Kampagnenseite')
            ->assertSee('https://example.org/landing?edition=one')
            ->assertSee('video')
            ->assertSee('&lt;b&gt;Historische Einwilligung&lt;/b&gt;', false)
            ->assertSee('KI-Inventur-Check')
            ->assertSee('youtube')
            ->assertSee('&lt;proof-browser&gt;', false)
            ->assertSee('&lt;claim-proof-browser&gt;', false)
            ->assertSee('Abgleich Mailer')
            ->assertSeeInOrder([
                'Anmeldung angefordert',
                'Angebot angefordert',
                'Anmeldung bestätigt',
                'Auslieferung versandt',
                'Abgemeldet über Abgleich',
            ])
            ->assertDontSee('&quot;contact_id&quot;', false)
            ->assertDontSee('confirmation_token_hash')
            ->assertDontSee('<pre', false);

        Livewire::test(ViewContact::class, ['record' => $subscription->contact_id])
            ->assertSee('Historische Einwilligung')
            ->assertSee('KI-Inventur-Check')
            ->assertSee('Abgemeldet über Abgleich')
            ->assertActionExists('export_proof', fn (Action $action): bool => $action->getLabel() === 'Nachweis exportieren'
                && $action->getUrl() === $url);

        auth()->logout();
        $this->get($url)->assertForbidden();
        $this->expectException(HttpException::class);
        app(ManageContacts::class)->erase($subscription->contact);
    }

    public function test_source_page_reference_survives_archive_and_force_deletion(): void
    {
        DB::table('section_engine_pages')->insert(['id' => 42, 'external_id' => 'historical', 'title' => 'Source page', 'slug' => 'source', 'deleted_at' => now()]);
        $subscription = Subscription::factory()->create(['source_page_id' => 42, 'source_url' => 'https://example.org/original']);
        $source = app(SourcePage::class);
        $this->assertStringContainsString('Source page', $source->html($subscription)->toHtml());
        DB::table('section_engine_pages')->where('id', 42)->delete();
        $this->assertSame(42, $subscription->fresh()->source_page_id);
        app()->setLocale('de');
        $this->assertStringContainsString('Seite gelöscht', $source->html($subscription)->toHtml());
        $this->assertStringContainsString('https://example.org/original', $source->html($subscription)->toHtml());
    }

    public function test_source_uses_the_explicitly_configured_model_including_trashed(): void
    {
        Schema::create('alternate_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->softDeletes();
        });
        DB::table('alternate_pages')->insert(['id' => 42, 'title' => 'Configured archived page', 'deleted_at' => now()]);
        config(['section-engine.models.page' => AlternatePage::class]);
        $subscription = Subscription::factory()->create(['source_page_id' => 42]);
        $this->assertStringContainsString('Configured archived page', app(SourcePage::class)->html($subscription)->toHtml());
    }

    public function test_dashboard_only_counts_last_thirty_days_per_list_and_tag(): void
    {
        $subscription = Subscription::factory()->create(['tag' => 'topic']);
        Subscription::factory()->create(['list_id' => $subscription->list_id, 'tag' => 'topic', 'requested_at' => now()->subDays(31)]);
        $counts = app(SignupWidget::class)->counts();
        $this->assertSame(1, $counts['lists'][$subscription->list->name]);
        $this->assertSame(1, $counts['tags']['topic']);
    }
}
