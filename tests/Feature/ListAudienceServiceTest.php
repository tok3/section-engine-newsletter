<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tok3\SectionEngineAudience\Contracts\ListMembershipReader;
use Tok3\SectionEngineAudience\Data\ListMembership;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\ListAudience;
use Tok3\SectionEngineAudience\Services\UnsubscribeUrlGenerator;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ListAudienceServiceTest extends TestCase
{
    public function test_confirmed_returns_stable_membership_fields_and_excludes_other_statuses_and_lists(): void
    {
        $list = NewsletterList::factory()->create(['key' => 'weekly']);
        $otherList = NewsletterList::factory()->create();
        $contact = Contact::factory()->create([
            'email' => 'member@example.org',
            'locale' => 'de',
            'public_reference' => '01HZX4YJ9Q0000000000000000',
        ]);
        $subscription = Subscription::factory()->create([
            'contact_id' => $contact->id,
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'tag' => 'launch',
            'source_page_id' => 42,
            'source_url' => 'https://site.example/weekly',
            'source_locale' => 'de',
            'requested_at' => CarbonImmutable::parse('2026-10-01T08:15:00+00:00'),
            'confirmed_at' => CarbonImmutable::parse('2026-10-01T08:20:00+00:00'),
        ]);
        $requested = $subscription->events()->create(['type' => 'requested', 'created_at' => '2026-10-01 08:15:00']);
        $confirmed = $subscription->events()->create(['type' => 'confirmed', 'created_at' => '2026-10-01 08:20:00']);
        Subscription::factory()->create(['list_id' => $list->id, 'status' => SubscriptionStatus::Pending]);
        Subscription::factory()->create(['list_id' => $list->id, 'status' => SubscriptionStatus::Unsubscribed]);
        Subscription::factory()->create(['list_id' => $otherList->id, 'status' => SubscriptionStatus::Confirmed]);

        $reader = app(ListMembershipReader::class);
        $members = iterator_to_array($reader->confirmed($list));

        $this->assertInstanceOf(ListAudience::class, $reader);
        $this->assertCount(1, $members);
        $member = $members[0];
        $this->assertInstanceOf(ListMembership::class, $member);
        $this->assertSame('member@example.org', $member->email);
        $this->assertSame(SubscriptionStatus::Confirmed, $member->status);
        $this->assertSame('2026-10-01T08:15:00+00:00', $member->requestedAt->toIso8601String());
        $this->assertSame('2026-10-01T08:20:00+00:00', $member->confirmedAt?->toIso8601String());
        $this->assertNull($member->unsubscribedAt);
        $this->assertSame('launch', $member->sourceTag);
        $this->assertSame(42, $member->sourcePageId);
        $this->assertSame('https://site.example/weekly', $member->sourceUrl);
        $this->assertSame('de', $member->locale);
        $this->assertSame('01HZX4YJ9Q0000000000000000', $member->contactReference);
        $this->assertSame('subscription:'.$subscription->id, $member->subscriptionReference);
        $this->assertSame(['event:'.$requested->id, 'event:'.$confirmed->id], $member->proofReferences);
        $this->assertTrue(URL::hasValidSignature(Request::create($member->unsubscribeUrl)));
    }

    public function test_confirmed_before_is_inclusive_and_erased_contacts_are_absent(): void
    {
        $list = NewsletterList::factory()->create();
        $before = Subscription::factory()->create([
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'confirmed_at' => '2026-10-01 09:59:59',
        ]);
        $atCutoff = Subscription::factory()->create([
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'confirmed_at' => '2026-10-01 10:00:00',
        ]);
        Subscription::factory()->create([
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'confirmed_at' => '2026-10-01 10:00:01',
        ]);
        $erased = Subscription::factory()->create([
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'confirmed_at' => '2026-10-01 09:00:00',
        ]);
        $erased->contact->delete();

        $members = iterator_to_array(app(ListAudience::class)->confirmed(
            $list,
            CarbonImmutable::parse('2026-10-01T12:00:00+02:00'),
        ));

        $this->assertEqualsCanonicalizing(
            [$before->contact->email, $atCutoff->contact->email],
            array_column($members, 'email'),
        );
    }

    public function test_confirmed_iteration_uses_bounded_database_chunks(): void
    {
        $list = NewsletterList::factory()->create();
        Contact::factory()->count(205)->create()->each(fn (Contact $contact) => Subscription::factory()->create([
            'contact_id' => $contact->id,
            'list_id' => $list->id,
            'status' => SubscriptionStatus::Confirmed,
            'confirmed_at' => now(),
        ]));
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'section_engine_audience_subscriptions')) {
                $queries[] = $query->sql;
            }
        });

        $members = app(ListAudience::class)->confirmed($list);
        $first = $members instanceof \Generator ? $members->current() : null;

        $this->assertInstanceOf(ListMembership::class, $first);
        $this->assertNotEmpty($queries);
        $this->assertStringContainsString('limit 200', mb_strtolower($queries[0]));
    }

    public function test_unsubscribe_url_generator_returns_a_signed_human_confirmation_url(): void
    {
        $subscription = Subscription::factory()->create();

        $url = app(UnsubscribeUrlGenerator::class)->for($subscription);

        $this->assertStringContainsString('/audience/unsubscribe/'.$subscription->id, $url);
        $this->assertTrue(URL::hasValidSignature(Request::create($url)));
    }
}
