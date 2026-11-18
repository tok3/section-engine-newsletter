<?php

namespace Tok3\SectionEngineAudience\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return ['contact_id' => Contact::factory(), 'list_id' => NewsletterList::factory(), 'status' => 'pending', 'source_locale' => 'en', 'consent_text_snapshot' => 'I consent', 'consent_hash' => hash('sha256', 'I consent'), 'requested_at' => now()];
    }
}
