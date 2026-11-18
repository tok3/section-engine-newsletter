<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\AcceptedSourceTag;
use Tok3\SectionEngineAudience\Tests\TestCase;

class OfferSourceAttributionTest extends TestCase
{
    public function test_exact_allow_list_and_configured_pattern_are_accepted(): void
    {
        config(['audience.source_pattern' => '/\Acampaign-[0-9]+\z/']);
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'source-values',
            'allowed_source_values' => ['youtube', 'LinkedIn.Paid', '0'],
            'default_source_tag' => 'default',
        ]);
        $service = app(AcceptedSourceTag::class);

        $this->assertSame('youtube', $service->fromRequest($offer, Request::create('/?quelle=youtube')));
        $this->assertSame('LinkedIn.Paid', $service->fromRequest($offer, Request::create('/?quelle=LinkedIn.Paid')));
        $this->assertSame('0', $service->fromRequest($offer, Request::create('/?quelle=0')));
        $this->assertSame('campaign-42', $service->fromRequest($offer, Request::create('/?quelle=campaign-42')));

        $response = $this->get('/angebot/source-values?quelle=LinkedIn.Paid')->assertOk();
        preg_match('/name="context" value="([^"]+)"/', $response->getContent(), $match);
        $context = json_decode(Crypt::decryptString(html_entity_decode($match[1])), true);
        $this->assertSame('LinkedIn.Paid', $context['source_tag']);

        $zeroResponse = $this->get('/angebot/source-values?quelle=0')->assertOk();
        preg_match('/name="context" value="([^"]+)"/', $zeroResponse->getContent(), $zeroMatch);
        $zeroContext = json_decode(Crypt::decryptString(html_entity_decode($zeroMatch[1])), true);
        $this->assertSame('0', $zeroContext['source_tag']);
    }

    public function test_absent_unknown_overlong_control_and_non_scalar_values_are_ignored(): void
    {
        config(['audience.source_pattern' => '/\Acampaign-[0-9]+\z/']);
        $offer = Offer::factory()->withoutList()->create(['allowed_source_values' => ['youtube']]);
        $service = app(AcceptedSourceTag::class);

        foreach ([
            Request::create('/'),
            Request::create('/?quelle=unknown'),
            Request::create('/?quelle='.str_repeat('a', 65)),
            Request::create('/?quelle=bad%0Avalue'),
            Request::create('/?quelle[]=youtube'),
        ] as $request) {
            $this->assertNull($service->fromRequest($offer, $request));
        }
    }

    public function test_parameter_name_is_configurable_and_query_cannot_select_domain_objects(): void
    {
        config(['audience.source_parameter' => 'src']);
        $offer = Offer::factory()->withoutList()->create(['key' => 'fixed', 'allowed_source_values' => ['safe']]);
        $this->assertNull(app(AcceptedSourceTag::class)->fromRequest($offer, Request::create('/?quelle=safe')));
        $this->assertSame('safe', app(AcceptedSourceTag::class)->fromRequest($offer, Request::create('/?src=safe')));

        $response = $this->get('/angebot/fixed?src=safe&offer=other&list=other&delivery=external_redirect')->assertOk();
        preg_match('/name="context" value="([^"]+)"/', $response->getContent(), $match);
        $context = json_decode(Crypt::decryptString(html_entity_decode($match[1])), true);
        $this->assertSame('fixed', $context['offer']);
        $this->assertSame('safe', $context['source_tag']);
    }
}
