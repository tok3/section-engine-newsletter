<?php

namespace Tok3\SectionEngineAudience\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Models\NewsletterList;

/** @extends Factory<ExternalEmbed> */
class ExternalEmbedFactory extends Factory
{
    protected $model = ExternalEmbed::class;

    public function definition(): array
    {
        return [
            'list_id' => NewsletterList::factory(),
            'key' => fake()->unique()->slug(2),
            'name' => 'External newsletter form',
            'allowed_origins' => ['https://partner.example'],
            'locale' => 'en',
            'return_url' => 'https://partner.example/',
            'active' => true,
        ];
    }
}
