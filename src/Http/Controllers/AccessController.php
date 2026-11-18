<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Delivery\DeliveryRegistry;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Support\AccessToken;

final class AccessController
{
    public function __invoke(string $token, DeliveryRegistry $deliveries, ThemePageResponse $themePage): Response
    {
        $grant = AccessGrant::query()
            ->with('claim.offer')
            ->where('token_hash', AccessToken::hash($token))
            ->firstOrFail();

        if ($grant->expires_at->isPast()) {
            return $this->secure($this->expired($grant, $themePage));
        }

        $grant->forceFill(['last_accessed_at' => now()])->save();

        try {
            $response = $deliveries->driver($grant->claim->offer->delivery_type)->response($grant);
        } catch (ValidationException) {
            abort(404);
        }

        return $this->secure($response);
    }

    private function expired(AccessGrant $grant, ThemePageResponse $themePage): IlluminateResponse
    {
        $claim = $grant->claim;
        $offerPath = implode('/', array_map(
            fn (string $part): string => trim($part, '/'),
            [(string) config('audience.route_prefix', 'audience'), (string) config('audience.offer_page_prefix', 'angebot'), $claim->offer_key_snapshot],
        ));
        $html = view('section-engine-audience::pages.access-expired', [
            'message' => __('section-engine-audience::offers.access_expired', [], $claim->locale),
            'requestAgain' => __('section-engine-audience::offers.request_again', [], $claim->locale),
            'offerUrl' => url($offerPath),
        ])->render();

        return $themePage->make(
            __('section-engine-audience::offers.access_expired_title', [], $claim->locale),
            $html,
            $claim->locale,
            ['status' => 410, 'robots' => 'noindex, nofollow'],
        );
    }

    private function secure(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
