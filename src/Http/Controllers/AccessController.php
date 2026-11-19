<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Delivery\DeliveryRegistry;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Support\AccessToken;
use Tok3\SectionEngineAudience\Support\AutomaticOfferPage;

final class AccessController
{
    public function __invoke(string $token, DeliveryRegistry $deliveries, ThemePageResponse $themePage, AutomaticOfferPage $automaticPage): Response
    {
        $grant = $this->grant($token);

        if ($grant->expires_at->isPast()) {
            return $this->secure($this->expired($grant, $themePage, $automaticPage));
        }

        $grant->forceFill(['last_accessed_at' => now()])->save();

        if ($grant->claim->offer->delivery_type === DeliveryType::PrivateFile) {
            try {
                $deliveries->driver(DeliveryType::PrivateFile)->response($grant);
            } catch (ValidationException) {
                abort(404);
            }

            return $this->secure($this->downloadPage($grant, $token, $themePage));
        }

        try {
            $response = $deliveries->driver($grant->claim->offer->delivery_type)->response($grant);
        } catch (ValidationException) {
            abort(404);
        }

        return $this->secure($response);
    }

    public function download(string $token, DeliveryRegistry $deliveries, ThemePageResponse $themePage, AutomaticOfferPage $automaticPage): Response
    {
        $grant = $this->grant($token);
        abort_unless($grant->claim->offer->delivery_type === DeliveryType::PrivateFile, 404);

        if ($grant->expires_at->isPast()) {
            return $this->secure($this->expired($grant, $themePage, $automaticPage));
        }

        $grant->forceFill(['last_accessed_at' => now()])->save();

        try {
            $response = $deliveries->driver(DeliveryType::PrivateFile)->response($grant);
        } catch (ValidationException) {
            abort(404);
        }

        return $this->secure($response);
    }

    private function grant(string $token): AccessGrant
    {
        return AccessGrant::query()
            ->with('claim.offer')
            ->where('token_hash', AccessToken::hash($token))
            ->firstOrFail();
    }

    private function downloadPage(AccessGrant $grant, string $token, ThemePageResponse $themePage): IlluminateResponse
    {
        $claim = $grant->claim;
        $locale = $claim->locale;
        $copy = is_array($claim->offer->copy[$locale] ?? null) ? $claim->offer->copy[$locale] : [];
        $title = (string) ($copy['download_title'] ?? __('section-engine-audience::offers.defaults.download_title', [], $locale));
        $downloadUrl = route('section-engine-audience.access.download', ['token' => $token]);
        $html = view('section-engine-audience::pages.access-download', [
            'title' => $title,
            'text' => (string) ($copy['download_text'] ?? __('section-engine-audience::offers.defaults.download_text', [], $locale)),
            'downloadUrl' => $downloadUrl,
            'downloadButton' => (string) ($copy['download_button'] ?? __('section-engine-audience::offers.defaults.download_button', [], $locale)),
            'homeUrl' => url('/'),
            'homeLabel' => (string) ($copy['download_home'] ?? __('section-engine-audience::offers.defaults.download_home', [], $locale)),
        ])->render();
        $headHtml = '<meta http-equiv="refresh" content="0;url='.e($downloadUrl).'">';

        return $themePage->make($title, $html, $locale, [
            'robots' => 'noindex, nofollow',
            'head_html' => $headHtml,
        ]);
    }

    private function expired(AccessGrant $grant, ThemePageResponse $themePage, AutomaticOfferPage $automaticPage): IlluminateResponse
    {
        $claim = $grant->claim;
        $html = view('section-engine-audience::pages.access-expired', [
            'message' => __('section-engine-audience::offers.access_expired', [], $claim->locale),
            'requestAgain' => __('section-engine-audience::offers.request_again', [], $claim->locale),
            'requestAgainUnavailable' => __('section-engine-audience::offers.request_again_unavailable', [], $claim->locale),
            'offerUrl' => $automaticPage->availableUrl($claim->offer),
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
