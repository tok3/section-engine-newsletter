<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Tests\TestCase;

class InternalDeliveryTest extends TestCase
{
    public function test_access_route_redirects_to_internal_target_but_target_itself_is_deliberately_public(): void
    {
        Queue::fake();
        Route::get('/editor-resource', fn () => 'public target');
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/editor-resource'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        $this->get((string) $issued->url())->assertRedirect('/editor-resource');
        $this->get('/editor-resource')->assertOk()->assertSeeText('public target');
    }

    public function test_tampered_cross_origin_internal_target_is_rejected(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/safe'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $claim->offer->update(['delivery_config' => ['url' => 'https://attacker.example/steal']]);

        $this->get((string) $issued->url())->assertNotFound();
    }
}
