<?php

namespace Tok3\SectionEngineAudience\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Tok3\SectionEngineAudience\Models\Subscription;

class SubscriptionUnsubscribed
{
    use Dispatchable;

    public function __construct(public readonly Subscription $subscription) {}
}
