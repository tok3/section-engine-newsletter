<?php

namespace Tok3\SectionEngineAudience\Data;

use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\IssuedAccessLink;

final readonly class ClaimConfirmationResult
{
    public function __construct(
        public Claim $claim,
        public string $status,
        public ?IssuedAccessLink $access = null,
    ) {}
}
