<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Events\SubscriptionConfirmed;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Support\FormContext;
use Tok3\SectionEngineAudience\Support\ListBranding;
use Tok3\SectionEngineAudience\Support\ListTextDefaults;
use Tok3\SectionEngineAudience\Support\SafeSourceUrl;

class ConfirmController
{
    public function show(Subscription $subscription, string $token, ThemePageResponse $themePage): Response
    {
        if (! $this->validToken($subscription, $token)) {
            return $this->resultPage(
                $themePage,
                __('section-engine-audience::newsletter.invalid_title', [], $subscription->source_locale),
                __('section-engine-audience::newsletter.invalid_confirmation', [], $subscription->source_locale),
                $subscription->source_locale,
                $subscription,
                404,
            );
        }

        $expired = $subscription->confirmation_expires_at?->isPast() ?? true;
        $form = null;
        if ($expired) {
            $context = app(FormContext::class);
            $data = $context->create($subscription->list, LiveTokenRenderContext::frontend($subscription->source_locale, url: request()->url()), $subscription->tag);
            $form = view('section-engine-audience::form.default', [
                'list' => $subscription->list, 'data' => $data, 'encryptedContext' => $context->encrypt($data), 'preview' => false,
                'variant' => 'default', 'includeScript' => false, 'consent' => FormContext::localized($subscription->list->consent_text, $subscription->source_locale, ListTextDefaults::forLocale($subscription->source_locale)['consent_text']),
                'includeStyles' => false, 'checkboxLabel' => __('section-engine-audience::newsletter.checkbox', [], $subscription->source_locale), 'feedback' => [],
            ])->render();
        }
        if ($subscription->status === SubscriptionStatus::Confirmed) {
            return $this->alreadyConfirmedPage($themePage, $subscription);
        }

        $html = view('section-engine-audience::pages.confirm', [
            'subscription' => $subscription,
            'token' => $token,
            'expired' => $expired,
            'form' => $form,
            'title' => $expired
                ? __('section-engine-audience::newsletter.expired_title', [], $subscription->source_locale)
                : __('section-engine-audience::newsletter.confirm_title', [], $subscription->source_locale),
            'text' => __('section-engine-audience::newsletter.confirm_text', [], $subscription->source_locale),
            'expiredMessage' => __('section-engine-audience::newsletter.expired', [], $subscription->source_locale),
            'confirmLabel' => __('section-engine-audience::newsletter.confirm_button', [], $subscription->source_locale),
            'branding' => app(ListBranding::class)->forList($subscription->list, $subscription->source_locale),
        ])->render();

        return $this->secure($themePage->make(
            $expired
                ? __('section-engine-audience::newsletter.expired_title', [], $subscription->source_locale)
                : __('section-engine-audience::newsletter.confirm_title', [], $subscription->source_locale),
            $html,
            $subscription->source_locale,
            ['status' => $expired ? 410 : 200, 'robots' => 'noindex, nofollow'],
        ));
    }

    public function confirm(Request $request, Subscription $subscription, string $token, ThemePageResponse $themePage, SafeSourceUrl $safeSourceUrl): Response|RedirectResponse
    {
        return DB::transaction(function () use ($request, $subscription, $token, $themePage, $safeSourceUrl): Response|RedirectResponse {
            $subscription = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            if (! $this->validToken($subscription, $token)) {
                return $this->resultPage(
                    $themePage,
                    __('section-engine-audience::newsletter.invalid_title', [], $subscription->source_locale),
                    __('section-engine-audience::newsletter.invalid_confirmation', [], $subscription->source_locale),
                    $subscription->source_locale,
                    $subscription,
                    404,
                );
            }
            if ($subscription->confirmation_expires_at?->isPast() ?? true) {
                return $this->resultPage(
                    $themePage,
                    __('section-engine-audience::newsletter.expired_title', [], $subscription->source_locale),
                    __('section-engine-audience::newsletter.expired', [], $subscription->source_locale),
                    $subscription->source_locale,
                    $subscription,
                    410,
                );
            }
            $alreadyConfirmed = $subscription->status === SubscriptionStatus::Confirmed;
            if ($subscription->status === SubscriptionStatus::Pending) {
                $subscription->update(['status' => SubscriptionStatus::Confirmed, 'confirmed_at' => now(), 'confirmed_ip' => $request->ip(), 'confirmed_user_agent' => $request->userAgent()]);
                $subscription->events()->create([
                    'type' => 'confirmed', 'tag' => $subscription->tag, 'source_page_id' => $subscription->source_page_id,
                    'source_url' => $subscription->source_url, 'ip' => $request->ip(), 'user_agent' => $request->userAgent(),
                ]);
                DB::afterCommit(fn () => SubscriptionConfirmed::dispatch($subscription));
            }

            if ($alreadyConfirmed) {
                return $this->alreadyConfirmedPage($themePage, $subscription);
            }

            if ($sourceUrl = $this->returnUrl($subscription, $safeSourceUrl, preferSource: true)) {
                $target = preg_replace('/#.*$/', '', $sourceUrl).'#newsletter-'.rawurlencode($subscription->list->key);

                return redirect()->to($target)->with('section-engine-audience.confirmed', $subscription->list->key);
            }

            return $this->resultPage(
                $themePage,
                __('section-engine-audience::newsletter.confirmed_title', [], $subscription->source_locale),
                __('section-engine-audience::newsletter.confirmed_text', [], $subscription->source_locale),
                $subscription->source_locale,
                $subscription,
                returnUrl: $this->returnUrl($subscription, $safeSourceUrl),
                returnLabel: __('section-engine-audience::newsletter.return_to_site', [], $subscription->source_locale),
            );
        });
    }

    private function alreadyConfirmedPage(ThemePageResponse $themePage, Subscription $subscription): Response
    {
        return $this->resultPage(
            $themePage,
            __('section-engine-audience::newsletter.already_confirmed_title', [], $subscription->source_locale),
            __('section-engine-audience::newsletter.already_confirmed_text', [], $subscription->source_locale),
            $subscription->source_locale,
            $subscription,
            returnUrl: $this->returnUrl($subscription, app(SafeSourceUrl::class)) ?? url('/'),
            returnLabel: __('section-engine-audience::newsletter.return_to_site', [], $subscription->source_locale),
        );
    }

    private function validToken(Subscription $subscription, string $token): bool
    {
        return hash_equals($subscription->confirmation_token_hash ?? '', hash('sha256', $token));
    }

    private function resultPage(
        ThemePageResponse $themePage,
        string $title,
        string $message,
        string $locale,
        Subscription $subscription,
        int $status = 200,
        ?string $returnUrl = null,
        ?string $returnLabel = null,
    ): Response {
        return $this->secure($themePage->make(
            $title,
            view('section-engine-audience::pages.result', [
                'title' => $title,
                'message' => $message,
                'returnUrl' => $returnUrl,
                'returnLabel' => $returnLabel,
                'list' => $subscription->list,
                'branding' => app(ListBranding::class)->forList($subscription->list, $locale),
            ])->render(),
            $locale,
            ['status' => $status, 'robots' => 'noindex, nofollow'],
        ));
    }

    private function returnUrl(Subscription $subscription, SafeSourceUrl $safeSourceUrl, bool $preferSource = false): ?string
    {
        $embed = $subscription->external_embed_id === null ? null : $subscription->externalEmbed;
        $allowedOrigins = $embed === null ? [] : $embed->allowed_origins;
        $source = $safeSourceUrl->get($subscription->source_url, $allowedOrigins);
        if ($preferSource && $source !== null) {
            return $source;
        }
        if ($embed && $embed->allowsPageUrl($embed->return_url)) {
            return $embed->return_url;
        }

        return $preferSource ? $source : null;
    }

    private function secure(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
