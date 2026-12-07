<?php

namespace Tok3\SectionEngineAudience\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

final class ValidExternalOrigin implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ExternalOrigin::normalize($value) === null) {
            $fail('section-engine-audience::admin.external_embeds.errors.origin')->translate();
        }
    }
}
