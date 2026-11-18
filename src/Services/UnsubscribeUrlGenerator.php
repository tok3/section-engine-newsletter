<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\URL;
use Tok3\SectionEngineAudience\Models\Subscription;

final class UnsubscribeUrlGenerator
{
    public function for(Subscription $subscription): string
    {
        return URL::signedRoute('section-engine-audience.unsubscribe.show', ['subscription' => $subscription]);
    }
}
