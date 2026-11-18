<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Actions\Claims\ConfirmClaim;
use Tok3\SectionEngineAudience\Actions\Claims\RequestClaim;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ClaimRenewalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
    }

    public function test_pending_claim_renews_once_invalidates_old_verifier_and_obeys_mail_cooldown(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync', 'audience.claim_resend_cooldown_minutes' => 10]);
        $offer = Offer::factory()->withoutList()->create();
        $input = new OfferRequestData('renew@example.org', 'en', null, 'https://example.org/source', null, false, null);
        $proof = new RequestProof('192.0.2.31', 'Renew browser');

        $first = app(RequestClaim::class)->handle($offer, $input, $proof);
        $firstMail = Mail::queued(ConfirmClaimMail::class)->first();
        $firstHash = $first->claim->fresh()->confirmation_token_hash;

        app(RequestClaim::class)->handle($offer, $input, $proof);
        Mail::assertQueued(ConfirmClaimMail::class, 1);
        $this->assertSame($firstHash, $first->claim->fresh()->confirmation_token_hash);

        $this->travel(11)->minutes();
        $renewed = app(RequestClaim::class)->handle($offer, $input, $proof);
        $secondMail = Mail::queued(ConfirmClaimMail::class)->last();

        $this->assertSame($first->claim->id, $renewed->claim->id);
        $this->assertDatabaseCount('section_engine_audience_claims', 1);
        Mail::assertQueued(ConfirmClaimMail::class, 2);
        $this->assertNotSame($firstMail->verifier, $secondMail->verifier);
        $this->assertSame('invalid', app(ConfirmClaim::class)->handle($renewed->claim, $firstMail->verifier, $proof)->status);
        $this->assertSame('confirmed', app(ConfirmClaim::class)->handle($renewed->claim, $secondMail->verifier, $proof)->status);
    }

    public function test_new_request_after_fulfilment_creates_a_new_claim_instead_of_reopening_it(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create();
        $input = new OfferRequestData('again@example.org', 'en', null, 'https://example.org/source', null, false, null);
        $proof = new RequestProof('192.0.2.32', 'Again browser');
        $first = app(RequestClaim::class)->handle($offer, $input, $proof);
        $verifier = Mail::queued(ConfirmClaimMail::class)->first()->verifier;
        app(ConfirmClaim::class)->handle($first->claim, $verifier, $proof);

        $second = app(RequestClaim::class)->handle($offer, $input, $proof);

        $this->assertSame(ClaimStatus::Fulfilled, $first->claim->fresh()->status);
        $this->assertNotSame($first->claim->id, $second->claim->id);
        $this->assertSame(ClaimStatus::Fulfilled, $second->claim->status);
        $this->assertDatabaseCount('section_engine_audience_claims', 2);
    }

    public function test_repeated_near_concurrent_requests_keep_one_pending_claim(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create();
        $input = new OfferRequestData('race@example.org', 'en', null, 'https://example.org/source', null, false, null);
        $proof = new RequestProof('192.0.2.33', 'Race browser');

        $claims = collect(range(1, 5))->map(fn () => app(RequestClaim::class)->handle($offer, $input, $proof)->claim);

        $this->assertCount(1, $claims->pluck('id')->unique());
        $this->assertDatabaseCount('section_engine_audience_claims', 1);
        Mail::assertQueued(ConfirmClaimMail::class, 1);
    }

    /** @return array<string, array{bool}> */
    public static function directDeliveryTimings(): array
    {
        return [
            'inside cooldown' => [false],
            'after cooldown' => [true],
        ];
    }

    #[DataProvider('directDeliveryTimings')]
    public function test_pending_claim_is_fulfilled_when_another_offer_has_since_confirmed_the_shared_list(bool $afterCooldown): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync', 'audience.claim_resend_cooldown_minutes' => 10]);
        $list = NewsletterList::factory()->create();
        $firstOffer = Offer::factory()->create(['list_id' => $list->id, 'key' => 'episode-one']);
        $secondOffer = Offer::factory()->create(['list_id' => $list->id, 'key' => 'episode-two']);
        $input = new OfferRequestData('shared-list@example.org', 'en', null, 'https://example.org/source', null, true, 'I consent');
        $proof = new RequestProof('192.0.2.34', 'Shared list browser');

        $first = app(RequestClaim::class)->handle($firstOffer, $input, $proof);
        $second = app(RequestClaim::class)->handle($secondOffer, $input, $proof);
        $secondVerifier = Mail::queued(ConfirmClaimMail::class)->last()->verifier;
        app(ConfirmClaim::class)->handle($second->claim, $secondVerifier, $proof);
        if ($afterCooldown) {
            $this->travel(11)->minutes();
        }

        $renewed = app(RequestClaim::class)->handle($firstOffer, $input, $proof);

        $this->assertSame($first->claim->id, $renewed->claim->id);
        $this->assertSame(ClaimStatus::Fulfilled, $renewed->claim->fresh()->status);
        $this->assertNotNull($renewed->access);
        $this->assertNull($renewed->claim->fresh()->confirmation_token_hash);
        $this->assertNull($renewed->claim->fresh()->confirmation_expires_at);
        $this->assertSame(1, $renewed->claim->events()->where('type', 'confirmed_via_existing_proof')->count());
    }

    public function test_pending_key_race_reuses_claim_created_by_parallel_request(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $contact = Contact::factory()->create(['email' => 'parallel@example.org', 'verified_at' => null]);
        $offer = Offer::factory()->withoutList()->create(['key' => 'parallel-offer']);
        $pendingKey = hash_hmac('sha256', 'pending:'.$contact->id.':'.$offer->id, (string) config('app.key'));
        $parallelInsertCompleted = false;

        DB::listen(function ($query) use (&$parallelInsertCompleted, $contact, $offer, $pendingKey): void {
            if ($parallelInsertCompleted
                || ! str_starts_with(strtolower(ltrim($query->sql)), 'select')
                || ! str_contains($query->sql, 'section_engine_audience_claims')
                || ! in_array($pendingKey, $query->bindings, true)) {
                return;
            }

            $parallelInsertCompleted = true;
            DB::table('section_engine_audience_claims')->insert([
                'contact_id' => $contact->id,
                'offer_id' => $offer->id,
                'status' => ClaimStatus::Pending->value,
                'pending_key' => $pendingKey,
                'source_url' => 'https://example.org/source',
                'locale' => 'en',
                'offer_key_snapshot' => $offer->key,
                'offer_title_snapshot' => $offer->title,
                'consent_mode_snapshot' => $offer->consent_mode->value,
                'confirmation_token_hash' => ClaimVerifier::hash('parallel-verifier'),
                'confirmation_expires_at' => now()->addHours(48),
                'requested_at' => now(),
                'requested_ip' => '192.0.2.35',
                'requested_user_agent' => 'Parallel browser',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $result = app(RequestClaim::class)->handle(
            $offer,
            new OfferRequestData('parallel@example.org', 'en', null, 'https://example.org/source', null, false, null),
            new RequestProof('192.0.2.35', 'Parallel browser'),
        );

        $this->assertTrue($parallelInsertCompleted);
        $this->assertDatabaseCount('section_engine_audience_claims', 1);
        $this->assertSame(Claim::query()->firstOrFail()->id, $result->claim->id);
        $this->assertSame(ClaimStatus::Pending, $result->claim->status);
        $this->assertFalse($result->confirmationMailRequested);
        Mail::assertNothingQueued();
    }
}
