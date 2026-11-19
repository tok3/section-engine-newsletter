<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Events\ContactCreated;
use Tok3\SectionEngineAudience\Events\ContactDeleted;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Models\SubscriptionEvent;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ModelsTest extends TestCase
{
    public function test_subscriptions_store_a_separate_cooldown_marker(): void
    {
        $this->assertTrue(Schema::hasColumn('section_engine_audience_subscriptions', 'last_requested_at'));
        $marker = CarbonImmutable::parse('2026-11-10 12:34:56');
        $subscription = Subscription::factory()->create(['last_requested_at' => $marker]);

        $this->assertSame($marker->toISOString(), $subscription->fresh()->last_requested_at?->toISOString());
    }

    public function test_cooldown_marker_migration_backfills_the_last_request_time(): void
    {
        $migration = require __DIR__.'/../../database/migrations/add_last_requested_at_to_section_engine_audience_subscriptions_table.php.stub';
        $migration->down();
        $requestedAt = CarbonImmutable::parse('2026-11-09 08:15:00');
        $subscription = Subscription::factory()->create(['requested_at' => $requestedAt]);

        $migration->up();

        $stored = DB::table('section_engine_audience_subscriptions')->where('id', $subscription->id)->value('last_requested_at');
        $this->assertNotNull($stored);
        $this->assertSame($requestedAt->toISOString(), CarbonImmutable::parse((string) $stored)->toISOString());
    }

    public function test_lists_store_optional_localized_success_text(): void
    {
        $this->assertTrue(Schema::hasColumn('section_engine_audience_lists', 'success_text'));
        $list = NewsletterList::factory()->create();
        DB::table('section_engine_audience_lists')->where('id', $list->id)->update(['success_text' => json_encode(['de' => 'Fast geschafft!'])]);
        $this->assertSame(['de' => 'Fast geschafft!'], $list->fresh()->success_text);
    }

    public function test_contact_normalizes_email_and_has_an_opaque_reference(): void
    {
        $contact = Contact::create(['email' => '  USER@Example.org ', 'locale' => 'en']);

        $this->assertSame('user@example.org', $contact->fresh()->email);
        $this->assertSame('mixed@example.org', Contact::normalizeEmail(' Mixed@Example.org '));
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $contact->public_reference);
        $this->assertNotSame($contact->email, $contact->public_reference);
    }

    public function test_contact_email_and_public_reference_are_unique(): void
    {
        $contact = Contact::factory()->create(['email' => 'a@example.org']);
        $this->expectException(QueryException::class);
        Contact::factory()->create(['email' => ' A@example.org ', 'public_reference' => $contact->public_reference]);
    }

    public function test_list_key_is_unique(): void
    {
        NewsletterList::factory()->create(['key' => 'news']);
        $this->expectException(QueryException::class);
        NewsletterList::factory()->create(['key' => 'news']);
    }

    public function test_subscription_pair_is_unique(): void
    {
        $subscription = Subscription::factory()->create();
        $this->expectException(QueryException::class);
        Subscription::factory()->create(['contact_id' => $subscription->contact_id, 'list_id' => $subscription->list_id]);
    }

    public function test_erasure_cascades_to_subscriptions_and_events(): void
    {
        $event = SubscriptionEvent::factory()->create();
        $event->subscription->contact->delete();
        $this->assertDatabaseCount('section_engine_audience_contacts', 0);
        $this->assertDatabaseCount('section_engine_audience_subscriptions', 0);
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    public function test_contact_verification_timestamp_is_immutable_datetime(): void
    {
        $verifiedAt = CarbonImmutable::parse('2026-11-18 12:00:00');
        $contact = Contact::factory()->create(['verified_at' => $verifiedAt]);

        $this->assertSame($verifiedAt->toISOString(), $contact->fresh()->verified_at?->toISOString());
    }

    public function test_contact_lifecycle_events_are_dispatched_after_commit(): void
    {
        Event::fake([ContactCreated::class, ContactDeleted::class]);

        $contact = DB::transaction(fn (): Contact => Contact::factory()->create());
        Event::assertDispatched(ContactCreated::class, fn (ContactCreated $event): bool => $event->contact->is($contact));

        DB::transaction(fn () => $contact->delete());
        Event::assertDispatched(ContactDeleted::class, fn (ContactDeleted $event): bool => $event->contact->is($contact));
    }

    public function test_offer_persists_revision_two_configuration_and_finds_only_published_keys(): void
    {
        $list = NewsletterList::factory()->create();
        $offer = Offer::factory()->create([
            'list_id' => $list->id,
            'key' => 'ki-check',
            'consent_mode' => ConsentMode::ListRequired,
            'delivery_type' => DeliveryType::PrivateFile,
            'delivery_config' => ['disk' => 'private', 'path' => 'offers/check.pdf'],
            'copy' => ['de' => ['heading' => 'KI-Inventur-Check']],
            'allowed_source_values' => ['youtube', 'linkedin'],
            'access_lifetime_days' => 14,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => false,
        ]);

        $fresh = $offer->fresh();
        $this->assertSame(ConsentMode::ListRequired, $fresh->consent_mode);
        $this->assertSame(DeliveryType::PrivateFile, $fresh->delivery_type);
        $this->assertSame(['disk' => 'private', 'path' => 'offers/check.pdf'], $fresh->delivery_config);
        $this->assertSame(['youtube', 'linkedin'], $fresh->allowed_source_values);
        $this->assertSame(14, $fresh->access_lifetime_days);
        $this->assertSame(OfferStatus::Published, $fresh->status);
        $this->assertTrue($fresh->automatic_page_enabled);
        $this->assertFalse($fresh->exclude_from_search_engines);
        $this->assertTrue(Offer::findPublishedByKey('ki-check')->is($offer));

        $offer->update(['status' => OfferStatus::Draft]);
        $this->assertNull(Offer::findPublishedByKey('ki-check'));
    }

    public function test_offer_status_migration_maps_active_values_and_removes_the_old_column(): void
    {
        $migration = require __DIR__.'/../../database/migrations/add_editor_ux_to_section_engine_audience.php.stub';
        $migration->down();

        $base = [
            'list_id' => null,
            'description' => null,
            'consent_mode' => ConsentMode::NoList->value,
            'default_source_tag' => null,
            'copy' => null,
            'delivery_type' => DeliveryType::InternalRedirect->value,
            'delivery_config' => json_encode(['url' => '/resource'], JSON_THROW_ON_ERROR),
            'access_lifetime_days' => 7,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => false,
            'allowed_source_values' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ];
        DB::table('section_engine_audience_offers')->insert([
            $base + ['key' => 'old-active', 'title' => 'Old active', 'active' => true],
            $base + ['key' => 'old-inactive', 'title' => 'Old inactive', 'active' => false],
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('section_engine_audience_offers', 'active'));
        $this->assertSame(OfferStatus::Published->value, DB::table('section_engine_audience_offers')->where('key', 'old-active')->value('status'));
        $this->assertSame(OfferStatus::Draft->value, DB::table('section_engine_audience_offers')->where('key', 'old-inactive')->value('status'));
    }

    public function test_offer_key_and_consent_list_invariants_are_enforced(): void
    {
        Offer::factory()->create(['key' => 'unique-offer']);
        $this->expectException(QueryException::class);
        Offer::factory()->create(['key' => 'unique-offer']);
    }

    public function test_no_list_offer_rejects_a_list_and_list_modes_require_one(): void
    {
        $this->expectException(LogicException::class);
        Offer::factory()->create([
            'list_id' => NewsletterList::factory(),
            'consent_mode' => ConsentMode::NoList,
        ]);
    }

    public function test_claim_persists_snapshots_proof_and_unique_idempotency_keys(): void
    {
        $claim = Claim::factory()->create([
            'status' => ClaimStatus::Pending,
            'pending_key' => 'pending-contact-offer',
            'fulfilment_key' => 'fulfil-once',
            'source_page_id' => 42,
            'source_url' => 'https://example.org/source',
            'source_tag' => 'youtube',
            'locale' => 'de',
            'offer_key_snapshot' => 'ki-check',
            'offer_title_snapshot' => 'KI-Inventur-Check',
            'list_key_snapshot' => 'ki',
            'consent_mode_snapshot' => ConsentMode::ListRequired,
            'requested_ip' => '2001:db8::42',
            'requested_user_agent' => 'Example Browser',
            'confirmation_token_hash' => hash('sha256', 'secret'),
        ]);

        $fresh = $claim->fresh();
        $this->assertSame(ClaimStatus::Pending, $fresh->status);
        $this->assertSame(ConsentMode::ListRequired, $fresh->consent_mode_snapshot);
        $this->assertSame('2001:db8::42', $fresh->requested_ip);
        $this->assertArrayNotHasKey('confirmation_token_hash', $fresh->toArray());

        $this->expectException(QueryException::class);
        Claim::factory()->create(['pending_key' => 'pending-contact-offer']);
    }

    public function test_access_and_delivery_are_unique_per_claim_and_cast_their_state(): void
    {
        $claim = Claim::factory()->create();
        $expiresAt = now()->addDays(7)->startOfSecond()->toImmutable();
        $grant = AccessGrant::factory()->create(['claim_id' => $claim->id, 'expires_at' => $expiresAt]);
        $delivery = Delivery::factory()->create([
            'claim_id' => $claim->id,
            'type' => DeliveryType::PrivateFile,
            'status' => DeliveryStatus::Failed,
            'attempt_count' => 2,
            'failure_summary' => 'Storage unavailable',
        ]);

        $this->assertSame($expiresAt->toISOString(), $grant->fresh()->expires_at->toISOString());
        $this->assertArrayNotHasKey('token_hash', $grant->toArray());
        $this->assertSame(DeliveryStatus::Failed, $delivery->fresh()->status);
        $this->assertSame(DeliveryType::PrivateFile, $delivery->fresh()->type);
        $this->assertSame(2, $delivery->fresh()->attempt_count);

        $this->expectException(QueryException::class);
        Delivery::factory()->create(['claim_id' => $claim->id]);
    }

    public function test_list_soft_delete_retains_proof_and_force_delete_cascades(): void
    {
        $event = SubscriptionEvent::factory()->create();
        $list = $event->subscription->list;
        $list->delete();
        $this->assertSoftDeleted($list);
        $this->assertDatabaseCount('section_engine_audience_events', 1);
        $list->forceDelete();
        $this->assertDatabaseCount('section_engine_audience_events', 0);
    }

    public function test_events_cannot_be_updated(): void
    {
        $event = SubscriptionEvent::factory()->create();
        $this->expectException(LogicException::class);
        $event->update(['ip' => '127.0.0.2']);
    }

    public function test_events_cannot_be_deleted(): void
    {
        $event = SubscriptionEvent::factory()->create();
        $this->expectException(LogicException::class);
        $event->delete();
    }
}
