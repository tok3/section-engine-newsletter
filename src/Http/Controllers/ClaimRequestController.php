<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Tok3\SectionEngineAudience\Actions\Claims\RequestClaim;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Http\Requests\ClaimRequest;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\SafeSourceUrl;
use Tok3\SectionEngineAudience\Support\SignupLimiter;

final class ClaimRequestController
{
    public function __invoke(
        ClaimRequest $request,
        string $offer,
        SignupLimiter $limiter,
        RequestClaim $claims,
        SafeSourceUrl $safeSourceUrl,
    ): JsonResponse|RedirectResponse {
        $model = Offer::findPublishedByKey($offer);
        abort_if($model === null, 404);

        if ($limiter->allows($request, ['list' => 'offer:'.$model->id])) {
            $claims->handle($model, $request->offerData(), RequestProof::fromRequest($request));
        }

        $payload = [
            'status' => 'success',
            'title' => __('section-engine-audience::offers.request_success_title'),
            'message' => __('section-engine-audience::offers.request_success'),
        ];
        if ($request->expectsJson()) {
            return response()->json($payload)
                ->header('Cache-Control', 'no-store, private')
                ->header('Referrer-Policy', 'no-referrer')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $target = $safeSourceUrl->get((string) $request->offerContext['url']) ?? url('/');
        $instance = (int) $request->offerContext['instance'];
        $anchor = 'leadmagnet-'.$model->key.($instance === 0 ? '' : '-'.$instance);

        return redirect()->to(preg_replace('/#.*$/', '', $target).'#'.$anchor)
            ->with('section-engine-audience.claim.'.(string) $request->offerContext['form_id'], $payload + ['context' => $request->offerContext])
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'no-referrer',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
    }
}
