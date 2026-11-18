<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferValidationTest extends TestCase
{
    public function test_private_files_require_the_configured_non_public_disk(): void
    {
        config([
            'audience.private_disk' => 'public-offers',
            'filesystems.disks.public-offers' => ['driver' => 'local', 'root' => sys_get_temp_dir(), 'visibility' => 'public'],
        ]);

        $this->expectException(ValidationException::class);
        DeliveryInput::validated(DeliveryType::PrivateFile, ['disk' => 'public-offers', 'path' => 'offers/check.pdf']);
    }

    public function test_private_files_accept_only_the_matching_private_disk_and_a_path(): void
    {
        config([
            'audience.private_disk' => 'offer-private',
            'filesystems.disks.offer-private' => ['driver' => 'local', 'root' => sys_get_temp_dir().'/audience-private'],
        ]);

        $input = DeliveryInput::validated(DeliveryType::PrivateFile, ['disk' => 'offer-private', 'path' => 'offers/check.pdf']);

        $this->assertSame('offer-private', $input->config['disk']);
        $this->assertSame('offers/check.pdf', $input->config['path']);
    }

    public function test_internal_destinations_must_be_relative_or_same_site_and_are_declared_unprotected(): void
    {
        config(['app.url' => 'https://site.example']);
        app()->setLocale('de');

        $relative = DeliveryInput::validated(DeliveryType::InternalRedirect, ['url' => '/wissen/check']);
        $absolute = DeliveryInput::validated(DeliveryType::InternalRedirect, ['url' => 'https://site.example/wissen/check']);

        $this->assertSame('/wissen/check', $relative->config['url']);
        $this->assertSame('https://site.example/wissen/check', $absolute->config['url']);
        $this->assertSame('Das Ziel selbst ist nicht zugriffsgeschützt.', OfferResource::internalDestinationWarning());
    }

    public function test_internal_destination_rejects_an_external_host(): void
    {
        config(['app.url' => 'https://site.example']);

        $this->expectException(ValidationException::class);
        DeliveryInput::validated(DeliveryType::InternalRedirect, ['url' => 'https://other.example/wissen/check']);
    }

    public function test_offer_requires_a_list_for_list_modes_and_forbids_it_for_no_list(): void
    {
        $list = NewsletterList::factory()->create();

        foreach ([ConsentMode::ListRequired, ConsentMode::ListOptional] as $mode) {
            $offer = Offer::factory()->create(['list_id' => $list->id, 'consent_mode' => $mode]);
            $this->assertSame($list->id, $offer->list_id);
        }

        $offer = Offer::factory()->withoutList()->create();
        $this->assertSame(ConsentMode::NoList, $offer->consent_mode);
        $this->assertNull($offer->list_id);
    }
}
