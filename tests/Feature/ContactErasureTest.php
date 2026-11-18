<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tok3\SectionEngineAudience\Actions\Contacts\EraseContact;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Models\SubscriptionEvent;
use Tok3\SectionEngineAudience\Models\Suppression;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ContactErasureTest extends TestCase
{
    public function test_default_erasure_deletes_everything_without_a_suppression_record(): void
    {
        config(['audience.retain_suppression_hashes' => false]);
        $event = SubscriptionEvent::factory()->create();
        $contact = $event->subscription->contact;
        $claim = Claim::factory()->create(['contact_id' => $contact->id]);
        $claim->events()->create(['type' => 'requested', 'ip' => '2001:db8::90', 'user_agent' => 'Erase proof browser']);
        AccessGrant::factory()->create(['claim_id' => $claim->id]);
        Delivery::factory()->create(['claim_id' => $claim->id]);

        app(EraseContact::class)->handle($contact);

        $this->assertDatabaseCount('section_engine_audience_contacts', 0);
        $this->assertDatabaseCount('section_engine_audience_subscriptions', 0);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
        $this->assertDatabaseCount('section_engine_audience_claims', 0);
        $this->assertDatabaseCount('section_engine_audience_claim_events', 0);
        $this->assertDatabaseCount('section_engine_audience_access_grants', 0);
        $this->assertDatabaseCount('section_engine_audience_deliveries', 0);
        $this->assertDatabaseCount('section_engine_audience_suppressions', 0);
    }

    public function test_opt_in_suppression_retains_only_a_keyed_email_hash(): void
    {
        config(['audience.retain_suppression_hashes' => true]);
        $contact = Contact::factory()->create(['email' => ' Suppress@Example.org ']);

        app(EraseContact::class)->handle($contact);

        $suppression = Suppression::query()->sole();
        $this->assertSame(hash_hmac('sha256', 'suppress@example.org', (string) config('app.key')), $suppression->email_hash);
        $this->assertSame(['email_hash'], Schema::getColumnListing('section_engine_audience_suppressions'));
        $this->assertStringNotContainsString('suppress@example.org', json_encode($suppression->getAttributes(), JSON_THROW_ON_ERROR));
    }

    public function test_erasure_does_not_remove_other_contacts_or_the_shared_offer(): void
    {
        $target = Claim::factory()->create();
        $other = Claim::factory()->create(['offer_id' => $target->offer_id]);
        Subscription::factory()->create(['contact_id' => $target->contact_id]);

        app(EraseContact::class)->handle($target->contact);

        $this->assertDatabaseMissing('section_engine_audience_contacts', ['id' => $target->contact_id]);
        $this->assertDatabaseHas('section_engine_audience_contacts', ['id' => $other->contact_id]);
        $this->assertDatabaseHas('section_engine_audience_offers', ['id' => $target->offer_id]);
    }
}
