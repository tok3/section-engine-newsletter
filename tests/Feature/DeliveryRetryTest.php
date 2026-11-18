<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Exception\TransportException;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Actions\Delivery\DispatchDelivery;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Events\DeliveryFailed;
use Tok3\SectionEngineAudience\Events\DeliverySucceeded;
use Tok3\SectionEngineAudience\Mail\DeliverOfferMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Tests\Fixtures\FailingMailTransport;
use Tok3\SectionEngineAudience\Tests\TestCase;

class DeliveryRetryTest extends TestCase
{
    public function test_successful_or_restarted_delivery_is_not_mailed_twice(): void
    {
        Queue::fake();
        Mail::fake();
        Event::fake([DeliverySucceeded::class]);
        [$claim, $token] = $this->fulfilledClaim();
        $delivery = $claim->fresh()->delivery;
        $delivery->update(['status' => DeliveryStatus::Running]);

        app(DispatchDelivery::class)->handle($delivery->fresh(), $token);
        app(DispatchDelivery::class)->handle($delivery->fresh(), $token);

        Mail::assertSent(DeliverOfferMail::class, 1);
        $this->assertSame(DeliveryStatus::Succeeded, $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempt_count);
        Event::assertDispatchedTimes(DeliverySucceeded::class, 1);
    }

    public function test_fresh_running_attempt_is_leased_but_stale_worker_state_can_be_recovered(): void
    {
        Queue::fake();
        Mail::fake();
        [$claim, $token] = $this->fulfilledClaim();
        $delivery = $claim->fresh()->delivery;
        $delivery->update([
            'status' => DeliveryStatus::Running,
            'last_attempted_at' => now(),
        ]);

        app(DispatchDelivery::class)->handle($delivery->fresh(), $token);

        Mail::assertNothingSent();
        $this->assertSame(0, $delivery->fresh()->attempt_count);

        $this->travel(11)->minutes();
        app(DispatchDelivery::class)->handle($delivery->fresh(), $token);

        Mail::assertSent(DeliverOfferMail::class, 1);
        $this->assertSame(DeliveryStatus::Succeeded, $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempt_count);
    }

    public function test_delivery_events_wait_for_the_surrounding_transaction_commit(): void
    {
        Queue::fake();
        Mail::fake();
        Event::fake([DeliverySucceeded::class]);
        [$claim, $token] = $this->fulfilledClaim();

        DB::beginTransaction();
        app(DispatchDelivery::class)->handle($claim->fresh()->delivery, $token);
        Event::assertNotDispatched(DeliverySucceeded::class);
        DB::commit();

        Event::assertDispatchedTimes(DeliverySucceeded::class, 1);
    }

    public function test_failed_delivery_records_only_a_sanitized_summary_and_can_be_retried(): void
    {
        Queue::fake();
        Event::fake([DeliveryFailed::class, DeliverySucceeded::class]);
        [$claim, $token] = $this->fulfilledClaim();
        $delivery = $claim->fresh()->delivery;
        $transport = new FailingMailTransport;
        Mail::extend('failure', fn () => $transport);
        config(['mail.default' => 'failure', 'mail.mailers.failure' => ['transport' => 'failure']]);

        try {
            app(DispatchDelivery::class)->handle($delivery, $token);
            $this->fail('The failing transport must be rethrown for the queue retry.');
        } catch (TransportException $exception) {
            $this->assertSame('Confirmation transport unavailable', $exception->getMessage());
        }

        $failed = $delivery->fresh();
        $this->assertSame(DeliveryStatus::Failed, $failed->status);
        $this->assertSame(1, $failed->attempt_count);
        $this->assertNotNull($failed->failed_at);
        $this->assertStringNotContainsString('Confirmation transport unavailable', (string) $failed->failure_summary);
        $this->assertStringNotContainsString($token, (string) $failed->failure_summary);
        Event::assertDispatchedTimes(DeliveryFailed::class, 1);
        Event::assertDispatched(DeliveryFailed::class, fn (DeliveryFailed $event): bool => ! str_contains(serialize($event), $token));

        Mail::fake();
        app(DispatchDelivery::class)->handle($failed, $token);

        Mail::assertSent(DeliverOfferMail::class, 1);
        $this->assertSame(DeliveryStatus::Succeeded, $delivery->fresh()->status);
        $this->assertSame(2, $delivery->fresh()->attempt_count);
        Event::assertDispatchedTimes(DeliverySucceeded::class, 1);
    }

    /** @return array{Claim, string} */
    private function fulfilledClaim(): array
    {
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/resource'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        return [$claim, (string) $issued->token];
    }
}
