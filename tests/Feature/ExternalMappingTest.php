<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ExternalMappingTest extends TestCase
{
    public function test_parameterized_redirect_maps_supported_values_with_rfc3986_encoding(): void
    {
        [$offer, $claim] = $this->offerAndClaim([
            ['parameter' => 'fixed', 'source' => 'fixed', 'value' => 'Grüße & Meer'],
            ['parameter' => 'contact', 'source' => 'contact_reference'],
            ['parameter' => 'offer', 'source' => 'offer_key'],
            ['parameter' => 'list', 'source' => 'list_key'],
            ['parameter' => 'source', 'source' => 'source_tag'],
            ['parameter' => 'claim', 'source' => 'claim_reference'],
        ]);

        $url = app(ExternalUrlBuilder::class)->build($offer, $claim);

        $this->assertSame(
            'https://vendor.example/resource?existing=keep&fixed=Gr%C3%BC%C3%9Fe%20%26%20Meer&contact=contact-public&offer=offer-key&list=list-key&source=LinkedIn.Paid&claim=claim-public',
            $url,
        );
    }

    public function test_anonymous_redirect_adds_nothing_even_when_mapping_data_is_present(): void
    {
        [$offer, $claim] = $this->offerAndClaim([
            ['parameter' => 'email', 'source' => 'email'],
            ['parameter' => 'visitor', 'source' => 'fixed', 'value' => 'ignored'],
        ], 'anonymous');

        $this->assertSame(
            'https://vendor.example/resource?existing=keep',
            app(ExternalUrlBuilder::class)->build($offer, $claim),
        );
    }

    /** @return array<string, array{array<int, array<string, string>>}> */
    public static function duplicateMappings(): array
    {
        return [
            'duplicate mapping key' => [[
                ['parameter' => 'campaign', 'source' => 'fixed', 'value' => 'one'],
                ['parameter' => 'campaign', 'source' => 'offer_key'],
            ]],
            'collision with editor query' => [[
                ['parameter' => 'existing', 'source' => 'fixed', 'value' => 'replace'],
            ]],
        ];
    }

    #[DataProvider('duplicateMappings')]
    public function test_mapping_keys_cannot_duplicate_or_override_editor_query(array $mappings): void
    {
        [$offer, $claim] = $this->offerAndClaim($mappings);

        $this->expectException(ValidationException::class);
        app(ExternalUrlBuilder::class)->build($offer, $claim);
    }

    /**
     * @param  array<int, array<string, string>>  $mappings
     * @return array{Offer, Claim}
     */
    private function offerAndClaim(array $mappings, string $mode = 'parameterized'): array
    {
        $list = NewsletterList::factory()->create(['key' => 'list-key']);
        $contact = Contact::factory()->create([
            'email' => 'real.person@example.org',
            'public_reference' => 'contact-public',
        ]);
        $offer = Offer::factory()->create([
            'list_id' => $list->id,
            'key' => 'offer-key',
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/resource?existing=keep',
                'mode' => $mode,
                'mappings' => $mappings,
                'personal_data_acknowledged' => false,
            ],
        ]);
        $claim = Claim::factory()->create([
            'contact_id' => $contact->id,
            'offer_id' => $offer->id,
            'offer_key_snapshot' => 'offer-key',
            'list_key_snapshot' => 'list-key',
            'source_tag' => 'LinkedIn.Paid',
            'fulfilment_key' => 'claim-public',
        ]);

        return [$offer->fresh(), $claim->fresh()];
    }
}
