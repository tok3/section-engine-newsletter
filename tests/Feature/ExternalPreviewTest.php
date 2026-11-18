<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Forms\Components\Placeholder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\CreateOffer;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Mail\OfferPreviewMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Services\SendOfferTestMail;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class ExternalPreviewTest extends AdminTestCase
{
    public function test_preview_uses_only_synthetic_identity_values_and_never_reads_contacts_or_claims(): void
    {
        config(['audience.allow_personal_data_in_urls' => true]);
        $offer = $this->externalOffer();
        $contact = Contact::factory()->create(['email' => 'real.person@example.org', 'public_reference' => 'real-contact-reference']);
        Claim::factory()->create(['offer_id' => $offer->id, 'contact_id' => $contact->id, 'fulfilment_key' => 'real-claim-reference']);
        $identityQueries = [];
        DB::listen(function ($query) use (&$identityQueries): void {
            if (str_contains($query->sql, 'section_engine_audience_contacts') || str_contains($query->sql, 'section_engine_audience_claims')) {
                $identityQueries[] = $query->sql;
            }
        });

        $preview = app(ExternalUrlBuilder::class)->preview($offer->fresh());

        $this->assertSame([], $identityQueries);
        $this->assertStringContainsString('contact=contact_test_01HZX4YJ9Q', $preview);
        $this->assertStringContainsString('claim=claim_test_01HZX4YJ9Q', $preview);
        $this->assertStringContainsString('email=synthetic%40example.test', $preview);
        $this->assertStringNotContainsString('real.person', $preview);
        $this->assertStringNotContainsString('real-contact-reference', $preview);
        $this->assertStringNotContainsString('real-claim-reference', $preview);
    }

    public function test_external_test_mail_uses_synthetic_preview_url(): void
    {
        Mail::fake();
        config(['audience.allow_personal_data_in_urls' => true]);
        $offer = $this->externalOffer();
        Contact::factory()->create(['email' => 'stored.person@example.org']);

        app(SendOfferTestMail::class)->handle($offer, 'editor@example.org', 'en');

        Mail::assertSent(OfferPreviewMail::class, function (OfferPreviewMail $mail): bool {
            $mail->assertTo('editor@example.org');

            return str_contains($mail->syntheticAccessUrl, 'email=synthetic%40example.test')
                && ! str_contains($mail->syntheticAccessUrl, 'stored.person');
        });
    }

    public function test_synthetic_preview_remains_available_when_runtime_personal_data_is_disabled(): void
    {
        config(['audience.allow_personal_data_in_urls' => false]);
        $offer = $this->externalOffer();

        $preview = app(ExternalUrlBuilder::class)->preview($offer);

        $this->assertStringContainsString('email=synthetic%40example.test', $preview);
        $this->assertStringNotContainsString('real.person', $preview);
    }

    public function test_create_preview_uses_current_unsaved_form_state(): void
    {
        Livewire::test(CreateOffer::class)
            ->fillForm([
                'key' => 'unsaved-offer',
                'delivery_type' => DeliveryType::ExternalRedirect->value,
                'delivery_config' => [
                    'external_url' => 'https://vendor.example/new-target',
                    'mode' => 'parameterized',
                    'mappings' => [['parameter' => 'offer', 'source' => 'offer_key']],
                ],
            ])
            ->assertSchemaComponentExists('external_preview', checkComponentUsing: fn (Placeholder $component): bool => $component->getContent() === 'https://vendor.example/new-target?offer=unsaved-offer');
    }

    public function test_edit_preview_reacts_to_unsaved_target_and_mapping_changes(): void
    {
        $offer = $this->externalOffer();

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->fillForm([
                'delivery_config.external_url' => 'https://vendor.example/changed',
                'delivery_config.mode' => 'parameterized',
                'delivery_config.mappings' => [['parameter' => 'source', 'source' => 'source_tag']],
            ])
            ->assertSchemaComponentExists('external_preview', checkComponentUsing: fn (Placeholder $component): bool => $component->getContent() === 'https://vendor.example/changed?source=source_test');
    }

    private function externalOffer(): Offer
    {
        return Offer::factory()->create([
            'key' => 'preview-offer',
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/resource',
                'mode' => 'parameterized',
                'mappings' => [
                    ['parameter' => 'contact', 'source' => 'contact_reference'],
                    ['parameter' => 'claim', 'source' => 'claim_reference'],
                    ['parameter' => 'email', 'source' => 'email'],
                ],
                'personal_data_acknowledged' => true,
            ],
        ]);
    }
}
