<?php

namespace Tok3\SectionEngineAudience\Data;

use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\IssuedAccessLink;

final readonly class ClaimRequestResult
{
    public function __construct(
        public Claim $claim,
        public ?IssuedAccessLink $access,
        public bool $confirmationMailRequested,
    ) {}
}
