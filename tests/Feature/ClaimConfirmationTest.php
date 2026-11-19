<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tok3\SectionEngineAudience\Actions\Claims\ConfirmClaim;
use Tok3\SectionEngineAudience\Actions\Claims\RequestClaim;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Events\ClaimConfirmed;
use Tok3\SectionEngineAudience\Events\ClaimRequested;
use Tok3\SectionEngineAudience\Jobs\DeliverClaim;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ClaimConfirmationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
    }

    public function test_get_is_read_only_and_post_confirms_with_proof_and_immediate_access_button(): void
    {
        [$claim, $verifier] = $this->pendingClaim();
        $claim->offer->update(['key' => 'repeat-offer']);
        $url = '/audience/claim-confirm/'.$claim->id.'/'.$verifier;

        foreach (range(1, 2) as $_) {
            $response = $this->get($url)
                ->assertOk()
                ->assertSee('data-test-theme-layout', false)
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
                ->assertSee('class="sea-newsletter sea-newsletter--page"', false)
                ->assertSee('class="sea-newsletter__button"', false)
                ->assertSee('method="post"', false);
            $this->assertPrivatePageHeaders($response);
            $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::88'])
            ->withHeader('User-Agent', 'Confirm claim browser')
            ->post($url)
            ->assertOk()
            ->assertSee('data-test-theme-layout', false)
            ->assertSee('/audience/access/', false)
            ->assertSee('Open offer');

        $this->assertPrivatePageHeaders($response);
        $this->assertSame(ClaimStatus::Fulfilled, $claim->fresh()->status);
        $this->assertSame('2001:db8::88', $claim->fresh()->confirmed_ip);
        $this->assertSame('Confirm claim browser', $claim->fresh()->confirmed_user_agent);
        $this->assertNotNull($claim->contact->fresh()->verified_at);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 1);
        $this->assertDatabaseCount('section_engine_audience_deliveries', 1);
        $this->assertDatabaseHas('section_engine_audience_claim_events', ['claim_id' => $claim->id, 'type' => 'confirmed', 'ip' => '2001:db8::88', 'user_agent' => 'Confirm claim browser']);
        Queue::assertPushed(DeliverClaim::class, 1);

        $repeat = $this->post($url)
            ->assertOk()
            ->assertSee('The access link will be sent by email.')
            ->assertSee('Request this offer again')
            ->assertSee('/angebot/repeat-offer', false)
            ->assertSee('class="sea-newsletter__button"', false);
        $claim->delivery->update(['status' => DeliveryStatus::Succeeded]);
        $this->post($url)
            ->assertOk()
            ->assertSee('The access link was sent by email.')
            ->assertSee('Request this offer again');
        $claim->delivery->update(['status' => DeliveryStatus::Failed]);
        $this->post($url)
            ->assertOk()
            ->assertSee('The access link could not be sent. Please request the offer again.')
            ->assertSee('Request this offer again');
        $this->assertPrivatePageHeaders($repeat);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 1);
        $this->assertDatabaseCount('section_engine_audience_deliveries', 1);
        Queue::assertPushed(DeliverClaim::class, 1);
    }

    public function test_wrong_and_expired_verifiers_never_confirm(): void
    {
        [$claim, $verifier] = $this->pendingClaim();

        $this->get('/audience/claim-confirm/'.$claim->id.'/wrong')->assertNotFound();
        $this->post('/audience/claim-confirm/'.$claim->id.'/wrong')->assertNotFound();
        $claim->update(['confirmation_expires_at' => now()->subMinute()]);
        $this->get('/audience/claim-confirm/'.$claim->id.'/'.$verifier)->assertStatus(410)->assertSee('expired');
        $this->post('/audience/claim-confirm/'.$claim->id.'/'.$verifier)->assertStatus(410)->assertSee('expired');
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 0);
    }

    public function test_claim_events_are_after_commit_and_never_contain_raw_verifiers(): void
    {
        Mail::fake();
        Queue::fake();
        Event::fake([ClaimRequested::class, ClaimConfirmed::class]);
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create();
        $input = new OfferRequestData('events@example.org', 'en', null, 'https://example.org/source', null, false, null);
        $proof = new RequestProof('192.0.2.45', 'Events browser');

        DB::beginTransaction();
        $result = app(RequestClaim::class)->handle($offer, $input, $proof);
        Event::assertNotDispatched(ClaimRequested::class);
        DB::commit();
        $mail = Mail::queued(ConfirmClaimMail::class)->first();
        Event::assertDispatched(ClaimRequested::class, fn (ClaimRequested $event): bool => ! str_contains(serialize($event), $mail->verifier));

        DB::beginTransaction();
        app(ConfirmClaim::class)->handle($result->claim, $mail->verifier, $proof);
        Event::assertNotDispatched(ClaimConfirmed::class);
        DB::commit();
        Event::assertDispatched(ClaimConfirmed::class, fn (ClaimConfirmed $event): bool => ! str_contains(serialize($event), $mail->verifier));
    }

    public function test_request_and_confirmation_mail_proof_is_append_only(): void
    {
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create();
        $result = app(RequestClaim::class)->handle(
            $offer,
            new OfferRequestData('proof@example.org', 'en', null, 'https://example.org/source', null, false, null),
            new RequestProof('2001:db8::51', 'Proof browser'),
        );

        $this->assertDatabaseHas('section_engine_audience_claim_events', ['claim_id' => $result->claim->id, 'type' => 'requested', 'ip' => '2001:db8::51', 'user_agent' => 'Proof browser']);
        $this->assertDatabaseHas('section_engine_audience_claim_events', ['claim_id' => $result->claim->id, 'type' => 'confirmation_sent', 'ip' => '2001:db8::51', 'user_agent' => 'Proof browser']);
        $event = $result->claim->events()->firstOrFail();

        $this->expectException(\LogicException::class);
        $event->update(['ip' => '127.0.0.1']);
    }

    /** @return array{Claim, string} */
    private function pendingClaim(): array
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create();
        $result = app(RequestClaim::class)->handle(
            $offer,
            new OfferRequestData('confirm@example.org', 'en', null, 'https://example.org/source', null, false, null),
            new RequestProof('192.0.2.44', 'Request browser'),
        );

        return [$result->claim, Mail::queued(ConfirmClaimMail::class)->first()->verifier];
    }

    private function assertPrivatePageHeaders($response): void
    {
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
    }
}
