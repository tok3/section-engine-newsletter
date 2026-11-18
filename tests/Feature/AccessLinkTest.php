<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\AccessToken;
use Tok3\SectionEngineAudience\Tests\TestCase;

class AccessLinkTest extends TestCase
{
    public function test_access_token_is_keyed_purpose_scoped_hash_only_and_reusable_until_expiry(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/resource'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $token = (string) $issued->token;

        $this->assertSame(AccessToken::hash($token), $issued->grant->fresh()->token_hash);
        $this->assertNotSame(hash('sha256', $token), $issued->grant->fresh()->token_hash);
        $this->assertNotSame(AccessToken::hashForPurpose($token, 'claim-confirmation'), $issued->grant->fresh()->token_hash);
        $this->assertStringNotContainsString($token, json_encode($issued->grant->fresh()->toArray(), JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($token, json_encode($claim->fresh()->toArray(), JSON_THROW_ON_ERROR));

        foreach (range(1, 2) as $_) {
            $response = $this->get((string) $issued->url())->assertRedirect('/resource');
            $this->assertPrivateAccessHeaders($response);
        }
        $this->assertNotNull($issued->grant->fresh()->last_accessed_at);
    }

    public function test_expired_access_uses_the_theme_and_explains_how_to_request_again(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create([
            'status' => ClaimStatus::Confirmed,
            'locale' => 'en',
            'offer_key_snapshot' => 'inventory-check',
        ]);
        $claim->offer->update([
            'key' => 'inventory-check',
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/resource'],
            'access_lifetime_days' => 1,
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $this->travel(2)->days();

        $response = $this->get((string) $issued->url())
            ->assertStatus(410)
            ->assertSee('data-test-theme-layout', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Request this offer again')
            ->assertSee('/audience/angebot/inventory-check', false);

        $this->assertPrivateAccessHeaders($response);
    }

    public function test_deactivated_or_soft_deleted_offer_does_not_revoke_issued_access(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/promised-resource'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        $claim->offer->update(['active' => false]);
        $claim->offer->delete();

        $this->get((string) $issued->url())->assertRedirect('/promised-resource');
    }

    private function assertPrivateAccessHeaders($response): void
    {
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }
}
