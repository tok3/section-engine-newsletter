<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Mail\ConfirmOfferTestRunMail;
use Tok3\SectionEngineAudience\Mail\ConfirmSubscriptionMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferTestRunMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Support\ListBranding;
use Tok3\SectionEngineAudience\Support\OfferTestToken;
use Tok3\SectionEngineAudience\Tests\TestCase;

class MailBrandingTest extends TestCase
{
    public function test_every_audience_mail_uses_the_shared_branding_configuration(): void
    {
        config([
            'audience.mail.brand_name' => 'Audience Brand',
            'audience.mail.logo_url' => 'https://brand.example/audience.svg',
            'audience.mail.logo_width' => 160,
            'audience.mail.accent_color' => '#336699',
            'audience.mail.footer' => ['en' => 'Shared audience footer'],
        ]);
        $subscriptionToken = str_repeat('s', 64);
        $subscription = Subscription::factory()->create([
            'source_locale' => 'en',
            'confirmation_token_hash' => hash('sha256', $subscriptionToken),
            'confirmation_expires_at' => now()->addHour(),
        ]);
        $verifier = str_repeat('v', 64);
        $claim = Claim::factory()->create([
            'locale' => 'en',
            'confirmation_token_hash' => hash('sha256', $verifier),
            'confirmation_expires_at' => now()->addHour(),
        ]);
        $delivery = Delivery::factory()->create(['claim_id' => $claim->id]);
        $testVerifier = str_repeat('t', 64);
        $testAccess = str_repeat('x', 64);
        $testRun = OfferTestRun::query()->create([
            'offer_id' => $claim->offer_id,
            'recipient' => 'editor@example.org',
            'locale' => 'en',
            'confirmation_token_hash' => OfferTestToken::hashConfirmation($testVerifier),
            'access_token_hash' => OfferTestToken::hashAccess($testAccess),
            'confirmation_expires_at' => now()->addHour(),
            'access_expires_at' => now()->addDay(),
            'confirmed_at' => now(),
        ]);
        $mails = [
            new ConfirmSubscriptionMail($subscription->id, $subscriptionToken, null, null),
            new ConfirmClaimMail($claim->id, $verifier, null, null),
            new DeliverOfferMail($delivery->id, str_repeat('a', 64)),
            new ConfirmOfferTestRunMail($testRun->id, $testVerifier),
            new DeliverOfferTestRunMail($testRun->id, $testAccess),
        ];

        foreach ($mails as $mail) {
            $html = $mail->locale('en')->render();
            $this->assertStringContainsString('data-sea-audience-brand', $html);
            $this->assertStringContainsString('https://brand.example/audience.svg', $html);
            $this->assertStringContainsString('width="160"', $html);
            $this->assertStringContainsString('Audience Brand', $html);
            $this->assertStringContainsString('#336699', $html);
            $this->assertStringContainsString('Shared audience footer', $html);
            $this->assertSame(1, substr_count($html, 'https://brand.example/audience.svg'));
            $this->assertLessThan(
                strpos($html, '<!-- Email Body -->'),
                strpos($html, 'data-sea-audience-brand'),
                'Branding belongs in the mail header, not inside the content card.',
            );
            $this->assertStringNotContainsString('<strong>Audience Brand</strong>', $html);
        }
    }

    public function test_unconfigured_branding_adds_no_brand_block(): void
    {
        config([
            'audience.mail.brand_name' => null,
            'audience.mail.logo_url' => null,
            'audience.mail.accent_color' => null,
            'audience.mail.footer' => null,
        ]);

        $claim = Claim::factory()->create(['locale' => 'en']);
        $testRun = OfferTestRun::query()->create([
            'offer_id' => $claim->offer_id,
            'recipient' => 'editor@example.org',
            'locale' => 'en',
            'confirmation_token_hash' => OfferTestToken::hashConfirmation(str_repeat('t', 64)),
            'confirmation_expires_at' => now()->addHour(),
        ]);
        $html = (new ConfirmOfferTestRunMail($testRun->id, str_repeat('t', 64)))->render();

        $this->assertStringNotContainsString('data-sea-audience-brand', $html);
    }

    public function test_subscription_confirmation_prefers_its_list_branding_and_keeps_the_global_footer(): void
    {
        config([
            'app.url' => 'https://audience.example',
            'audience.branding.disk' => 'public',
            'audience.mail.brand_name' => 'Installation Brand',
            'audience.mail.logo_url' => 'https://audience.example/global.svg',
            'audience.mail.accent_color' => '#112233',
            'audience.mail.footer' => ['en' => 'Shared legal footer'],
        ]);
        $token = str_repeat('s', 64);
        $subscription = Subscription::factory()->create([
            'source_locale' => 'en',
            'confirmation_token_hash' => hash('sha256', $token),
            'confirmation_expires_at' => now()->addHour(),
            'list_id' => NewsletterList::factory()->create([
                'brand_name' => 'Partner Knowledge',
                'brand_logo_path' => 'audience/list-branding/partner.svg',
                'brand_accent_color' => '#abcdef',
            ])->id,
        ]);

        $branding = app(ListBranding::class)->forList($subscription->list, 'en');
        $html = (new ConfirmSubscriptionMail($subscription->id, $token, null, null))->locale('en')->render();

        $this->assertSame('Partner Knowledge', $branding['audienceBrandName']);
        $this->assertSame('https://audience.example/storage/audience/list-branding/partner.svg', $branding['audienceLogoUrl']);
        $this->assertSame('#abcdef', $branding['audienceAccentColor']);
        $this->assertStringContainsString('Partner Knowledge', $html);
        $this->assertStringContainsString('/storage/audience/list-branding/partner.svg', $html);
        $this->assertStringContainsString('#abcdef', $html);
        $this->assertStringContainsString('Shared legal footer', $html);
        $this->assertStringNotContainsString('global.svg', $html);
    }
}
