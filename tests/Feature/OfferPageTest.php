<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferPageTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('audience.offer_page_prefix', 'downloads');
    }

    public function test_list_and_no_list_urls_render_through_theme_with_localized_copy(): void
    {
        app()->setLocale('de');
        $listed = Offer::factory()->create([
            'key' => 'check',
            'title' => 'Deutscher Check',
            'copy' => ['de' => [
                'heading' => 'Veraltete Überschrift',
                'intro' => 'Deutsche Einleitung',
                'consent_label' => 'Ich fordere den deutschen Check verbindlich an.',
            ]],
        ]);
        $noList = Offer::factory()->withoutList()->create(['key' => 'free']);

        $this->get('/downloads/'.$listed->list->key.'/check')
            ->assertOk()
            ->assertSee('data-test-theme-layout', false)
            ->assertSee('Deutscher Check')
            ->assertSee('Deutsche Einleitung')
            ->assertSee('Ich fordere den deutschen Check verbindlich an.')
            ->assertSee('<meta name="robots" content="index, follow">', false);
        $this->get('/downloads/free')->assertOk()->assertSee('name="context"', false);
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri();
        $this->assertTrue($uris->contains('downloads/{offer}'));
        $this->assertFalse($uris->contains('angebot/{offer}'));
    }

    public function test_disabled_draft_and_mismatched_routes_are_not_found(): void
    {
        $listed = Offer::factory()->create(['key' => 'listed']);
        $disabled = Offer::factory()->withoutList()->create(['key' => 'disabled', 'automatic_page_enabled' => false]);
        $draft = Offer::factory()->withoutList()->create(['key' => 'draft', 'status' => OfferStatus::Draft]);

        $this->get('/downloads/listed')->assertNotFound();
        $this->get('/downloads/wrong/listed')->assertNotFound();
        $this->get('/downloads/'.$listed->list->key.'/missing')->assertNotFound();
        $this->get('/downloads/disabled')->assertNotFound();
        $this->get('/downloads/draft')->assertNotFound();
    }

    public function test_offer_pages_are_indexable_by_default_and_switch_to_noindex_per_offer(): void
    {
        $indexable = Offer::factory()->withoutList()->create(['key' => 'indexable']);
        $excluded = Offer::factory()->withoutList()->create(['key' => 'excluded', 'exclude_from_search_engines' => true]);

        $this->get('/downloads/'.$indexable->key)->assertOk()->assertSee('<meta name="robots" content="index, follow">', false);
        $this->get('/downloads/'.$excluded->key)->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_no_javascript_submission_redirects_to_private_noindex_result_state(): void
    {
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'no-js',
            'consent_mode' => ConsentMode::NoList,
        ]);
        $page = $this->get('/downloads/no-js')->assertOk();
        preg_match('/name="context" value="([^"]+)"/', $page->getContent(), $match);
        $this->travel(4)->seconds();

        $redirect = $this->post('/audience/claim/no-js', [
            '_token' => csrf_token(),
            'email' => 'visitor@example.org',
            'context' => html_entity_decode($match[1]),
            'website' => '',
        ])->assertRedirect('http://localhost/downloads/no-js#leadmagnet-no-js');
        $this->assertStringContainsString('no-store', (string) $redirect->headers->get('Cache-Control'));

        $result = $this->get($redirect->headers->get('Location'))
            ->assertOk()
            ->assertSee('Check your inbox')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->assertStringContainsString('private', (string) $result->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $result->headers->get('Cache-Control'));
    }

    public function test_automatic_offer_form_and_success_state_share_one_standalone_page_heading(): void
    {
        Queue::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'standalone-layout',
            'title' => 'Download the guide',
            'consent_mode' => ConsentMode::NoList,
            'copy' => ['en' => ['heading' => 'Legacy heading']],
        ]);

        $page = $this->get('/downloads/standalone-layout')->assertOk();
        $xpath = $this->xpath($page->getContent());
        $container = '//*[contains(concat(" ", normalize-space(@class), " "), " sea-newsletter--page ")]';
        $this->assertSame(1, $xpath->query($container)->length);
        $this->assertSame(1, $xpath->query($container.'//form//h1')->length);
        $this->assertSame('Download the guide', trim($xpath->query($container.'//form//h1')->item(0)?->textContent ?? ''));

        preg_match('/name="context" value="([^"]+)"/', $page->getContent(), $match);
        $this->travel(4)->seconds();
        $redirect = $this->post('/audience/claim/'.$offer->key, [
            '_token' => csrf_token(),
            'email' => 'standalone@example.org',
            'context' => html_entity_decode($match[1]),
            'website' => '',
        ])->assertRedirect();

        $result = $this->get($redirect->headers->get('Location'))->assertOk();
        $resultXpath = $this->xpath($result->getContent());
        $this->assertSame(0, $resultXpath->query($container.'//form')->length);
        $this->assertSame(1, $resultXpath->query($container.'//h1')->length);
        $this->assertSame('Check your inbox', trim($resultXpath->query($container.'//h1')->item(0)?->textContent ?? ''));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($dom);
    }
}
