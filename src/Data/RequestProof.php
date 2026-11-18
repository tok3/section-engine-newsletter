<?php

namespace Tok3\SectionEngineAudience\Data;

use Illuminate\Http\Request;

final readonly class RequestProof
{
    public function __construct(public ?string $ip, public ?string $userAgent) {}

    public static function fromRequest(Request $request): self
    {
        return new self($request->ip(), $request->userAgent());
    }
}
