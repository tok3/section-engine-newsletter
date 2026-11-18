<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\ListNewsletterLists;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\ReconcileUnsubscribes;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ParseUnsubscribeInput;
use Tok3\SectionEngineAudience\Services\PreviewUnsubscribeSync;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class UnsubscribeSyncPreviewTest extends AdminTestCase
{
    public function test_mode_a_previews_confirmed_changes_unknowns_and_existing_states_without_mutation(): void
    {
        $list = NewsletterList::factory()->create();
        $confirmed = $this->subscription($list, 'confirmed@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $pending = $this->subscription($list, 'pending@example.org', SubscriptionStatus::Pending);
        $unsubscribed = $this->subscription($list, 'former@example.org', SubscriptionStatus::Unsubscribed, '2026-09-01 10:00:00');
        $input = app(ParseUnsubscribeInput::class)->handle(
            "confirmed@example.org\npending@example.org\nformer@example.org\nunknown@example.org",
            null,
            null,
            UnsubscribeSyncMode::UnsubscribeSupplied,
            null,
            'Mailer A',
        );

        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);
        $repeated = app(PreviewUnsubscribeSync::class)->handle($list, $input);

        $this->assertSame(4, $preview->validAddresses);
        $this->assertSame(1, $preview->unknownAddresses);
        $this->assertSame(3, $preview->knownAddresses);
        $this->assertSame(1, $preview->willUnsubscribe);
        $this->assertSame(1, $preview->alreadyUnsubscribed);
        $this->assertSame(1, $preview->notConfirmed);
        $this->assertSame(0, $preview->protectedAfterCutoff);
        $this->assertSame($preview->token, $repeated->token);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\.[a-f0-9]{64}\z/', $preview->token);
        $this->assertSame(SubscriptionStatus::Confirmed, $confirmed->fresh()->status);
        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame(SubscriptionStatus::Unsubscribed, $unsubscribed->fresh()->status);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    public function test_mode_b_only_targets_omitted_confirmed_members_at_or_before_cutoff(): void
    {
        $list = NewsletterList::factory()->create();
        $kept = $this->subscription($list, 'keep@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $old = $this->subscription($list, 'old@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:30:00');
        $atCutoff = $this->subscription($list, 'cutoff@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $new = $this->subscription($list, 'new@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:01');
        $this->subscription($list, 'pending@example.org', SubscriptionStatus::Pending);
        $csv = "email,note\nkeep@example.org,valid\nKEEP@example.org,duplicate\ninvalid,broken\nunknown@example.org,unknown\n";
        $input = app(ParseUnsubscribeInput::class)->handle(
            null,
            $csv,
            'email',
            UnsubscribeSyncMode::KeepSupplied,
            CarbonImmutable::parse('2026-10-01 10:00:00'),
            'Mailer B',
        );

        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);

        $this->assertSame(1, $input->duplicateRows);
        $this->assertSame(1, $input->invalidRows);
        $this->assertSame(1, $preview->unknownAddresses);
        $this->assertSame(2, $preview->willUnsubscribe);
        $this->assertSame(1, $preview->protectedAfterCutoff);
        $this->assertSame(SubscriptionStatus::Confirmed, $kept->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $old->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $atCutoff->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $new->fresh()->status);
    }

    public function test_admin_page_requires_preview_and_explicit_confirmation_before_execution(): void
    {
        $list = NewsletterList::factory()->create();
        $target = $this->subscription($list, 'target@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');

        Livewire::test(ListNewsletterLists::class)
            ->assertTableActionExists('reconcile', fn (Action $action): bool => str_contains((string) $action->getUrl(), '/reconcile'), $list);

        $page = Livewire::test(ReconcileUnsubscribes::class, ['record' => $list->id])
            ->assertSuccessful()
            ->assertSee(__('section-engine-audience::sync.impact_warning'))
            ->fillForm([
                'mode' => UnsubscribeSyncMode::UnsubscribeSupplied->value,
                'pasted_addresses' => 'target@example.org',
                'source_note' => 'Admin preview',
            ])
            ->call('previewSync')
            ->assertSet('preview.willUnsubscribe', 1);

        $this->assertSame(SubscriptionStatus::Confirmed, $target->fresh()->status);

        $page->call('executeSync')->assertHasFormErrors(['confirmed']);
        $this->assertSame(SubscriptionStatus::Confirmed, $target->fresh()->status);

        $page->fillForm(['confirmed' => true])
            ->call('executeSync')
            ->assertHasNoFormErrors()
            ->assertSet('result.unsubscribed', 1);

        $this->assertSame(SubscriptionStatus::Unsubscribed, $target->fresh()->status);
    }

    public function test_admin_page_accepts_csv_upload_and_offers_its_header_columns(): void
    {
        $list = NewsletterList::factory()->create();
        Storage::fake('audience-temporary-uploads');
        config(['livewire.temporary_file_upload.disk' => 'audience-temporary-uploads']);
        $file = UploadedFile::fake()->createWithContent('mailer.csv', "Name;Email\nOne;one@example.org\n");

        Livewire::test(ReconcileUnsubscribes::class, ['record' => $list->id])
            ->fillForm(['csv_file' => $file])
            ->assertFormFieldExists('email_column', fn ($field): bool => $field->getOptions() === ['Name' => 'Name', 'Email' => 'Email']);
    }

    public function test_editing_input_clears_stale_preview_and_allows_repreview_without_old_confirmation(): void
    {
        $list = NewsletterList::factory()->create();
        $this->subscription($list, 'first@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $this->subscription($list, 'second@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');

        Livewire::test(ReconcileUnsubscribes::class, ['record' => $list->id])
            ->fillForm([
                'mode' => UnsubscribeSyncMode::UnsubscribeSupplied->value,
                'pasted_addresses' => 'first@example.org',
                'source_note' => 'First preview',
            ])
            ->call('previewSync')
            ->assertSet('preview.willUnsubscribe', 1)
            ->fillForm(['confirmed' => true])
            ->fillForm(['pasted_addresses' => 'second@example.org'])
            ->assertSet('previewToken', null)
            ->assertSet('preview', null)
            ->call('previewSync')
            ->assertHasNoFormErrors()
            ->assertSet('preview.willUnsubscribe', 1);
    }

    private function subscription(NewsletterList $list, string $email, SubscriptionStatus $status, ?string $confirmedAt = null): Subscription
    {
        $contact = Contact::factory()->create(['email' => $email]);

        return Subscription::factory()->create([
            'contact_id' => $contact->id,
            'list_id' => $list->id,
            'status' => $status,
            'confirmed_at' => $confirmedAt,
            'unsubscribed_at' => $status === SubscriptionStatus::Unsubscribed ? now() : null,
        ]);
    }
}
