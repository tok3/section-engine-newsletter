<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\Mail;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Mail\OfferPreviewMail;
use Tok3\SectionEngineAudience\Models\Offer;

class SendOfferTestMail
{
    public function __construct(private readonly ExternalUrlBuilder $externalUrlBuilder) {}

    public function handle(Offer $offer, string $email, string $locale): void
    {
        $syntheticUrl = $offer->delivery_type === DeliveryType::ExternalRedirect
            ? $this->externalUrlBuilder->preview($offer)
            : 'https://example.test/angebot/test-zugriff';
        Mail::mailer(config('audience.mailer'))
            ->to($email)
            ->send(new OfferPreviewMail($offer->title, $locale, $syntheticUrl));
    }
}
