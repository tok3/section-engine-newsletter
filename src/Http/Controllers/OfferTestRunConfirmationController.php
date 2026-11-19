<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Services\SendOfferTestRunMail;
use Tok3\SectionEngineAudience\Support\OfferTestToken;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;

final class OfferTestRunConfirmationController
{
    public function show(OfferTestRun $testRun, string $verifier, ThemePageResponse $themePage): Response
    {
        if (! OfferTestToken::matchesConfirmation($verifier, $testRun->confirmation_token_hash)) {
            abort(404);
        }
        if ($testRun->confirmation_expires_at->isPast()) {
            return $this->result($testRun, $themePage, 'expired', 410);
        }
        if ($testRun->confirmed_at !== null) {
            return $this->result($testRun, $themePage, 'already_confirmed');
        }

        $copy = app(OfferTextResolver::class)->forOffer($testRun->offer, $testRun->locale);
        $title = __('section-engine-audience::offers.test_confirm_title', [], $testRun->locale);
        $html = view('section-engine-audience::pages.claim-confirm', [
            'title' => $title,
            'text' => __('section-engine-audience::offers.test_intro', ['text' => $copy['confirmation_intro']], $testRun->locale),
            'buttonText' => __('section-engine-audience::offers.confirm_claim_button', [], $testRun->locale),
            'action' => route('section-engine-audience.test-run.confirm', ['testRun' => $testRun, 'verifier' => $verifier]),
        ])->render();

        return $this->secure($themePage->make($title, $html, $testRun->locale, [
            'robots' => 'noindex, nofollow',
        ]));
    }

    public function confirm(
        Request $request,
        OfferTestRun $testRun,
        string $verifier,
        ThemePageResponse $themePage,
        SendOfferTestRunMail $mail,
    ): Response {
        if (! OfferTestToken::matchesConfirmation($verifier, $testRun->confirmation_token_hash)) {
            abort(404);
        }
        if ($testRun->confirmation_expires_at->isPast()) {
            return $this->result($testRun, $themePage, 'expired', 410);
        }
        if ($testRun->confirmed_at !== null) {
            return $this->result($testRun, $themePage, 'already_confirmed');
        }

        $token = OfferTestToken::issue();
        $confirmed = DB::transaction(function () use ($testRun, $verifier, $token): ?OfferTestRun {
            $locked = OfferTestRun::query()->with('offer')->whereKey($testRun->getKey())->lockForUpdate()->firstOrFail();
            if (! OfferTestToken::matchesConfirmation($verifier, $locked->confirmation_token_hash)
                || $locked->confirmation_expires_at->isPast()
                || $locked->confirmed_at !== null) {
                return null;
            }

            $locked->forceFill([
                'confirmed_at' => now(),
                'access_token_hash' => OfferTestToken::hashAccess($token),
                'access_expires_at' => now()->addDays($locked->offer->access_lifetime_days),
            ])->save();

            return $locked;
        });

        if ($confirmed === null) {
            return $this->result($testRun->fresh(), $themePage, 'already_confirmed');
        }
        $mail->delivery($confirmed, $token);

        return $this->result(
            $confirmed,
            $themePage,
            'confirmed',
            accessUrl: route('section-engine-audience.test-run.access', ['token' => $token]),
        );
    }

    private function result(
        OfferTestRun $run,
        ThemePageResponse $themePage,
        string $outcome,
        int $status = 200,
        ?string $accessUrl = null,
    ): Response {
        [$title, $message] = match ($outcome) {
            'confirmed' => [
                __('section-engine-audience::offers.test_confirmed_title', [], $run->locale),
                __('section-engine-audience::offers.test_confirmed', [], $run->locale),
            ],
            'already_confirmed' => [
                __('section-engine-audience::offers.claim_already_confirmed_title', [], $run->locale),
                __('section-engine-audience::offers.test_already_confirmed', [], $run->locale),
            ],
            default => [
                __('section-engine-audience::offers.claim_expired_title', [], $run->locale),
                __('section-engine-audience::offers.claim_expired', [], $run->locale),
            ],
        };
        $copy = app(OfferTextResolver::class)->forOffer($run->offer, $run->locale);
        $html = view('section-engine-audience::pages.claim-result', [
            'title' => $title,
            'message' => $message,
            'accessUrl' => $accessUrl,
            'buttonText' => $copy['button_text'],
            'returnUrl' => null,
            'returnLabel' => null,
        ])->render();

        return $this->secure($themePage->make($title, $html, $run->locale, [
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
