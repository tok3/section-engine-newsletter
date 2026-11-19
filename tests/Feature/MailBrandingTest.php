<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Mail\ConfirmSubscriptionMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferMail;
use Tok3\SectionEngineAudience\Mail\OfferPreviewMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Models\Subscription;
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
        $mails = [
            new ConfirmSubscriptionMail($subscription->id, $subscriptionToken, null, null),
            new ConfirmClaimMail($claim->id, $verifier, null, null),
            new DeliverOfferMail($delivery->id, str_repeat('a', 64)),
            new OfferPreviewMail('Synthetic offer', 'en', 'https://example.test/synthetic'),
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

        $html = (new OfferPreviewMail('Synthetic offer', 'en', 'https://example.test/synthetic'))->render();

        $this->assertStringNotContainsString('data-sea-audience-brand', $html);
    }
}
