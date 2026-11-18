<?php

namespace Tok3\SectionEngineAudience\Actions\Contacts;

use Illuminate\Support\Facades\DB;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Suppression;

class EraseContact
{
    public function handle(Contact $contact): void
    {
        DB::transaction(function () use ($contact): void {
            if (config('audience.retain_suppression_hashes', false)) {
                Suppression::query()->firstOrCreate([
                    'email_hash' => hash_hmac('sha256', Contact::normalizeEmail($contact->email), (string) config('app.key')),
                ]);
            }

            $contact->delete();
        });
    }
}
