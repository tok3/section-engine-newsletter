<?php

namespace Tok3\SectionEngineAudience\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Tok3\SectionEngineAudience\Models\Delivery;

final class DeliverySucceeded
{
    use Dispatchable;

    public function __construct(public readonly Delivery $delivery) {}
}
