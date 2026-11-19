<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Tok3\SectionEngineAudience\Actions\Offers\DuplicateOffer;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferDuplicationTest extends TestCase
{
    public function test_new_episode_copies_series_settings_but_uses_a_new_title_key_and_delivery(): void
    {
        $source = Offer::factory()->create([
            'key' => 'folge-1',
            'title' => 'Folge 1',
            'description' => 'Serienbeschreibung',
            'consent_mode' => ConsentMode::ListRequired,
            'copy' => ['de' => ['heading' => 'Download']],
            'default_source_tag' => 'youtube',
            'allowed_source_values' => ['youtube', 'linkedin'],
            'access_lifetime_days' => 14,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => true,
        ]);

        $duplicate = app(DuplicateOffer::class)->handle(
            $source,
            'Folge 2',
            new DeliveryInput(DeliveryType::PrivateFile, ['disk' => 'private', 'path' => 'offers/folge-2.pdf']),
        );

        $this->assertSame('Folge 2', $duplicate->title);
        $this->assertSame('folge-2', $duplicate->key);
        $this->assertNotSame($source->id, $duplicate->id);
        $this->assertSame($source->list_id, $duplicate->list_id);
        $this->assertSame($source->consent_mode, $duplicate->consent_mode);
        $this->assertSame($source->copy, $duplicate->copy);
        $this->assertSame($source->default_source_tag, $duplicate->default_source_tag);
        $this->assertSame($source->allowed_source_values, $duplicate->allowed_source_values);
        $this->assertSame($source->access_lifetime_days, $duplicate->access_lifetime_days);
        $this->assertSame(OfferStatus::Draft, $duplicate->status);
        $this->assertTrue($duplicate->automatic_page_enabled);
        $this->assertTrue($duplicate->exclude_from_search_engines);
        $this->assertSame(DeliveryType::PrivateFile, $duplicate->delivery_type);
        $this->assertSame(['disk' => 'private', 'path' => 'offers/folge-2.pdf'], $duplicate->delivery_config);
    }

    public function test_duplicate_generates_a_unique_suffix_when_the_slug_exists(): void
    {
        Offer::factory()->create(['key' => 'folge-2']);
        $source = Offer::factory()->create(['key' => 'folge-1']);

        $duplicate = app(DuplicateOffer::class)->handle(
            $source,
            'Folge 2',
            new DeliveryInput(DeliveryType::InternalRedirect, ['url' => '/wissen/folge-2']),
        );

        $this->assertSame('folge-2-2', $duplicate->key);
    }
}
