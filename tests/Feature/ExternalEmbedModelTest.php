<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Support\FormContext;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ExternalEmbedModelTest extends TestCase
{
    public function test_external_embed_persists_list_ownership_and_subscription_source(): void
    {
        $this->assertTrue(Schema::hasTable('section_engine_audience_external_embeds'));
        $this->assertTrue(Schema::hasColumns('section_engine_audience_lists', ['brand_name', 'brand_logo_path', 'brand_accent_color']));
        $this->assertTrue(Schema::hasColumn('section_engine_audience_subscriptions', 'external_embed_id'));

        $list = NewsletterList::factory()->create();
        $embed = ExternalEmbed::factory()->create([
            'list_id' => $list->id,
            'key' => 'partner-footer',
            'allowed_origins' => ['https://partner.example'],
        ]);
        $subscription = Subscription::factory()->create([
            'list_id' => $list->id,
            'external_embed_id' => $embed->id,
        ]);

        $this->assertTrue($embed->list->is($list));
        $this->assertTrue($list->externalEmbeds->first()->is($embed));
        $this->assertTrue($subscription->externalEmbed?->is($embed));
        $this->assertSame('key', $embed->getRouteKeyName());
    }

    public function test_embed_accepts_only_exact_safe_origins_and_pages_without_query_or_fragment(): void
    {
        $embed = ExternalEmbed::factory()->create([
            'allowed_origins' => [
                'https://partner.example',
                'https://partner.example:8443',
                'http://localhost:5173',
                'http://127.0.0.1:8032',
            ],
        ]);

        $this->assertTrue($embed->allowsOrigin('https://partner.example'));
        $this->assertTrue($embed->allowsOrigin('HTTPS://PARTNER.EXAMPLE:443'));
        $this->assertTrue($embed->allowsOrigin('https://partner.example:8443'));
        $this->assertTrue($embed->allowsOrigin('http://localhost:5173'));
        $this->assertFalse($embed->allowsOrigin('http://partner.example'));
        $this->assertFalse($embed->allowsOrigin('https://sub.partner.example'));
        $this->assertFalse($embed->allowsOrigin('https://user:secret@partner.example'));
        $this->assertFalse($embed->allowsOrigin('https://partner.example/path'));
        $this->assertFalse($embed->allowsOrigin(null));

        $this->assertTrue($embed->allowsPageUrl('https://partner.example/newsletter'));
        $this->assertTrue($embed->allowsPageUrl('http://127.0.0.1:8032/test'));
        $this->assertFalse($embed->allowsPageUrl('https://partner.example/newsletter?email=a@example.org'));
        $this->assertFalse($embed->allowsPageUrl('https://partner.example/newsletter#signup'));
        $this->assertFalse($embed->allowsPageUrl('https://other.example/newsletter'));
        $this->assertFalse($embed->allowsPageUrl("https://partner.example/news\nletter"));
    }

    public function test_external_form_context_binds_embed_list_source_and_consent_snapshot(): void
    {
        $list = NewsletterList::factory()->create([
            'key' => 'property-news',
            'consent_text' => ['de' => 'Newsletter zu Immobilienwissen'],
        ]);
        $embed = ExternalEmbed::factory()->create([
            'list_id' => $list->id,
            'key' => 'comparison-footer',
            'locale' => 'de',
        ]);

        $context = app(FormContext::class)->createExternal(
            $list,
            $embed,
            'https://comparison.example/ratgeber',
        );
        $roundTrip = app(FormContext::class)->decrypt(app(FormContext::class)->encrypt($context));

        $this->assertSame('property-news', $roundTrip['list']);
        $this->assertSame('comparison-footer', $roundTrip['external_embed']);
        $this->assertSame('comparison-footer', $roundTrip['tag']);
        $this->assertSame('https://comparison.example/ratgeber', $roundTrip['url']);
        $this->assertSame('de', $roundTrip['locale']);
        $this->assertStringContainsString('Newsletter zu Immobilienwissen', $roundTrip['consent_snapshot']);
    }
}
