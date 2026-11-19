<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Http\Middleware\PrivateNewsletterFeedback;
use Tok3\SectionEngineAudience\LiveTags\LeadMagnetLiveTagProvider;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\AcceptedSourceTag;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;

final class OfferPageController
{
    public function listed(
        Request $request,
        string $list,
        string $offer,
        LeadMagnetLiveTagProvider $provider,
        AcceptedSourceTag $sources,
        ThemePageResponse $themePage,
    ): Response {
        $model = $this->offer($offer);
        abort_if($model->list === null || $model->list->key !== $list, 404);

        return $this->render($request, $model, $provider, $sources, $themePage);
    }

    public function unlisted(
        Request $request,
        string $offer,
        LeadMagnetLiveTagProvider $provider,
        AcceptedSourceTag $sources,
        ThemePageResponse $themePage,
    ): Response {
        $model = $this->offer($offer);
        abort_if($model->list_id !== null, 404);

        return $this->render($request, $model, $provider, $sources, $themePage);
    }

    private function offer(string $key): Offer
    {
        $offer = Offer::query()
            ->with('list')
            ->where('key', $key)
            ->where('status', OfferStatus::Published)
            ->where('automatic_page_enabled', true)
            ->first();
        abort_if($offer === null, 404);

        return $offer;
    }

    private function render(
        Request $request,
        Offer $offer,
        LeadMagnetLiveTagProvider $provider,
        AcceptedSourceTag $sources,
        ThemePageResponse $themePage,
    ): Response {
        $locale = app()->getLocale();
        $copy = app(OfferTextResolver::class)->forOffer($offer, $locale);
        $html = $provider->renderOffer(
            $offer,
            LiveTokenRenderContext::frontend($locale, url: $request->fullUrl()),
            'default',
            $sources->fromRequest($offer, $request),
            true,
        );
        $private = $request->attributes->get(PrivateNewsletterFeedback::ATTRIBUTE) === true;
        $robots = $private || $offer->exclude_from_search_engines ? 'noindex, nofollow' : 'index, follow';
        $response = $themePage->make(
            $copy['heading'],
            $html,
            $locale,
            ['description' => $offer->description, 'robots' => $robots],
        );

        if ($private) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
