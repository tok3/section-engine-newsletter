<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Actions\Claims\ConfirmClaim;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\AutomaticOfferPage;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;

final class ClaimConfirmationController
{
    public function __construct(private readonly AutomaticOfferPage $automaticPage) {}

    public function show(Claim $claim, string $verifier, ThemePageResponse $themePage): Response
    {
        if (! ClaimVerifier::matches($verifier, $claim->confirmation_token_hash)) {
            return $this->result($themePage, $claim, 'invalid', 404);
        }
        if ($claim->confirmation_expires_at?->isPast() ?? true) {
            return $this->result($themePage, $claim, 'expired', 410);
        }
        if ($claim->status === ClaimStatus::Fulfilled) {
            return $this->result($themePage, $claim, 'already_confirmed');
        }

        $copy = is_array($claim->offer->copy[$claim->locale] ?? null) ? $claim->offer->copy[$claim->locale] : [];
        $html = view('section-engine-audience::pages.claim-confirm', [
            'claim' => $claim,
            'verifier' => $verifier,
            'title' => __('section-engine-audience::offers.confirm_claim_title', [], $claim->locale),
            'text' => (string) ($copy['confirmation_intro'] ?? __('section-engine-audience::offers.confirmation_intro', ['offer' => $claim->offer_title_snapshot], $claim->locale)),
            'buttonText' => __('section-engine-audience::offers.confirm_claim_button', [], $claim->locale),
        ])->render();

        return $this->secure($themePage->make(
            __('section-engine-audience::offers.confirm_claim_title', [], $claim->locale),
            $html,
            $claim->locale,
            ['robots' => 'noindex, nofollow'],
        ));
    }

    public function confirm(
        Request $request,
        Claim $claim,
        string $verifier,
        ConfirmClaim $confirmClaim,
        ThemePageResponse $themePage,
    ): Response {
        $result = $confirmClaim->handle($claim, $verifier, RequestProof::fromRequest($request));
        $status = match ($result->status) {
            'invalid' => 404,
            'expired' => 410,
            default => 200,
        };

        return $this->result($themePage, $result->claim, $result->status, $status, $result->access?->url());
    }

    private function result(
        ThemePageResponse $themePage,
        Claim $claim,
        string $outcome,
        int $status = 200,
        ?string $accessUrl = null,
    ): Response {
        [$title, $message] = match ($outcome) {
            'confirmed' => [
                __('section-engine-audience::offers.claim_confirmed_title', [], $claim->locale),
                __('section-engine-audience::offers.claim_confirmed', [], $claim->locale),
            ],
            'already_confirmed' => [
                __('section-engine-audience::offers.claim_already_confirmed_title', [], $claim->locale),
                __('section-engine-audience::offers.claim_already_confirmed', [], $claim->locale),
            ],
            'expired' => [
                __('section-engine-audience::offers.claim_expired_title', [], $claim->locale),
                __('section-engine-audience::offers.claim_expired', [], $claim->locale),
            ],
            default => [
                __('section-engine-audience::offers.claim_invalid_title', [], $claim->locale),
                __('section-engine-audience::offers.claim_invalid', [], $claim->locale),
            ],
        };
        $copy = is_array($claim->offer->copy[$claim->locale] ?? null) ? $claim->offer->copy[$claim->locale] : [];
        if ($outcome === 'confirmed' && filled($copy['result_text'] ?? null)) {
            $message = (string) $copy['result_text'];
        }
        if ($outcome === 'already_confirmed') {
            $message .= ' '.match ($claim->delivery?->status) {
                DeliveryStatus::Succeeded => __('section-engine-audience::offers.claim_access_sent', [], $claim->locale),
                DeliveryStatus::Failed => __('section-engine-audience::offers.claim_access_failed', [], $claim->locale),
                default => __('section-engine-audience::offers.claim_access_pending', [], $claim->locale),
            };
        }
        $offerUrl = $outcome === 'already_confirmed'
            ? $this->automaticPage->availableUrl($claim->offer)
            : null;
        $returnUrl = $outcome === 'already_confirmed' ? ($offerUrl ?? url('/')) : null;
        $returnLabel = $outcome === 'already_confirmed'
            ? ($offerUrl === null
                ? __('section-engine-audience::newsletter.return_to_site', [], $claim->locale)
                : __('section-engine-audience::offers.request_again', [], $claim->locale))
            : null;
        $html = view('section-engine-audience::pages.claim-result', [
            'title' => $title,
            'message' => $message,
            'accessUrl' => $accessUrl,
            'buttonText' => (string) ($copy['button_text'] ?? __('section-engine-audience::offers.defaults.button_text', [], $claim->locale)),
            'returnUrl' => $returnUrl,
            'returnLabel' => $returnLabel,
        ])->render();

        return $this->secure($themePage->make($title, $html, $claim->locale, [
            'status' => $status,
            'robots' => 'noindex, nofollow',
        ]));
    }

    private function secure(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
