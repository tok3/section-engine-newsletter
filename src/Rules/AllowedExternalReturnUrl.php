<?php

namespace Tok3\SectionEngineAudience\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

final class AllowedExternalReturnUrl implements ValidationRule
{
    /** @param array<int, string> $allowedOrigins */
    public function __construct(private readonly array $allowedOrigins) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $origin = is_string($value) ? ExternalOrigin::fromPageUrl($value) : null;
        $allowed = collect($this->allowedOrigins)
            ->map(fn (string $allowed): ?string => ExternalOrigin::normalize($allowed))
            ->filter();
        if ($origin === null || ! $allowed->contains($origin)) {
            $fail('section-engine-audience::admin.external_embeds.errors.return_url')->translate();
        }
    }
}
