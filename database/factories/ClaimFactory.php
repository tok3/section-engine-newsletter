<?php

namespace Tok3\SectionEngineAudience\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Offer;

/** @extends Factory<Claim> */
class ClaimFactory extends Factory
{
    protected $model = Claim::class;

    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'offer_id' => Offer::factory(),
            'subscription_id' => null,
            'status' => ClaimStatus::Pending,
            'pending_key' => hash('sha256', Str::random(40)),
            'source_page_id' => null,
            'source_url' => 'https://example.org/source',
            'locale' => 'en',
            'source_tag' => null,
            'offer_key_snapshot' => 'example-offer',
            'offer_title_snapshot' => 'Example offer',
            'list_key_snapshot' => 'example-list',
            'consent_mode_snapshot' => ConsentMode::ListRequired,
            'confirmation_token_hash' => hash('sha256', Str::random(64)),
            'confirmation_expires_at' => now()->addHours(48),
            'requested_at' => now(),
            'requested_ip' => '2001:db8::42',
            'requested_user_agent' => 'Audience Test Browser',
            'fulfilment_key' => null,
        ];
    }
}
