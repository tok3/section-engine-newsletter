<?php

namespace Tok3\SectionEngineAudience\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Tok3\SectionEngineAudience\Models\Contact;

class ContactDeleted
{
    use Dispatchable;

    public function __construct(public readonly Contact $contact) {}
}
