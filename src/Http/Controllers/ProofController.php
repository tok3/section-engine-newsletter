<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Contracts\View\View;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Services\ManageContacts;
use Tok3\SectionEngineAudience\Support\ContactProofPresenter;

class ProofController
{
    public function __invoke(Contact $contact, ManageContacts $service, ContactProofPresenter $presenter): View
    {
        $service->authorize();

        return view('section-engine-audience::admin.proof', [
            'proof' => $presenter->present($contact),
        ]);
    }
}
