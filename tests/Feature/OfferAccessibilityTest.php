<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Tok3\SectionEngine\Support\LiveTag;
use Tok3\SectionEngine\Support\LiveTagRegistry;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferAccessibilityTest extends TestCase
{
    public function test_both_variants_have_labels_described_errors_live_status_and_focus_hooks(): void
    {
        foreach (['default', 'compact'] as $variant) {
            $offer = Offer::factory()->create(['key' => 'accessible-'.$variant]);
            $html = $this->render($offer, $variant);

            foreach (['<label', 'aria-describedby=', 'data-error="email"', 'role="status"', 'aria-live="polite"', 'tabindex="-1"', 'data-sea-audience-form', 'sea-audience-offer--'.$variant] as $needle) {
                $this->assertStringContainsString($needle, $html);
            }
        }
    }

    public function test_consent_controls_match_all_three_modes(): void
    {
        $required = Offer::factory()->create(['consent_mode' => ConsentMode::ListRequired]);
        $optional = Offer::factory()->create(['consent_mode' => ConsentMode::ListOptional]);
        $none = Offer::factory()->withoutList()->create();

        $this->assertMatchesRegularExpression('/name="consent"[^>]+required/', $this->render($required));
        $this->assertStringContainsString('name="subscribe_to_list"', $this->render($optional));
        $this->assertDoesNotMatchRegularExpression('/name="subscribe_to_list"[^>]+required/', $this->render($optional));
        $this->assertStringNotContainsString('name="consent"', $this->render($none));
        $this->assertStringNotContainsString('name="subscribe_to_list"', $this->render($none));
    }

    public function test_no_javascript_validation_returns_to_form_with_linked_errors_and_focus(): void
    {
        $offer = Offer::factory()->withoutList()->create(['key' => 'errors']);
        $page = $this->get('/angebot/errors')->assertOk();
        preg_match('/name="context" value="([^"]+)"/', $page->getContent(), $match);
        $this->travel(4)->seconds();

        $redirect = $this->post('/audience/claim/errors', [
            '_token' => csrf_token(),
            'email' => 'not-an-email',
            'context' => html_entity_decode($match[1]),
            'website' => '',
        ])->assertRedirect('http://localhost/angebot/errors#leadmagnet-errors');
        $result = $this->get($redirect->headers->get('Location'))
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('autofocus', false)
            ->assertSee('aria-describedby=', false);
        $this->assertStringContainsString('no-store', (string) $result->headers->get('Cache-Control'));
    }

    public function test_context_never_places_email_in_url(): void
    {
        $offer = Offer::factory()->withoutList()->create();
        $html = $this->render($offer);
        preg_match('/name="context" value="([^"]+)"/', $html, $match);
        $context = json_decode(Crypt::decryptString(html_entity_decode($match[1])), true);

        $this->assertArrayNotHasKey('email', $context);
        $this->assertStringNotContainsString('email=', $context['url']);
    }

    public function test_embedded_offer_keeps_a_section_heading_without_standalone_page_spacing(): void
    {
        $html = $this->render(Offer::factory()->withoutList()->create());

        $this->assertStringContainsString('<h2 class="sea-newsletter__title sea-audience-offer__title"', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " sea-audience-offer ") and contains(concat(" ", normalize-space(@class), " "), " sea-newsletter--page ")]')->length);
    }

    private function render(Offer $offer, string $variant = 'default'): string
    {
        return app(LiveTagRegistry::class)->get('leadmagnet')->render(
            new LiveTag('leadmagnet', $offer->key, ['variant' => $variant], '{{ leadmagnet:'.$offer->key.' }}', true),
            LiveTokenRenderContext::frontend('en', url: 'http://localhost/page'),
        );
    }
}
