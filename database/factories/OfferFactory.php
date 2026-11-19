<?php

namespace Tok3\SectionEngineAudience\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;

/** @extends Factory<Offer> */
class OfferFactory extends Factory
{
    protected $model = Offer::class;

    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'list_id' => NewsletterList::factory(),
            'key' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'title' => $title,
            'consent_mode' => ConsentMode::ListRequired,
            'default_source_tag' => null,
            'status' => OfferStatus::Published,
            'copy' => null,
            'delivery_type' => DeliveryType::PrivateFile,
            'delivery_config' => ['disk' => 'private', 'path' => 'offers/example.pdf'],
            'access_lifetime_days' => 7,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => false,
            'allowed_source_values' => null,
        ];
    }

    public function withoutList(): static
    {
        return $this->state(fn (): array => ['list_id' => null, 'consent_mode' => ConsentMode::NoList]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => OfferStatus::Draft]);
    }
}
