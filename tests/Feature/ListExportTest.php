<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Filament\Resources\Lists\Pages\EditNewsletterList;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ListExport;
use Tok3\SectionEngineAudience\Services\ParseUnsubscribeInput;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class ListExportTest extends AdminTestCase
{
    public function test_default_list_export_contains_only_confirmed_members_and_uses_a_distinct_filename(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'weekly']);
        $this->subscription($list, SubscriptionStatus::Confirmed, ['email' => 'confirmed@example.org']);
        $this->subscription($list, SubscriptionStatus::Pending, ['email' => 'pending@example.org']);
        $this->subscription($list, SubscriptionStatus::Unsubscribed, ['email' => 'former@example.org']);

        $response = app(ListExport::class)->stream($list);
        $rows = $this->rows($this->content($response));

        $this->assertStringContainsString('audience-list-weekly-confirmed.csv', (string) $response->headers->get('Content-Disposition'));
        $this->assertCount(2, $rows);
        $this->assertSame('confirmed@example.org', $rows[1][0]);
        $this->assertSame('confirmed', $rows[1][2]);
    }

    public function test_explicit_complete_export_streams_all_statuses_dates_source_locale_proofs_and_safe_cells(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'weekly']);
        $confirmed = $this->subscription($list, SubscriptionStatus::Confirmed, [
            'email' => 'confirmed@example.org',
            'tag' => '=HYPERLINK("https://attacker.example")',
            'source_url' => 'https://site.example/?q="eins,zwei"',
            'source_locale' => 'de',
            'requested_at' => '2026-10-01 08:15:00',
            'confirmed_at' => '2026-10-01 08:20:00',
        ]);
        $confirmed->events()->create(['type' => 'requested', 'created_at' => '2026-10-01 08:15:00']);
        $confirmed->events()->create(['type' => 'confirmed', 'created_at' => '2026-10-01 08:20:00']);
        $this->subscription($list, SubscriptionStatus::Pending, ['email' => 'pending@example.org', 'tag' => 'Grüße']);
        $this->subscription($list, SubscriptionStatus::Unsubscribed, [
            'email' => 'former@example.org',
            'unsubscribed_at' => '2026-10-03 09:00:00',
        ]);
        $this->subscription(NewsletterList::factory()->create(), SubscriptionStatus::Confirmed, ['email' => 'other@example.org']);

        $response = $this->get(route('section-engine-audience.list-export', ['list' => $list, 'scope' => 'complete']))
            ->assertOk()
            ->assertDownload('audience-list-weekly-complete.csv');
        $csv = $response->streamedContent();
        $rows = $this->rows($csv);

        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertSame([
            'email', '_audience_email_formula_escaped', 'status', 'requested_at', 'confirmed_at', 'unsubscribed_at', 'source_tag',
            'source_page_id', 'source_url', 'locale', 'contact_reference',
            'subscription_reference', 'proof_references', 'unsubscribe_url',
        ], $rows[0]);
        $this->assertCount(4, $rows);
        $this->assertSame(['confirmed@example.org', 'pending@example.org', 'former@example.org'], array_column(array_slice($rows, 1), 0));
        $this->assertSame('0', $rows[1][1]);
        $this->assertSame('confirmed', $rows[1][2]);
        $this->assertSame('2026-10-01T08:15:00+00:00', $rows[1][3]);
        $this->assertSame('2026-10-01T08:20:00+00:00', $rows[1][4]);
        $this->assertSame("'=HYPERLINK(\"https://attacker.example\")", $rows[1][6]);
        $this->assertSame('https://site.example/?q="eins,zwei"', $rows[1][8]);
        $this->assertSame('de', $rows[1][9]);
        $this->assertSame('subscription:'.$confirmed->id, $rows[1][11]);
        $this->assertSame('event:'.$confirmed->events[0]->id.';event:'.$confirmed->events[1]->id, $rows[1][12]);
        $this->assertStringContainsString('/audience/unsubscribe/'.$confirmed->id, $rows[1][13]);
        $this->assertSame('Grüße', $rows[2][6]);
        $this->assertSame('unsubscribed', $rows[3][2]);
        $this->assertSame('2026-10-03T09:00:00+00:00', $rows[3][5]);
        $this->assertStringNotContainsString('other@example.org', $csv);
        $this->assertTrue(mb_check_encoding($csv, 'UTF-8'));
    }

    public function test_list_detail_export_action_links_to_a_direct_streaming_http_response(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'product-news']);

        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->assertActionExists('export', fn (Action $action): bool => $action->getUrl() === route('section-engine-audience.list-export', $list));

        $this->get(route('section-engine-audience.list-export', $list))
            ->assertOk()
            ->assertDownload('audience-list-product-news-confirmed.csv');
    }

    public function test_complete_export_is_a_separate_confirmed_action_with_a_delivery_warning(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'product-news']);

        Livewire::test(EditNewsletterList::class, ['record' => $list->id])
            ->assertActionExists('export_complete', fn (Action $action): bool => $action->isConfirmationRequired()
                && (string) $action->getModalDescription() === __('section-engine-audience::sync.complete_export_warning'))
            ->callAction('export_complete')
            ->assertRedirect(route('section-engine-audience.list-export', ['list' => $list, 'scope' => 'complete']));
    }

    public function test_formula_safe_export_round_trips_distinct_valid_formula_prefix_addresses(): void
    {
        $list = NewsletterList::factory()->create();
        $this->subscription($list, SubscriptionStatus::Confirmed, ['email' => '+alice@example.org']);
        $this->subscription($list, SubscriptionStatus::Confirmed, ['email' => "'+alice@example.org"]);
        $csv = $this->content(app(ListExport::class)->stream($list));

        $input = app(ParseUnsubscribeInput::class)->handle(
            null,
            $csv,
            'email',
            UnsubscribeSyncMode::KeepSupplied,
            CarbonImmutable::parse('2026-11-18T00:00:00Z'),
            'Export round trip',
        );

        $this->assertEqualsCanonicalizing(['+alice@example.org', "'+alice@example.org"], $input->emails);
        $this->assertStringContainsString("'+alice@example.org", $csv);
    }

    public function test_list_export_requires_only_existing_backend_access(): void
    {
        $list = NewsletterList::factory()->create();

        $this->assertInstanceOf(StreamedResponse::class, app(ListExport::class)->stream($list));

        auth()->logout();
        try {
            app(ListExport::class)->stream($list);
            $this->fail('List export must require Section Engine backend access.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    /** @param array<string, mixed> $overrides */
    private function subscription(NewsletterList $list, SubscriptionStatus $status, array $overrides): Subscription
    {
        $email = (string) ($overrides['email'] ?? fake()->safeEmail());
        unset($overrides['email']);
        $contact = Contact::factory()->create(['email' => $email]);

        return Subscription::factory()->create([
            'contact_id' => $contact->id,
            'list_id' => $list->id,
            'status' => $status,
            ...$overrides,
        ]);
    }

    private function content(StreamedResponse $response): string
    {
        ob_start();
        try {
            $response->sendContent();
        } finally {
            $content = (string) ob_get_clean();
        }

        return $content;
    }

    /** @return array<int, array<int, string|null>> */
    private function rows(string $csv): array
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, substr($csv, 3));
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }
}
