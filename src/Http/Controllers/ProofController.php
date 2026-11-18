<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Contracts\View\View;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Services\ManageContacts;

class ProofController
{
    public function __invoke(Contact $contact, ManageContacts $service): View
    {
        $service->authorize();

        return view('section-engine-audience::admin.proof', ['contact' => $contact->load('subscriptions.events', 'subscriptions.list', 'claims.offer', 'claims.delivery', 'claims.events')]);
    }
}
