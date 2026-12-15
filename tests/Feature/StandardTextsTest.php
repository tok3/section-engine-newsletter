<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Facades\Filament;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Filament\Pages\StandardTexts;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferMail;
use Tok3\SectionEngineAudience\Models\AudienceSettings;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;
use Tok3\SectionEngineAudience\Support\MailBranding;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class StandardTextsTest extends AdminTestCase
{
    public function test_resolver_layers_neutral_package_defaults_saved_defaults_and_offer_overrides(): void
    {
        AudienceSettings::query()->create([
            'id' => 1,
            'offer_copy' => ['de' => [
                'intro' => 'Zentrale Einleitung für {Titel}.',
                'confirmation_subject' => '{Titel} jetzt bestätigen',
                'cta' => '',
            ]],
        ]);
        $offer = Offer::factory()->create([
            'title' => 'KI-Inventur',
            'copy' => ['de' => ['heading' => 'Nicht verwenden', 'cta' => 'Check anfordern', 'intro' => '']],
        ]);

        $copy = app(OfferTextResolver::class)->forOffer($offer, 'de');

        $this->assertSame('KI-Inventur', $copy['heading']);
        $this->assertSame('Zentrale Einleitung für KI-Inventur.', $copy['intro']);
        $this->assertSame('Check anfordern', $copy['cta']);
        $this->assertSame('KI-Inventur jetzt bestätigen', $copy['confirmation_subject']);
        $this->assertSame('Vielen Dank!', $copy['download_title']);
        $this->assertSame('Download starten', __('section-engine-audience::offers.defaults.download_button', [], 'de'));
    }

    public function test_standard_texts_page_is_registered_authorized_and_persists_localized_copy_and_branding(): void
    {
        $this->assertContains(StandardTexts::class, Filament::getCurrentPanel()->getPages());
        $this->assertTrue(StandardTexts::canAccess());

        Livewire::test(StandardTexts::class)
            ->assertSchemaComponentExists('standard-offer-page-de', null, fn ($component): bool => $component instanceof Fieldset)
            ->assertSchemaComponentExists('standard-emails-de', null, fn ($component): bool => $component instanceof Fieldset)
            ->assertSchemaComponentExists('standard-download-de', null, fn ($component): bool => $component instanceof Fieldset)
            ->assertFormFieldExists('offer_copy.de.intro')
            ->assertFormFieldExists('offer_copy.de.consent_label')
            ->assertFormFieldExists('offer_copy.de.result_text')
            ->assertFormFieldExists('offer_copy.de.confirmation_subject')
            ->assertFormFieldExists('offer_copy.en.delivery_intro')
            ->assertFormFieldExists('mail_logo_path')
            ->assertSchemaComponentExists('standard-texts-preview')
            ->fillForm([
                'offer_copy.de.intro' => 'Neue zentrale Einleitung',
                'offer_copy.de.cta' => 'Jetzt laden',
                'offer_copy.de.consent_label' => 'Ich fordere dieses Angebot verbindlich an.',
                'mail_brand_name' => 'Beispielmarke',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = AudienceSettings::query()->sole();
        $this->assertSame('Neue zentrale Einleitung', $settings->offer_copy['de']['intro']);
        $this->assertSame('Jetzt laden', $settings->offer_copy['de']['cta']);
        $this->assertSame('Ich fordere dieses Angebot verbindlich an.', $settings->offer_copy['de']['consent_label']);
        $this->assertSame('Beispielmarke', $settings->mail_brand_name);

        auth()->logout();
        $this->assertFalse(StandardTexts::canAccess());
    }

    public function test_public_page_confirmation_delivery_and_download_use_saved_standard_texts(): void
    {
        Queue::fake();
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-tests')],
        ]);
        Storage::fake('private');
        Storage::disk('private')->put('offers/guide.pdf', "%PDF-1.4\n%%EOF\n");
        AudienceSettings::query()->create([
            'id' => 1,
            'offer_copy' => ['en' => [
                'intro' => 'Global offer introduction',
                'cta' => 'Request now',
                'confirmation_subject' => 'Confirm {Titel}',
                'confirmation_intro' => 'Confirm to receive {Titel}.',
                'delivery_subject' => '{Titel} is ready',
                'delivery_intro' => 'Your global delivery is ready.',
                'button_text' => 'Open global delivery',
                'download_title' => 'Global thank you',
                'download_text' => 'Global download starts.',
                'download_button' => 'Download globally',
                'download_home' => 'Global home',
            ]],
        ]);
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'global-copy',
            'title' => 'Global Guide',
            'delivery_config' => ['disk' => 'private', 'path' => 'offers/guide.pdf'],
            'copy' => null,
        ]);

        $this->get('/angebot/global-copy')
            ->assertOk()
            ->assertSee('Global Guide')
            ->assertSee('Global offer introduction')
            ->assertSee('Request now');

        $verifier = ClaimVerifier::issue();
        $claim = Claim::factory()->create([
            'offer_id' => $offer->id,
            'status' => ClaimStatus::Pending,
            'locale' => 'en',
            'offer_title_snapshot' => 'Global Guide',
            'confirmation_token_hash' => ClaimVerifier::hash($verifier),
            'confirmation_expires_at' => now()->addHour(),
        ]);
        $confirmation = new ConfirmClaimMail($claim->id, $verifier, null, null);
        $this->assertSame('Confirm Global Guide', $confirmation->build()->subject);
        $this->assertStringContainsString('Confirm to receive Global Guide.', $confirmation->render());

        $claim->update(['status' => ClaimStatus::Confirmed, 'confirmed_at' => now()]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());
        $delivery = Delivery::query()->where('claim_id', $claim->id)->sole();
        $deliveryMail = new DeliverOfferMail($delivery->id, (string) $issued->token);
        $this->assertSame('Global Guide is ready', $deliveryMail->envelope()->subject);
        $this->assertStringContainsString('Your global delivery is ready.', $deliveryMail->render());
        $this->assertStringContainsString('Open global delivery', $deliveryMail->render());

        $this->get((string) $issued->url())
            ->assertOk()
            ->assertSee('Global thank you')
            ->assertSee('Global download starts.')
            ->assertSee('Download globally')
            ->assertSee('Global home');
    }

    public function test_saved_mail_branding_overrides_config_and_resolves_uploaded_logo_url(): void
    {
        config([
            'app.url' => 'https://example.org',
            'audience.mail.logo_disk' => 'public',
            'filesystems.disks.public' => ['driver' => 'local', 'root' => storage_path('app/public'), 'url' => '/storage'],
            'audience.mail.brand_name' => 'Config brand',
        ]);
        AudienceSettings::query()->create([
            'id' => 1,
            'mail_brand_name' => 'Saved brand',
            'mail_logo_path' => 'audience/logo.svg',
            'mail_logo_width' => 140,
            'mail_accent_color' => '#123456',
        ]);

        $branding = app(MailBranding::class)->forLocale('de');

        $this->assertSame('Saved brand', $branding['audienceBrandName']);
        $this->assertSame('https://example.org/storage/audience/logo.svg', $branding['audienceLogoUrl']);
        $this->assertSame(140, $branding['audienceLogoWidth']);
        $this->assertSame('#123456', $branding['audienceAccentColor']);
    }
}
