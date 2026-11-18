<?php

namespace Tok3\SectionEngineAudience\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Tok3\SectionEngineAudience\Models\Claim;

final class ClaimRequested
{
    use Dispatchable;

    public function __construct(public readonly Claim $claim) {}
}
