<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ExternalRedirectTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function unsafeTargets(): array
    {
        return [
            'plain HTTP' => ['http://vendor.example/resource'],
            'credentials' => ['https://editor:secret@vendor.example/resource'],
            'fragment' => ['https://vendor.example/resource#private'],
            'duplicate existing query key' => ['https://vendor.example/resource?campaign=one&campaign=two'],
        ];
    }

    #[DataProvider('unsafeTargets')]
    public function test_external_targets_reject_unsafe_editor_urls_without_echoing_them(string $url): void
    {
        try {
            DeliveryInput::validated(DeliveryType::ExternalRedirect, [
                'url' => $url,
                'mode' => 'anonymous',
                'mappings' => [],
                'personal_data_acknowledged' => false,
            ]);
            $this->fail('Unsafe external targets must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringNotContainsString($url, $exception->getMessage());
            $this->assertStringNotContainsString('secret', $exception->getMessage());
            $this->assertArrayHasKey('delivery_config.url', $exception->errors());
        }
    }

    public function test_external_target_preserves_editor_query_and_unicode_path(): void
    {
        $url = 'https://vendor.example/prüfen?campaign=fr%C3%BChling';

        $input = DeliveryInput::validated(DeliveryType::ExternalRedirect, [
            'url' => $url,
            'mode' => 'anonymous',
            'mappings' => [],
            'personal_data_acknowledged' => false,
        ]);

        $this->assertSame($url, $input->config['url']);
    }

    public function test_access_redirect_uses_only_the_editor_target_and_never_a_visitor_target(): void
    {
        Queue::fake();
        $claim = Claim::factory()->create([
            'status' => ClaimStatus::Confirmed,
            'source_url' => 'https://site.example/offer?target=https%3A%2F%2Fattacker.example%2Fsteal',
        ]);
        $claim->offer->update([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/resource?from=editor',
                'mode' => 'anonymous',
                'mappings' => [],
                'personal_data_acknowledged' => false,
            ],
        ]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        $response = $this->get((string) $issued->url())
            ->assertRedirect('https://vendor.example/resource?from=editor');

        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        $this->assertStringNotContainsString('attacker.example', (string) $response->headers->get('Location'));
    }
}
