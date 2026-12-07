<?php

namespace Tok3\SectionEngineAudience\Support;

use Tok3\SectionEngineAudience\Models\ExternalEmbed;

final class ExternalEmbedSnippet
{
    public function for(ExternalEmbed $embed): string
    {
        $key = e($embed->key);
        $fallbackUrl = e(route('section-engine-audience.external.show', $embed));
        $scriptUrl = e(route('section-engine-audience.external.script'));
        $label = e(__('section-engine-audience::newsletter.subscribe', [], $embed->locale));

        return <<<HTML
<audience-newsletter embed="{$key}">
    <a href="{$fallbackUrl}">{$label}</a>
</audience-newsletter>
<script defer src="{$scriptUrl}"></script>
HTML;
    }
}
