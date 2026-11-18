<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Tok3\SectionEngineAudience\Http\Requests\SubscribeRequest;
use Tok3\SectionEngineAudience\Services\RequestSubscription;
use Tok3\SectionEngineAudience\Support\SignupLimiter;
use Tok3\SectionEngineAudience\Support\SignupResponse;

class SubscribeController
{
    public function __invoke(SubscribeRequest $request, SignupLimiter $limiter, RequestSubscription $subscriptions, SignupResponse $response): JsonResponse|RedirectResponse
    {
        if ($limiter->allows($request, $request->formContext)) {
            $subscriptions->handle($request->validated('email'), $request->formContext, $request);
        }

        return $response->respond($request, $request->formContext, (string) $request->validated('email'));
    }
}
