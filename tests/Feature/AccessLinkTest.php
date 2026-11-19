<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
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
        $claim->offer->list->update(['key' => 'guides']);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $this->travel(2)->days();

        $response = $this->get((string) $issued->url())
            ->assertStatus(410)
            ->assertSee('data-test-theme-layout', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('class="sea-newsletter sea-newsletter--page"', false)
            ->assertSee('class="sea-newsletter__button"', false)
            ->assertSee('Request this offer again')
            ->assertSee('/angebot/guides/inventory-check', false);

        $this->assertPrivateAccessHeaders($response);
    }

    /** @return array<string, array{string, bool}> */
    public static function unavailableAutomaticPages(): array
    {
        return [
            'automatic page disabled' => ['automatic_page_enabled', false],
            'offer draft' => ['status', OfferStatus::Draft],
        ];
    }

    #[DataProvider('unavailableAutomaticPages')]
    public function test_expired_access_omits_request_link_when_automatic_page_is_unavailable(string $attribute, bool|OfferStatus $value): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed, 'locale' => 'en']);
        $claim->offer->update([
            'key' => 'unavailable-offer',
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/resource'],
            'access_lifetime_days' => 1,
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $claim->offer->update([$attribute => $value]);
        $this->travel(2)->days();

        $this->get((string) $issued->url())
            ->assertStatus(410)
            ->assertSee('This offer is not currently available to request again.')
            ->assertDontSee('Request this offer again')
            ->assertDontSee('/angebot/', false);
    }

    public function test_returning_to_draft_or_soft_deleting_offer_does_not_revoke_issued_access(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/promised-resource'],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        $claim->offer->update(['status' => OfferStatus::Draft]);
        $claim->offer->delete();

        $this->get((string) $issued->url())->assertRedirect('/promised-resource');
    }

    public function test_private_file_access_shows_a_themed_download_page_then_serves_identical_reusable_bytes(): void
    {
        Queue::fake();
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
        Storage::fake('private');
        $bytes = "%PDF-1.4\n% Audience test\n%%EOF\n";
        Storage::disk('private')->put('offers/guide.pdf', $bytes);
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed, 'locale' => 'en']);
        $claim->offer->update([
            'delivery_type' => DeliveryType::PrivateFile,
            'delivery_config' => ['disk' => 'private', 'path' => 'offers/guide.pdf'],
            'copy' => ['en' => [
                'download_title' => 'Your guide is ready',
                'download_text' => 'Thank you. Your download starts now.',
                'download_button' => 'Download the guide',
                'download_home' => 'Back home',
            ]],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $accessUrl = (string) $issued->url();
        $downloadUrl = $accessUrl.'/download';

        $page = $this->get($accessUrl)
            ->assertOk()
            ->assertSee('data-test-theme-layout', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('http-equiv="refresh"', false)
            ->assertSee('url='.$downloadUrl, false)
            ->assertSee('Your guide is ready')
            ->assertSee('Thank you. Your download starts now.')
            ->assertSee('href="'.$downloadUrl.'"', false)
            ->assertSee('Download the guide')
            ->assertSee('href="http://localhost"', false)
            ->assertSee('Back home');
        $this->assertPrivateAccessHeaders($page);

        foreach (range(1, 2) as $_) {
            $download = $this->get($downloadUrl)
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Length', (string) strlen($bytes));
            $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
            $this->assertSame($bytes, $download->streamedContent());
            $this->assertPrivateAccessHeaders($download);
        }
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
