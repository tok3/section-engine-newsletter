<?php

namespace Tok3\SectionEngineAudience\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

final class ExternalEmbedCors
{
    public const ORIGIN_ATTRIBUTE = 'section-engine-audience.external-origin';

    public function handle(Request $request, Closure $next): Response
    {
        $embed = $request->route('embed');
        if (is_string($embed)) {
            $embed = ExternalEmbed::query()
                ->where((new ExternalEmbed)->getRouteKeyName(), $embed)
                ->firstOrFail();
            $request->route()?->setParameter('embed', $embed);
        }
        abort_unless($embed instanceof ExternalEmbed, 404);
        abort_unless($embed->active && ! $embed->trashed(), 404);
        abort_unless($embed->list->active && ! $embed->list->trashed(), 404);

        $origin = ExternalOrigin::normalize($request->headers->get('Origin'));
        abort_unless($origin !== null && $embed->allowsOrigin($origin), 404);
        $request->attributes->set(self::ORIGIN_ATTRIBUTE, $origin);

        $response = $request->isMethod('OPTIONS') ? response()->noContent() : $next($request);
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Accept, Content-Type');
        $response->headers->set('Vary', 'Origin');

        return $response;
    }
}
