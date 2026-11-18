<?php

namespace Tok3\SectionEngineAudience\Support;

use Tok3\SectionEngineAudience\Models\AccessGrant;

final readonly class IssuedAccessLink
{
    public function __construct(public AccessGrant $grant, public ?string $token) {}

    public function url(): ?string
    {
        if ($this->token === null) {
            return null;
        }

        return route('section-engine-audience.access', ['token' => $this->token]);
    }
}
