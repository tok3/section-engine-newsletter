<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\UnsubscribeSubscription;
use Tok3\SectionEngineAudience\Support\SafeSourceUrl;

class UnsubscribeController
{
    public function show(Subscription $subscription, ThemePageResponse $themePage): Response
    {
        $title = __('section-engine-audience::newsletter.unsubscribe_title', [], $subscription->source_locale);
        $html = view('section-engine-audience::pages.unsubscribe', [
            'subscription' => $subscription,
            'title' => $title,
            'text' => __('section-engine-audience::newsletter.unsubscribe_text', [], $subscription->source_locale),
            'buttonLabel' => __('section-engine-audience::newsletter.unsubscribe', [], $subscription->source_locale),
        ])->render();

        return $this->secure($themePage->make($title, $html, $subscription->source_locale, ['robots' => 'noindex, nofollow']));
    }

    public function unsubscribe(Request $request, Subscription $subscription, UnsubscribeSubscription $service, ThemePageResponse $themePage, SafeSourceUrl $safeSourceUrl): Response
    {
        $service->handle($subscription, $request);

        return $this->resultPage($subscription, $themePage, $safeSourceUrl);
    }

    public function oneClick(Request $request, Subscription $subscription, UnsubscribeSubscription $service, ThemePageResponse $themePage, SafeSourceUrl $safeSourceUrl): Response
    {
        $request->validate(['List-Unsubscribe' => ['required', 'in:One-Click']]);
        $service->handle($subscription, $request);

        return $this->resultPage($subscription, $themePage, $safeSourceUrl);
    }

    private function resultPage(Subscription $subscription, ThemePageResponse $themePage, SafeSourceUrl $safeSourceUrl): Response
    {
        $title = __('section-engine-audience::newsletter.unsubscribed_title', [], $subscription->source_locale);
        $message = __('section-engine-audience::newsletter.unsubscribed', [], $subscription->source_locale);
        $returnUrl = $safeSourceUrl->get($subscription->source_url);
        $html = view('section-engine-audience::pages.result', [
            'title' => $title,
            'message' => $message,
            'returnUrl' => $returnUrl,
            'returnLabel' => __('section-engine-audience::newsletter.return_to_site', [], $subscription->source_locale),
        ])->render();

        return $this->secure($themePage->make($title, $html, $subscription->source_locale, ['robots' => 'noindex, nofollow']));
    }

    private function secure(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
