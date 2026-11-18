<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Events\ClaimFulfilled;
use Tok3\SectionEngineAudience\Jobs\DeliverClaim;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ClaimFulfilmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
    }

    public function test_confirmed_claim_is_fulfilled_once_and_delivery_is_dispatched_only_after_commit(): void
    {
        Queue::fake();
        Event::fake([ClaimFulfilled::class]);
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);

        DB::beginTransaction();
        $issued = app(FulfilClaim::class)->handle($claim);

        $this->assertNotNull($issued->token);
        $this->assertSame($issued->grant->id, $claim->fresh()->accessGrant->id);
        $this->assertSame(ClaimStatus::Fulfilled, $claim->fresh()->status);
        $this->assertNull($claim->fresh()->pending_key);
        $this->assertNotNull($claim->fresh()->fulfilment_key);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 1);
        $this->assertDatabaseCount('section_engine_audience_deliveries', 1);
        Queue::assertNothingPushed();
        Event::assertNotDispatched(ClaimFulfilled::class);

        DB::commit();

        Queue::assertPushed(DeliverClaim::class, 1);
        Event::assertDispatchedTimes(ClaimFulfilled::class, 1);
        Event::assertDispatched(ClaimFulfilled::class, function (ClaimFulfilled $event) use ($issued): bool {
            return $event->claim->is($issued->grant->claim)
                && ! str_contains(serialize($event), (string) $issued->token);
        });
        $this->assertStringContainsString('/audience/access/', (string) $issued->url());
    }

    public function test_repeated_fulfilment_never_creates_or_queues_a_second_delivery(): void
    {
        Queue::fake();
        Event::fake([ClaimFulfilled::class]);
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);

        $first = app(FulfilClaim::class)->handle($claim);
        $second = app(FulfilClaim::class)->handle($claim->fresh());

        $this->assertNotNull($first->token);
        $this->assertNull($second->token, 'A persisted hash must never be turned back into a raw access token.');
        $this->assertSame($first->grant->id, $second->grant->id);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 1);
        $this->assertDatabaseCount('section_engine_audience_deliveries', 1);
        Queue::assertPushed(DeliverClaim::class, 1);
        Event::assertDispatchedTimes(ClaimFulfilled::class, 1);
    }

    public function test_unconfirmed_claim_cannot_be_fulfilled(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Pending]);

        $this->expectException(DomainException::class);

        app(FulfilClaim::class)->handle($claim);
    }

    public function test_external_delivery_is_not_issued_before_its_rollout_driver_exists(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => ['url' => 'https://example.org/resource'],
        ]);

        try {
            app(FulfilClaim::class)->handle($claim->fresh());
            $this->fail('External access must wait for the Rollout 5 delivery driver.');
        } catch (DomainException) {
            $this->assertDatabaseCount('section_engine_audience_access_grants', 0);
            $this->assertDatabaseCount('section_engine_audience_deliveries', 0);
            Queue::assertNothingPushed();
        }
    }
}
