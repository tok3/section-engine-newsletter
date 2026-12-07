<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Response;

final class ExternalEmbedScriptController
{
    public function __invoke(): Response
    {
        $path = dirname(__DIR__, 3).'/resources/js/external-embed.js';
        $source = file_get_contents($path);
        abort_if($source === false, 404);

        return response($source, 200, [
            'Cache-Control' => 'public, max-age=3600',
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
