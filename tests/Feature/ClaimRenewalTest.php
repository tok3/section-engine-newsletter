<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Actions\Claims\ConfirmClaim;
use Tok3\SectionEngineAudience\Actions\Claims\RequestClaim;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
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
}
