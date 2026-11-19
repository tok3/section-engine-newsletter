<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Tok3\SectionEngine\Models\Page;
use Tok3\SectionEngine\Support\LiveTag;
use Tok3\SectionEngine\Support\LiveTagRegistry;
use Tok3\SectionEngine\Support\LiveTagUsageFinder;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class LeadMagnetTagTest extends AdminTestCase
{
    public function test_provider_is_registered_without_disturbing_newsletter_and_lists_active_offers(): void
    {
        $published = Offer::factory()->create(['key' => 'inventory', 'title' => 'Inventory Check']);
        Offer::factory()->create(['status' => OfferStatus::Draft, 'title' => 'Hidden']);
        $registry = app(LiveTagRegistry::class);

        $this->assertTrue($registry->has('newsletter'));
        $this->assertTrue($registry->has('leadmagnet'));
        $this->assertSame('Angebote / Lead-Magneten', $registry->get('leadmagnet')->label());
        $this->assertSame([['label' => 'Inventory Check', 'snippet' => '{{ leadmagnet:inventory }}']], $registry->get('leadmagnet')->insertOptions());
        $this->assertNotNull($published);
    }

    public function test_form_variants_escape_copy_and_include_encrypted_page_context(): void
    {
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'safe-offer',
            'title' => '<script>Offer title</script>',
            'copy' => ['de' => ['heading' => 'Legacy heading', 'intro' => '<b>intro</b>', 'cta' => 'Jetzt öffnen']],
        ]);
        $page = new Page(['id' => 91, 'lang' => 'de']);

        $html = $this->render($offer, ['variant' => 'compact'], LiveTokenRenderContext::frontend('de', $page, 'https://example.org/article'));

        $this->assertStringContainsString('sea-audience-offer--compact', $html);
        $this->assertStringContainsString('&lt;script&gt;Offer title', $html);
        $this->assertStringContainsString('&lt;b&gt;intro', $html);
        $this->assertStringNotContainsString('<script>Offer title', $html);
        $this->assertStringNotContainsString('Legacy heading', $html);
        preg_match('/name="context" value="([^"]+)"/', $html, $match);
        $context = json_decode(Crypt::decryptString(html_entity_decode($match[1])), true);
        $this->assertSame('safe-offer', $context['offer']);
        $this->assertSame(91, $context['page_id']);
        $this->assertSame('https://example.org/article', $context['url']);
        $this->assertSame('de', $context['locale']);
    }

    public function test_missing_offer_is_hidden_on_frontend_and_marked_in_editor_preview(): void
    {
        $provider = app(LiveTagRegistry::class)->get('leadmagnet');
        $tag = new LiveTag('leadmagnet', '<missing>', [], '{{ leadmagnet:<missing> }}', true);

        $this->assertSame('', $provider->render($tag, LiveTokenRenderContext::frontend('en')));
        $this->assertStringContainsString('&lt;missing&gt;', $provider->render($tag, LiveTokenRenderContext::editor('en')));
    }

    public function test_editor_preview_disables_controls_creates_no_claim_and_emits_no_script(): void
    {
        $offer = Offer::factory()->create(['key' => 'preview']);
        $html = $this->render($offer, [], LiveTokenRenderContext::editor('en'));
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);

        foreach (['input', 'button'] as $type) {
            foreach ($dom->getElementsByTagName($type) as $control) {
                $this->assertTrue($control->hasAttribute('disabled'));
            }
        }
        $this->assertStringNotContainsString('<script', $html);
        $this->assertDatabaseCount('section_engine_audience_claims', 0);
    }

    public function test_core_usage_discovery_finds_leadmagnet_without_changing_newsletter_usage(): void
    {
        $offer = Offer::factory()->create(['key' => 'used-offer']);
        Page::query()->create([
            'title' => 'Offer page',
            'slug' => 'offer-page',
            'lang' => 'en',
            'published' => true,
            'blocks' => [['type' => 'html', 'data' => ['editorContent' => '{{ leadmagnet:used-offer }} {{ newsletter:news }}']]],
        ]);

        $this->assertCount(1, app(LiveTagUsageFinder::class)->usagesFor('leadmagnet', $offer->key));
        $this->assertCount(1, app(LiveTagUsageFinder::class)->usagesFor('newsletter', 'news'));
    }

    public function test_newsletter_and_offer_share_styles_and_enhancement_once_per_page(): void
    {
        $offer = Offer::factory()->withoutList()->create(['key' => 'combined']);
        NewsletterList::factory()->create(['key' => 'news']);
        $registry = app(LiveTagRegistry::class);
        $context = LiveTokenRenderContext::frontend('en', url: 'https://example.org/page');
        $html = $registry->get('newsletter')->render(new LiveTag('newsletter', 'news', [], '{{ newsletter:news }}', true), $context)
            .$this->render($offer, [], $context);

        $this->assertSame(1, substr_count($html, 'data-sea-newsletter-styles'));
        $this->assertSame(1, substr_count($html, 'data-sea-newsletter-enhancement'));
    }

    /** @param array<string, string> $options */
    private function render(Offer $offer, array $options, LiveTokenRenderContext $context): string
    {
        return app(LiveTagRegistry::class)->get('leadmagnet')->render(
            new LiveTag('leadmagnet', $offer->key, $options, '{{ leadmagnet:'.$offer->key.' }}', true),
            $context,
        );
    }
}
