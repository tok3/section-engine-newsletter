<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Support\OfferTestToken;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;

final class OfferTestRunAccessController
{
    public function show(string $token, ThemePageResponse $themePage, ExternalUrlBuilder $externalUrl): Response
    {
        $run = $this->run($token);
        if ($run->access_expires_at?->isPast() ?? true) {
            return $this->expired($run, $themePage);
        }

        $response = match ($run->offer->delivery_type) {
            DeliveryType::PrivateFile => $this->downloadPage($run, $token, $themePage),
            DeliveryType::InternalRedirect => redirect()->to((string) DeliveryInput::validated(
                DeliveryType::InternalRedirect,
                $run->offer->delivery_config,
            )->config['url']),
            DeliveryType::ExternalRedirect => redirect()->away($externalUrl->preview($run->offer)),
        };

        return $this->secure($response);
    }

    public function download(string $token, ThemePageResponse $themePage): Response
    {
        $run = $this->run($token);
        abort_unless($run->offer->delivery_type === DeliveryType::PrivateFile, 404);
        if ($run->access_expires_at?->isPast() ?? true) {
            return $this->expired($run, $themePage);
        }

        $input = DeliveryInput::validated(DeliveryType::PrivateFile, $run->offer->delivery_config);
        $disk = (string) $input->config['disk'];
        $path = (string) $input->config['path'];
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return $this->secure(Storage::disk($disk)->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }

    private function run(string $token): OfferTestRun
    {
        return OfferTestRun::query()
            ->with('offer')
            ->where('access_token_hash', OfferTestToken::hashAccess($token))
            ->firstOrFail();
    }

    private function downloadPage(OfferTestRun $run, string $token, ThemePageResponse $themePage): Response
    {
        $copy = app(OfferTextResolver::class)->forOffer($run->offer, $run->locale);
        $downloadUrl = route('section-engine-audience.test-run.download', ['token' => $token]);
        $html = view('section-engine-audience::pages.access-download', [
            'title' => $run->offer->title,
            'text' => __('section-engine-audience::offers.test_download_text', [], $run->locale),
            'downloadUrl' => $downloadUrl,
            'downloadButton' => $copy['download_button'],
            'homeUrl' => url('/'),
            'homeLabel' => $copy['download_home'],
        ])->render();

        return $this->secure($themePage->make($run->offer->title, $html, $run->locale, [
            'robots' => 'noindex, nofollow',
            'head_html' => '<meta http-equiv="refresh" content="0;url='.e($downloadUrl).'">',
        ]));
    }

    private function expired(OfferTestRun $run, ThemePageResponse $themePage): Response
    {
        $title = __('section-engine-audience::offers.access_expired_title', [], $run->locale);
        $html = view('section-engine-audience::pages.claim-result', [
            'title' => $title,
            'message' => __('section-engine-audience::offers.access_expired', [], $run->locale),
            'accessUrl' => null,
            'buttonText' => null,
            'returnUrl' => null,
            'returnLabel' => null,
        ])->render();

        return $this->secure($themePage->make($title, $html, $run->locale, [
            'status' => 410,
            'robots' => 'noindex, nofollow',
        ]));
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
