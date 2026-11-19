<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\DeriveOfferDraft;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferDraftDerivationTest extends TestCase
{
    public function test_private_file_and_selected_list_derive_the_domain_configuration(): void
    {
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
        $list = NewsletterList::factory()->create();

        $data = app(DeriveOfferDraft::class)->handle([
            'title' => 'KI Inventur Check',
            'resource_kind' => 'file',
            'resource_file' => 'offers/check.pdf',
            'audience_list' => (string) $list->id,
        ]);

        $this->assertSame('ki-inventur-check', $data['key']);
        $this->assertSame(OfferStatus::Draft, $data['status']);
        $this->assertSame($list->id, $data['list_id']);
        $this->assertSame(ConsentMode::ListRequired, $data['consent_mode']);
        $this->assertSame(DeliveryType::PrivateFile, $data['delivery_type']);
        $this->assertSame(['disk' => 'private', 'path' => 'offers/check.pdf'], $data['delivery_config']);
        $this->assertSame(7, $data['access_lifetime_days']);
    }

    public function test_same_domain_link_is_internal_and_foreign_https_link_is_anonymous_external(): void
    {
        config(['app.url' => 'https://www.example.org']);

        $internal = app(DeriveOfferDraft::class)->handle([
            'title' => 'Interne Seite',
            'resource_kind' => 'link',
            'resource_url' => 'https://www.example.org/wissen/video',
            'audience_list' => 'none',
        ]);
        $external = app(DeriveOfferDraft::class)->handle([
            'title' => 'Externes Video',
            'resource_kind' => 'link',
            'resource_url' => 'https://video.example/watch',
            'audience_list' => 'none',
        ]);

        $this->assertSame(DeliveryType::InternalRedirect, $internal['delivery_type']);
        $this->assertSame(['url' => 'https://www.example.org/wissen/video'], $internal['delivery_config']);
        $this->assertSame(DeliveryType::ExternalRedirect, $external['delivery_type']);
        $this->assertSame(['url' => 'https://video.example/watch', 'mode' => 'anonymous', 'mappings' => [], 'personal_data_acknowledged' => false], $external['delivery_config']);
    }

    public function test_keys_are_suffixed_and_foreign_http_links_are_rejected(): void
    {
        Offer::factory()->create(['key' => 'guide']);
        $data = app(DeriveOfferDraft::class)->handle([
            'title' => 'Guide',
            'resource_kind' => 'link',
            'resource_url' => '/guide',
            'audience_list' => 'none',
        ]);
        $this->assertSame('guide-2', $data['key']);

        $this->expectException(ValidationException::class);
        app(DeriveOfferDraft::class)->handle([
            'title' => 'Unsafe',
            'resource_kind' => 'link',
            'resource_url' => 'http://foreign.example/video',
            'audience_list' => 'none',
        ]);
    }
}
