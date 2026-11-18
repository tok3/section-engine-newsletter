<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Contracts\View\View;
use Tok3\SectionEngineAudience\Models\Subscriber;
use Tok3\SectionEngineAudience\Services\ManageSubscribers;

class ProofController
{
    public function __invoke(Subscriber $subscriber, ManageSubscribers $service): View
    {
        $service->authorize();

        return view('section-engine-audience::admin.proof', ['subscriber' => $subscriber->load('subscriptions.events', 'subscriptions.list')]);
    }
}
