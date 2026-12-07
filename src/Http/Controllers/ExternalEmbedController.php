<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\Http\Middleware\ExternalEmbedCors;
use Tok3\SectionEngineAudience\Http\Requests\ExternalSubscribeRequest;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Services\RequestSubscription;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;
use Tok3\SectionEngineAudience\Support\FormContext;
use Tok3\SectionEngineAudience\Support\ListBranding;
use Tok3\SectionEngineAudience\Support\ListTextDefaults;
use Tok3\SectionEngineAudience\Support\SignupLimiter;
use Tok3\SectionEngineAudience\Support\SignupResponse;

final class ExternalEmbedController
{
    public function show(ExternalEmbed $embed, ThemePageResponse $themePage): Response
    {
        $this->ensureAvailable($embed);
        $sourceUrl = $embed->allowsPageUrl($embed->return_url)
            ? (string) $embed->return_url
            : route('section-engine-audience.external.show', $embed);
        $form = $this->renderForm(
            $embed,
            $sourceUrl,
            route('section-engine-audience.subscribe'),
            includeStyles: false,
            includeCsrf: true,
        );
        $html = view('section-engine-audience::external.hosted', [
            'list' => $embed->list,
            'form' => $form,
            'branding' => app(ListBranding::class)->forList($embed->list, $embed->locale),
        ])->render();

        return $this->secure($themePage->make(
            $embed->list->name,
            $html,
            $embed->locale,
            ['robots' => 'noindex, nofollow'],
        ));
    }

    public function form(Request $request, ExternalEmbed $embed): Response
    {
        $page = $request->query('page');
        $origin = $request->attributes->get(ExternalEmbedCors::ORIGIN_ATTRIBUTE);
        if (! is_string($page)
            || ! is_string($origin)
            || ! $embed->allowsPageUrl($page)
            || ExternalOrigin::fromPageUrl($page) !== $origin) {
            abort(422, __('section-engine-audience::newsletter.invalid_form'));
        }

        return response($this->renderForm(
            $embed,
            $page,
            route('section-engine-audience.external.subscribe', $embed),
            includeStyles: true,
            includeCsrf: false,
        ))->header('Cache-Control', 'no-store, private');
    }

    public function subscribe(
        ExternalSubscribeRequest $request,
        ExternalEmbed $embed,
        SignupLimiter $limiter,
        RequestSubscription $subscriptions,
        SignupResponse $response,
    ): JsonResponse {
        if ($limiter->allows($request, $request->formContext)) {
            $subscriptions->handle($request->validated('email'), $request->formContext, $request);
        }

        $result = $response->respond($request, $request->formContext, (string) $request->validated('email'));
        abort_unless($result instanceof JsonResponse, 500);

        return $result;
    }

    private function ensureAvailable(ExternalEmbed $embed): void
    {
        abort_unless($embed->active && ! $embed->trashed(), 404);
        abort_unless($embed->list->active && ! $embed->list->trashed(), 404);
    }

    private function renderForm(
        ExternalEmbed $embed,
        string $sourceUrl,
        string $formAction,
        bool $includeStyles,
        bool $includeCsrf,
    ): string {
        $context = app(FormContext::class);
        $data = $context->createExternal($embed->list, $embed, $sourceUrl);

        return view('section-engine-audience::form.default', [
            'list' => $embed->list,
            'data' => $data,
            'encryptedContext' => $context->encrypt($data),
            'preview' => false,
            'variant' => 'default',
            'includeScript' => false,
            'includeStyles' => $includeStyles,
            'includeCsrf' => $includeCsrf,
            'formAction' => $formAction,
            'branding' => app(ListBranding::class)->forList($embed->list, $embed->locale),
            'consent' => FormContext::localized(
                $embed->list->consent_text,
                $embed->locale,
                ListTextDefaults::forLocale($embed->locale)['consent_text'],
            ),
            'checkboxLabel' => __('section-engine-audience::newsletter.checkbox', [], $embed->locale),
            'feedback' => [],
        ])->render();
    }

    private function secure(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
