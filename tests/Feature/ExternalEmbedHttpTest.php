<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Support\FormContext;
use Tok3\SectionEngineAudience\Tests\TestCase;

class ExternalEmbedHttpTest extends TestCase
{
    public function test_package_serves_the_unbuilt_web_component_with_long_lived_public_caching(): void
    {
        $response = $this->get('/audience/embed.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('customElements.define', $response->getContent());
        $this->assertStringContainsString('audience-newsletter', $response->getContent());
    }

    public function test_hosted_fallback_is_branded_accessible_private_and_submittable_without_javascript(): void
    {
        $list = NewsletterList::factory()->create([
            'key' => 'property-news',
            'name' => 'Property knowledge',
            'description' => 'Independent property updates.',
            'brand_name' => 'Trusted Property',
            'brand_accent_color' => '#123abc',
        ]);
        $embed = ExternalEmbed::factory()->create([
            'list_id' => $list->id,
            'key' => 'partner-footer',
            'locale' => 'en',
        ]);

        $response = $this->get('/audience/embed/'.$embed->key)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Trusted Property')
            ->assertSee('Property knowledge')
            ->assertSee('Independent property updates.')
            ->assertSee('data-sea-audience-brand', false)
            ->assertSee('data-sea-newsletter-form', false)
            ->assertSee('name="email"', false)
            ->assertSee('action="http://localhost/audience/subscribe"', false);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $context = $this->contextFrom($response->getContent());
        $this->travel(4)->seconds();
        $this->post('/audience/subscribe', [
            'context' => $context,
            'email' => 'fallback@example.org',
            'website' => '',
            'consent' => '1',
        ])->assertRedirect();

        $subscription = Subscription::firstOrFail();
        $this->assertSame($embed->id, $subscription->external_embed_id);
        $this->assertSame('partner-footer', $subscription->tag);
    }

    public function test_allowed_origin_receives_bound_form_and_exact_cors_headers(): void
    {
        $embed = ExternalEmbed::factory()->create([
            'key' => 'partner-footer',
            'allowed_origins' => ['https://partner.example'],
            'locale' => 'de',
        ]);

        $response = $this->withHeader('Origin', 'https://partner.example')
            ->get('/audience/embed/'.$embed->key.'/form?page='.urlencode('https://partner.example/ratgeber'))
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://partner.example')
            ->assertHeader('Vary', 'Origin')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-sea-newsletter-form', false)
            ->assertSee('/audience/embed/partner-footer/subscribe', false)
            ->assertDontSee('name="_token"', false);

        $context = app(FormContext::class)->decrypt($this->contextFrom($response->getContent()));
        $this->assertSame('partner-footer', $context['external_embed']);
        $this->assertSame('https://partner.example/ratgeber', $context['url']);
        $this->assertSame($embed->list->key, $context['list']);
    }

    public function test_disallowed_missing_or_mismatched_origins_receive_no_form(): void
    {
        $embed = ExternalEmbed::factory()->create([
            'key' => 'partner-footer',
            'allowed_origins' => ['https://partner.example'],
        ]);
        $url = '/audience/embed/'.$embed->key.'/form?page='.urlencode('https://partner.example/news');

        $this->get($url)->assertNotFound()->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->withHeader('Origin', 'https://other.example')->get($url)->assertNotFound()->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->withHeader('Origin', 'https://partner.example')
            ->get('/audience/embed/'.$embed->key.'/form?page='.urlencode('https://other.example/news'))
            ->assertUnprocessable();
    }

    public function test_external_submission_records_embed_and_source_and_returns_private_generic_success(): void
    {
        $embed = ExternalEmbed::factory()->create([
            'key' => 'partner-footer',
            'allowed_origins' => ['https://partner.example'],
            'locale' => 'en',
        ]);
        $context = $this->externalContext($embed, 'https://partner.example/news');
        $this->travel(4)->seconds();

        $response = $this->withHeaders(['Origin' => 'https://partner.example', 'Accept' => 'application/json'])
            ->post('/audience/embed/'.$embed->key.'/subscribe', [
                'context' => $context,
                'email' => 'reader@example.org',
                'website' => '',
                'consent' => '1',
            ])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://partner.example')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('status', 'success');

        $subscription = Subscription::with('events')->firstOrFail();
        $this->assertSame($embed->id, $subscription->external_embed_id);
        $this->assertSame('partner-footer', $subscription->tag);
        $this->assertSame('https://partner.example/news', $subscription->source_url);
        $this->assertSame('partner-footer', $subscription->events->first()->meta['external_embed']);
        $this->assertStringNotContainsString('reader@example.org', (string) $response->headers->get('Location'));
    }

    public function test_context_cannot_move_to_another_embed_and_disabled_embed_rejects_existing_context(): void
    {
        $first = ExternalEmbed::factory()->create([
            'key' => 'first-footer',
            'allowed_origins' => ['https://partner.example'],
        ]);
        $second = ExternalEmbed::factory()->create([
            'list_id' => $first->list_id,
            'key' => 'second-footer',
            'allowed_origins' => ['https://partner.example'],
        ]);
        $context = $this->externalContext($first, 'https://partner.example/news');
        $this->travel(4)->seconds();
        $payload = ['context' => $context, 'email' => 'reader@example.org', 'website' => '', 'consent' => '1'];

        $this->withHeaders(['Origin' => 'https://partner.example', 'Accept' => 'application/json'])
            ->post('/audience/embed/'.$second->key.'/subscribe', $payload)
            ->assertUnprocessable()
            ->assertHeader('Access-Control-Allow-Origin', 'https://partner.example');
        $this->assertDatabaseCount('section_engine_audience_subscriptions', 0);

        $first->update(['active' => false]);
        $this->withHeaders(['Origin' => 'https://partner.example', 'Accept' => 'application/json'])
            ->post('/audience/embed/'.$first->key.'/subscribe', $payload)
            ->assertNotFound();
        $this->assertDatabaseCount('section_engine_audience_subscriptions', 0);
    }

    public function test_preflight_allows_only_the_registered_origin_without_credentials(): void
    {
        $embed = ExternalEmbed::factory()->create([
            'key' => 'partner-footer',
            'allowed_origins' => ['https://partner.example'],
        ]);

        $this->call('OPTIONS', '/audience/embed/'.$embed->key.'/subscribe', server: [
            'HTTP_ORIGIN' => 'https://partner.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://partner.example')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_confirmation_pages_use_list_branding_and_return_only_to_allowed_source(): void
    {
        $list = NewsletterList::factory()->create([
            'key' => 'property-news',
            'brand_name' => 'Trusted Property',
            'brand_logo_path' => 'audience/list-branding/trusted.svg',
            'brand_accent_color' => '#123abc',
        ]);
        $embed = ExternalEmbed::factory()->create([
            'list_id' => $list->id,
            'allowed_origins' => ['https://partner.example'],
            'return_url' => 'https://partner.example/',
        ]);
        $token = str_repeat('t', 64);
        $subscription = Subscription::factory()->create([
            'list_id' => $list->id,
            'external_embed_id' => $embed->id,
            'status' => SubscriptionStatus::Pending,
            'source_url' => 'https://partner.example/news',
            'confirmation_token_hash' => hash('sha256', $token),
            'confirmation_expires_at' => now()->addHour(),
        ]);

        $this->get('/audience/confirm/'.$subscription->id.'/'.$token)
            ->assertOk()
            ->assertSee('Trusted Property')
            ->assertSee('/storage/audience/list-branding/trusted.svg', false)
            ->assertSee('#123abc', false);

        $this->post('/audience/confirm/'.$subscription->id.'/'.$token)
            ->assertRedirect('https://partner.example/news#newsletter-property-news');

        $subscription->update(['status' => SubscriptionStatus::Pending, 'confirmed_at' => null, 'source_url' => 'https://evil.example/news']);
        $this->post('/audience/confirm/'.$subscription->id.'/'.$token)
            ->assertOk()
            ->assertSee('https://partner.example/', false)
            ->assertDontSee('https://evil.example/news', false);
    }

    private function externalContext(ExternalEmbed $embed, string $page): string
    {
        $response = $this->withHeader('Origin', 'https://partner.example')
            ->get('/audience/embed/'.$embed->key.'/form?page='.urlencode($page))
            ->assertOk();

        return $this->contextFrom($response->getContent());
    }

    private function contextFrom(string $html): string
    {
        preg_match('/name="context" value="([^"]+)"/', $html, $match);
        $this->assertArrayHasKey(1, $match);

        return html_entity_decode($match[1]);
    }
}
