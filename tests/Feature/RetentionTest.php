<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Events\ContactDeleted;
use Tok3\SectionEngineAudience\Events\SubscriptionConfirmed;
use Tok3\SectionEngineAudience\Events\SubscriptionRequested;
use Tok3\SectionEngineAudience\Events\SubscriptionUnsubscribed;
use Tok3\SectionEngineAudience\Mail\ConfirmSubscriptionMail;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Models\SubscriptionEvent;

class RetentionTest extends SubscribeTest
{
    public function test_domain_events_are_dispatched_once_per_transition(): void
    {
        Event::fake([SubscriptionRequested::class, SubscriptionConfirmed::class, SubscriptionUnsubscribed::class, ContactDeleted::class]);
        Mail::fake();
        $payload = $this->formPayload();
        $this->postJson('/audience/subscribe', $payload)->assertOk();
        $this->postJson('/audience/subscribe', $payload)->assertOk();
        Event::assertDispatchedTimes(SubscriptionRequested::class, 1);
        $mail = Mail::sent(ConfirmSubscriptionMail::class)->first();
        $path = '/audience/confirm/'.$mail->subscriptionId.'/'.$mail->token;
        $this->post($path)->assertRedirect('http://localhost/example#newsletter-news');
        $this->post($path)->assertOk()->assertSee('Subscription already confirmed');
        Event::assertDispatchedTimes(SubscriptionConfirmed::class, 1);
        $subscription = Subscription::first();
        $url = URL::signedRoute('section-engine-audience.unsubscribe', ['subscription' => $subscription]);
        $this->post($url)->assertOk();
        $this->post($url)->assertOk();
        Event::assertDispatchedTimes(SubscriptionUnsubscribed::class, 1);
        $subscription->contact->delete();
        Event::assertDispatchedTimes(ContactDeleted::class, 1);
    }

    public function test_prune_deletes_only_old_unconfirmed_pending_rows_with_events(): void
    {
        $old = SubscriptionEvent::factory()->create();
        $old->subscription->update(['requested_at' => now()->subDays(31)]);
        $fresh = SubscriptionEvent::factory()->create();
        $confirmed = SubscriptionEvent::factory()->create();
        $confirmed->subscription->update(['status' => 'confirmed', 'requested_at' => now()->subDays(90), 'confirmed_at' => now()->subDays(89)]);
        $this->artisan('section-engine-audience:prune')->assertSuccessful();
        $this->assertDatabaseMissing('section_engine_audience_subscriptions', ['id' => $old->subscription_id]);
        $this->assertDatabaseMissing('section_engine_audience_events', ['id' => $old->id]);
        $this->assertNotNull($fresh->fresh());
        $this->assertNotNull($confirmed->fresh());
    }

    public function test_prune_anonymizes_all_old_unsubscribed_ip_and_user_agent_proof(): void
    {
        $event = SubscriptionEvent::factory()->create(['type' => 'unsubscribed']);
        $subscription = $event->subscription;
        $subscription->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()->subYears(4), 'requested_ip' => '192.0.2.1', 'requested_user_agent' => 'request', 'confirmed_ip' => '192.0.2.2', 'confirmed_user_agent' => 'confirm', 'unsubscribed_ip' => '192.0.2.3']);
        $recent = SubscriptionEvent::factory()->create();
        $recent->subscription->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        $snapshot = $subscription->consent_text_snapshot;
        $this->artisan('section-engine-audience:prune')->assertSuccessful();
        foreach (['requested_ip', 'requested_user_agent', 'confirmed_ip', 'confirmed_user_agent', 'unsubscribed_ip'] as $field) {
            $this->assertNull($subscription->fresh()->$field);
        }
        $this->assertNull($event->fresh()->ip);
        $this->assertNull($event->fresh()->user_agent);
        $this->assertSame($snapshot, $subscription->fresh()->consent_text_snapshot);
        $this->assertNotNull($recent->fresh()->ip);
    }

    public function test_prune_removes_only_due_unconfirmed_claims_and_expired_access_grants(): void
    {
        $oldPending = Claim::factory()->create(['requested_at' => now()->subDays(31)]);
        $freshPending = Claim::factory()->create(['requested_at' => now()->subDays(29)]);
        $confirmed = Claim::factory()->create([
            'status' => ClaimStatus::Confirmed,
            'requested_at' => now()->subDays(90),
            'confirmed_at' => now()->subDays(89),
        ]);
        $dueGrant = AccessGrant::factory()->create(['expires_at' => now()->subDays(31)]);
        $recentGrant = AccessGrant::factory()->create(['expires_at' => now()->subDays(29)]);

        $this->artisan('section-engine-audience:prune')->assertSuccessful();

        $this->assertNull($oldPending->fresh());
        $this->assertNotNull($freshPending->fresh());
        $this->assertNotNull($confirmed->fresh());
        $this->assertNull($dueGrant->fresh());
        $this->assertNotNull($recentGrant->fresh());
        $this->assertSame(ClaimStatus::Expired, $dueGrant->claim->fresh()->status);
        $this->assertNotNull($dueGrant->claim->fresh()->expired_at);
    }

    public function test_prune_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command ?? '', 'section-engine-audience:prune'));
        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }

    public function test_prune_removes_only_test_runs_expired_beyond_the_retention_window(): void
    {
        $offer = Offer::factory()->withoutList()->create();
        $old = OfferTestRun::query()->create([
            'offer_id' => $offer->id,
            'recipient' => 'old@example.org',
            'locale' => 'en',
            'confirmation_token_hash' => str_repeat('a', 64),
            'confirmation_expires_at' => now()->subDays(8),
        ]);
        $fresh = OfferTestRun::query()->create([
            'offer_id' => $offer->id,
            'recipient' => 'fresh@example.org',
            'locale' => 'en',
            'confirmation_token_hash' => str_repeat('b', 64),
            'confirmation_expires_at' => now()->subDays(6),
        ]);

        $this->artisan('section-engine-audience:prune')->assertSuccessful();

        $this->assertNull($old->fresh());
        $this->assertNotNull($fresh->fresh());
    }
}
