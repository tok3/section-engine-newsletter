<?php

namespace Tok3\SectionEngineAudience\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Tok3\SectionEngineAudience\Models\Subscriber;

class SubscriberDeleted
{
    use Dispatchable;

    public function __construct(public readonly Subscriber $subscriber) {}
}
