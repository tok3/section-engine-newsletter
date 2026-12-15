<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tok3\SectionEngineAudience\Actions\Claims\RequestClaim;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Jobs\DeliverClaim;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Mail\ConfirmSubscriptionMail;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Support\OfferFormContext;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ClaimRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->configurePrivateDisk();
    }

    private function configurePrivateDisk(): void
    {
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
    }

    /** @return array<string, array{string, string, bool, string, ?string, string}> */
    public static function decisions(): array
    {
        return [
            'unknown required' => ['list_required', 'unknown', true, 'pending', 'pending', 'claim'],
            'required confirmed' => ['list_required', 'confirmed', true, 'fulfilled', 'confirmed', 'direct'],
            'required pending' => ['list_required', 'pending', true, 'pending', 'pending', 'claim'],
            'required unsubscribed' => ['list_required', 'unsubscribed', true, 'pending', 'pending', 'claim'],
            'optional verified unchecked' => ['list_optional', 'verified', false, 'fulfilled', null, 'direct'],
            'optional verified checked' => ['list_optional', 'verified', true, 'fulfilled', 'pending', 'list'],
            'optional unverified checked' => ['list_optional', 'unverified', true, 'pending', 'pending', 'claim'],
            'no-list verified' => ['no_list', 'verified', false, 'fulfilled', null, 'direct'],
            'no-list unverified' => ['no_list', 'unverified', false, 'pending', null, 'claim'],
        ];
    }

    #[DataProvider('decisions')]
    public function test_request_decision_table(
        string $mode,
        string $contactState,
        bool $subscribeToList,
        string $claimStatus,
        ?string $subscriptionStatus,
        string $mailPath,
    ): void {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = $mode === ConsentMode::NoList->value
            ? Offer::factory()->withoutList()->create()
            : Offer::factory()->create(['consent_mode' => $mode]);
        $email = fake()->unique()->safeEmail();
        $contact = null;

        if ($contactState !== 'unknown') {
            $contact = Contact::factory()->create([
                'email' => $email,
                'verified_at' => in_array($contactState, ['verified'], true) ? now() : null,
            ]);
        }
        if (in_array($contactState, ['confirmed', 'pending', 'unsubscribed'], true)) {
            Subscription::factory()->create([
                'contact_id' => $contact->id,
                'list_id' => $offer->list_id,
                'status' => $contactState,
                'confirmed_at' => $contactState === 'confirmed' ? now()->subDay() : null,
                'unsubscribed_at' => $contactState === 'unsubscribed' ? now()->subHour() : null,
            ]);
        }

        $result = app(RequestClaim::class)->handle(
            $offer,
            new OfferRequestData($email, 'en', 42, 'https://example.org/source', 'video', $subscribeToList, 'I consent'),
            new RequestProof('2001:db8::71', 'Claim browser'),
        );

        $this->assertSame(ClaimStatus::from($claimStatus), $result->claim->fresh()->status);
        $actualSubscription = $result->claim->fresh()->subscription;
        if ($subscriptionStatus === null) {
            $this->assertNull($actualSubscription);
        } else {
            $this->assertSame(SubscriptionStatus::from($subscriptionStatus), $actualSubscription->status);
        }
        $this->assertSame($mailPath !== 'claim', $result->access !== null);
        Mail::assertQueued(ConfirmClaimMail::class, $mailPath === 'claim' ? 1 : 0);
        Mail::assertQueued(ConfirmSubscriptionMail::class, $mailPath === 'list' ? 1 : 0);
        Queue::assertPushed(DeliverClaim::class, $mailPath !== 'claim' ? 1 : 0);

        if ($contactState === 'confirmed') {
            $this->assertNotNull($result->claim->contact->fresh()->verified_at, 'Existing confirmed list proof verifies the contact.');
        }
    }

    public function test_public_response_is_identical_for_unknown_pending_and_direct_delivery_states(): void
    {
        Mail::fake();
        Queue::fake();
        config(['audience.queue' => 'sync', 'audience.rate_limits.per_ip' => 100, 'audience.rate_limits.per_email' => 100]);
        $offer = Offer::factory()->create(['key' => 'response-check']);
        $confirmed = Contact::factory()->create(['email' => 'confirmed@example.org', 'verified_at' => now()]);
        Subscription::factory()->create(['contact_id' => $confirmed->id, 'list_id' => $offer->list_id, 'status' => SubscriptionStatus::Confirmed, 'confirmed_at' => now()]);
        $context = app(OfferFormContext::class);
        $responses = [];

        foreach (['unknown@example.org', 'confirmed@example.org'] as $email) {
            $data = $context->create($offer, 'en', 'http://localhost/source', 42, 'video');
            $this->travel(4)->seconds();
            $responses[] = $this->postJson('/audience/claim/response-check', [
                'email' => $email,
                'context' => $context->encrypt($data),
                'consent' => '1',
                'website' => '',
            ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();
        }

        $this->assertSame($responses[0], $responses[1]);
    }

    public function test_required_consent_context_snapshots_text_and_custom_checkbox_label(): void
    {
        $list = NewsletterList::factory()->create([
            'consent_text' => ['de' => 'Ich möchte den Leitfaden per E-Mail erhalten.'],
        ]);
        $offer = Offer::factory()->create([
            'list_id' => $list->id,
            'copy' => ['de' => ['consent_label' => 'Ich fordere den Leitfaden verbindlich an.']],
        ]);

        $context = app(OfferFormContext::class)->create(
            $offer,
            'de',
            'https://example.org/leitfaden',
            42,
            'journal',
        );

        $this->assertSame(
            "Ich möchte den Leitfaden per E-Mail erhalten.\n\nIch fordere den Leitfaden verbindlich an.",
            $context['consent_snapshot'],
        );
    }
}
