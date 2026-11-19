<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\OfferFormContext;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ClaimAbuseProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
    }

    public function test_context_honeypot_minimum_time_and_offer_state_are_enforced(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create(['key' => 'protected']);
        $context = app(OfferFormContext::class);
        $data = $context->create($offer, 'en', 'http://localhost/source', null, null);
        $payload = ['email' => 'visitor@example.org', 'context' => $context->encrypt($data), 'website' => ''];

        $this->postJson('/audience/claim/protected', $payload)->assertUnprocessable();
        $this->travel(4)->seconds();
        $this->postJson('/audience/claim/protected', array_replace($payload, ['website' => 'bot']))->assertUnprocessable();
        $this->postJson('/audience/claim/protected', array_replace($payload, ['context' => 'tampered']))->assertUnprocessable();
        $offer->update(['status' => OfferStatus::Draft]);
        $this->postJson('/audience/claim/protected', $payload)->assertNotFound();
        Mail::assertNothingQueued();
    }

    public function test_rate_limits_and_existing_state_keep_the_same_public_response(): void
    {
        Mail::fake();
        Queue::fake();
        config([
            'audience.queue' => 'sync',
            'audience.rate_limits.per_ip' => 1,
            'audience.rate_limits.per_email' => 1,
        ]);
        $offer = Offer::factory()->withoutList()->create(['key' => 'limited']);
        $context = app(OfferFormContext::class);
        $data = $context->create($offer, 'en', 'http://localhost/source', null, null);
        $this->travel(4)->seconds();
        $payload = ['email' => 'limited@example.org', 'context' => $context->encrypt($data), 'website' => ''];

        $first = $this->postJson('/audience/claim/limited', $payload)->assertOk()->json();
        $second = $this->postJson('/audience/claim/limited', $payload)->assertOk()->json();

        $this->assertSame($first, $second);
        $this->assertDatabaseCount('section_engine_audience_claims', 1);
        Mail::assertQueued(ConfirmClaimMail::class, 1);
    }
}
