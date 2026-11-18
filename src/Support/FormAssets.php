<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Http\Request;

final class FormAssets
{
    /** @var \WeakMap<Request, array{script: bool, styles: bool}>|null */
    private static ?\WeakMap $assets = null;

    /** @return array{includeScript: bool, includeStyles: bool} */
    public function consume(bool $editorPreview): array
    {
        $assets = self::$assets ??= new \WeakMap;
        $state = $assets[request()] ?? ['script' => false, 'styles' => false];
        $includeScript = ! $editorPreview && ! $state['script'];
        $includeStyles = (bool) config('audience.styles', true) && ! $state['styles'];
        $assets[request()] = [
            'script' => $state['script'] || $includeScript,
            'styles' => $state['styles'] || $includeStyles,
        ];

        return compact('includeScript', 'includeStyles');
    }
}
