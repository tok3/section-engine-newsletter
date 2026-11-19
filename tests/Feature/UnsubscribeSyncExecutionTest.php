<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\SubscriptionEventType;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ExecuteUnsubscribeSync;
use Tok3\SectionEngineAudience\Services\ParseUnsubscribeInput;
use Tok3\SectionEngineAudience\Services\PreviewUnsubscribeSync;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class UnsubscribeSyncExecutionTest extends AdminTestCase
{
    public function test_mode_a_unsubscribes_only_confirmed_supplied_members_with_proof_and_is_idempotent(): void
    {
        CarbonImmutable::setTestNow('2026-11-18 12:34:56');
        $list = NewsletterList::factory()->create();
        $target = $this->subscription($list, 'target@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $pending = $this->subscription($list, 'pending@example.org', SubscriptionStatus::Pending);
        $untouched = $this->subscription($list, 'other@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $otherList = $this->subscription(NewsletterList::factory()->create(), 'target-elsewhere@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $contactsBefore = Contact::query()->count();
        $input = app(ParseUnsubscribeInput::class)->handle(
            "target@example.org\npending@example.org\nunknown@example.org",
            null,
            null,
            UnsubscribeSyncMode::UnsubscribeSupplied,
            null,
            'Abgleich Mandant Oktober',
        );
        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);
        $input = $input->withPreviewToken($preview->token);
        $proof = new RequestProof('2001:db8::55', 'Sync Browser');

        $result = app(ExecuteUnsubscribeSync::class)->handle($list, $input, auth()->user(), $proof);
        $rerun = app(ExecuteUnsubscribeSync::class)->handle($list, $input, auth()->user(), $proof);

        $this->assertSame(1, $result->unsubscribed);
        $this->assertSame(1, $result->unknownAddresses);
        $this->assertSame(0, $rerun->unsubscribed);
        $this->assertSame(SubscriptionStatus::Unsubscribed, $target->fresh()->status);
        $this->assertSame('2026-11-18T12:34:56+00:00', $target->fresh()->unsubscribed_at?->toIso8601String());
        $this->assertSame('2001:db8::55', $target->fresh()->unsubscribed_ip);
        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $untouched->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $otherList->fresh()->status);
        $this->assertSame($contactsBefore, Contact::query()->count());
        $event = $target->events()->sole();
        $this->assertSame(SubscriptionEventType::UnsubscribedViaSync, $event->type);
        $this->assertSame('2001:db8::55', $event->ip);
        $this->assertSame('Sync Browser', $event->user_agent);
        $this->assertSame('2026-11-18T12:34:56+00:00', $event->created_at->toIso8601String());
        $this->assertSame('Abgleich Mandant Oktober', $event->meta['source_note']);
        $this->assertSame('1', $event->meta['actor_id']);
        $this->assertSame('unsubscribe_supplied', $event->meta['mode']);
    }

    public function test_mode_b_protects_kept_and_post_cutoff_members_and_unsubscribes_only_old_omissions(): void
    {
        $list = NewsletterList::factory()->create();
        $kept = $this->subscription($list, 'keep@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $old = $this->subscription($list, 'old@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:59:59');
        $atCutoff = $this->subscription($list, 'cutoff@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $new = $this->subscription($list, 'new@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:01');
        $csv = "email\nkeep@example.org\nKEEP@example.org\nnew@example.org\nNEW@example.org\nbad-address\n";
        $input = app(ParseUnsubscribeInput::class)->handle(
            null,
            $csv,
            'email',
            UnsubscribeSyncMode::KeepSupplied,
            CarbonImmutable::parse('2026-10-01 10:00:00'),
            'Vollabgleich zum Export',
        );
        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);

        $result = app(ExecuteUnsubscribeSync::class)->handle(
            $list,
            $input->withPreviewToken($preview->token),
            auth()->user(),
            new RequestProof('192.0.2.10', 'Admin Browser'),
        );

        $this->assertSame(2, $result->unsubscribed);
        $this->assertSame(SubscriptionStatus::Confirmed, $kept->fresh()->status);
        $this->assertSame(SubscriptionStatus::Unsubscribed, $old->fresh()->status);
        $this->assertSame(SubscriptionStatus::Unsubscribed, $atCutoff->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $new->fresh()->status);
        $this->assertDatabaseMissing('section_engine_audience_events', [
            'subscription_id' => $new->id,
            'type' => SubscriptionEventType::UnsubscribedViaSync->value,
        ]);
    }

    public function test_offset_cutoff_is_compared_as_the_same_utc_instant(): void
    {
        $list = NewsletterList::factory()->create();
        $atCutoff = $this->subscription($list, 'at@example.org', SubscriptionStatus::Confirmed, '2026-10-01 08:00:00');
        $afterCutoff = $this->subscription($list, 'after@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $input = app(ParseUnsubscribeInput::class)->handle(
            'kept@example.org',
            null,
            null,
            UnsubscribeSyncMode::KeepSupplied,
            CarbonImmutable::parse('2026-10-01T10:00:00+02:00'),
            'Offset cutoff',
        );
        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);

        $this->assertSame(1, $preview->willUnsubscribe);
        $this->assertSame(1, $preview->protectedAfterCutoff);
        app(ExecuteUnsubscribeSync::class)->handle(
            $list,
            $input->withPreviewToken($preview->token),
            auth()->user(),
            new RequestProof(null, null),
        );

        $this->assertSame(SubscriptionStatus::Unsubscribed, $atCutoff->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $afterCutoff->fresh()->status);
    }

    public function test_preview_token_is_bound_to_the_list(): void
    {
        $first = NewsletterList::factory()->create();
        $second = NewsletterList::factory()->create();
        $contact = Contact::factory()->create(['email' => 'target@example.org']);
        Subscription::factory()->create(['contact_id' => $contact->id, 'list_id' => $first->id, 'status' => SubscriptionStatus::Confirmed, 'confirmed_at' => '2026-10-01 10:00:00']);
        $secondTarget = Subscription::factory()->create(['contact_id' => $contact->id, 'list_id' => $second->id, 'status' => SubscriptionStatus::Confirmed, 'confirmed_at' => '2026-10-01 10:00:00']);
        $input = app(ParseUnsubscribeInput::class)->handle('target@example.org', null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Scoped preview');
        $token = app(PreviewUnsubscribeSync::class)->handle($first, $input)->token;

        $this->expectException(ValidationException::class);
        try {
            app(ExecuteUnsubscribeSync::class)->handle($second, $input->withPreviewToken($token), auth()->user(), new RequestProof(null, null));
        } finally {
            $this->assertSame(SubscriptionStatus::Confirmed, $secondTarget->fresh()->status);
        }
    }

    public function test_execution_requires_a_fresh_preview_when_new_targets_become_eligible(): void
    {
        $list = NewsletterList::factory()->create();
        $approvedTarget = $this->subscription($list, 'approved@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $newTarget = $this->subscription($list, 'new@example.org', SubscriptionStatus::Pending);
        $input = app(ParseUnsubscribeInput::class)->handle(
            "approved@example.org\nnew@example.org",
            null,
            null,
            UnsubscribeSyncMode::UnsubscribeSupplied,
            null,
            'Changing targets',
        );
        $token = app(PreviewUnsubscribeSync::class)->handle($list, $input)->token;
        $newTarget->forceFill(['status' => SubscriptionStatus::Confirmed, 'confirmed_at' => now()])->save();

        try {
            app(ExecuteUnsubscribeSync::class)->handle($list, $input->withPreviewToken($token), auth()->user(), new RequestProof(null, null));
            $this->fail('A changed candidate set must require another preview.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('preview_token', $exception->errors());
        }

        $this->assertSame(SubscriptionStatus::Confirmed, $approvedTarget->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $newTarget->fresh()->status);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    public function test_high_impact_mode_b_execution_requires_the_additional_confirmation(): void
    {
        $list = NewsletterList::factory()->create();
        $kept = $this->subscription($list, 'keep@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $firstRemoval = $this->subscription($list, 'remove-one@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $secondRemoval = $this->subscription($list, 'remove-two@example.org', SubscriptionStatus::Confirmed, '2026-10-01 09:00:00');
        $input = app(ParseUnsubscribeInput::class)->handle(
            'keep@example.org',
            null,
            null,
            UnsubscribeSyncMode::KeepSupplied,
            CarbonImmutable::parse('2026-10-01 10:00:00'),
            'High impact without confirmation',
        );
        $preview = app(PreviewUnsubscribeSync::class)->handle($list, $input);

        try {
            app(ExecuteUnsubscribeSync::class)->handle(
                $list,
                $input->withPreviewToken($preview->token),
                auth()->user(),
                new RequestProof(null, null),
            );
            $this->fail('High-impact mode B execution must require its own confirmation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('high_impact_confirmation', $exception->errors());
        }

        $this->assertSame(SubscriptionStatus::Confirmed, $kept->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $firstRemoval->fresh()->status);
        $this->assertSame(SubscriptionStatus::Confirmed, $secondRemoval->fresh()->status);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    public function test_execution_requires_an_unchanged_preview_token_and_confirmation_input(): void
    {
        $list = NewsletterList::factory()->create();
        $target = $this->subscription($list, 'target@example.org', SubscriptionStatus::Confirmed, '2026-10-01 10:00:00');
        $parser = app(ParseUnsubscribeInput::class);
        $input = $parser->handle('target@example.org', null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Original');
        $token = app(PreviewUnsubscribeSync::class)->handle($list, $input)->token;

        foreach ([
            $input,
            $parser->handle('target@example.org', null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Changed')->withPreviewToken($token),
        ] as $unsafeInput) {
            try {
                app(ExecuteUnsubscribeSync::class)->handle($list, $unsafeInput, auth()->user(), new RequestProof(null, null));
                $this->fail('Execution must require a matching preview token.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('preview_token', $exception->errors());
            }
        }

        $this->assertSame(SubscriptionStatus::Confirmed, $target->fresh()->status);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    private function subscription(NewsletterList $list, string $email, SubscriptionStatus $status, ?string $confirmedAt = null): Subscription
    {
        $contact = Contact::factory()->create(['email' => $email]);

        return Subscription::factory()->create([
            'contact_id' => $contact->id,
            'list_id' => $list->id,
            'status' => $status,
            'confirmed_at' => $confirmedAt,
        ]);
    }
}
