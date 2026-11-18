<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Http\Request;
use Tok3\SectionEngineAudience\Models\Offer;

final class AcceptedSourceTag
{
    public function fromRequest(Offer $offer, Request $request): ?string
    {
        $value = $request->query((string) config('audience.source_parameter', 'quelle'));
        if (! is_string($value) || $value === '' || mb_strlen($value) > 64 || preg_match('/[\x00-\x1F\x7F]/u', $value) === 1) {
            return null;
        }

        if (in_array($value, $offer->allowed_source_values ?? [], true)) {
            return $value;
        }

        $pattern = config('audience.source_pattern');
        if (is_string($pattern) && $pattern !== '' && @preg_match($pattern, $value) === 1) {
            return $value;
        }

        return null;
    }
}
