<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\Mail;
use Tok3\SectionEngineAudience\Mail\OfferPreviewMail;
use Tok3\SectionEngineAudience\Models\Offer;

class SendOfferTestMail
{
    public function handle(Offer $offer, string $email, string $locale): void
    {
        Mail::mailer(config('audience.mailer'))
            ->to($email)
            ->send(new OfferPreviewMail($offer->title, $locale, 'https://example.test/angebot/test-zugriff'));
    }
}
