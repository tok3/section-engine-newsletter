<?php

namespace Tok3\SectionEngineAudience\Data;

use Tok3\SectionEngineAudience\Models\OfferTestRun;

final readonly class StartedOfferTestRun
{
    public function __construct(
        public OfferTestRun $run,
        public string $verifier,
    ) {}
}
