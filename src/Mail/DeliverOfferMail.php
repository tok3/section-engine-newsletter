<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Support\MailBranding;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;

final class DeliverOfferMail extends Mailable
{
    use Queueable;

    public string $offerTitle;

    public string $intro;

    public string $buttonText;

    public string $accessUrl;

    private string $subjectLine;

    private string $audienceLocale;

    public function __construct(public readonly int $deliveryId, string $token)
    {
        $delivery = Delivery::query()->with('claim.offer')->findOrFail($deliveryId);
        $claim = $delivery->claim;
        $locale = $claim->locale;
        $this->audienceLocale = $locale;
        $copy = app(OfferTextResolver::class)->forOffer($claim->offer, $locale);
        $this->offerTitle = $claim->offer_title_snapshot;
        $this->intro = $copy['delivery_intro'];
        $this->buttonText = $copy['button_text'];
        $this->subjectLine = $copy['delivery_subject'];
        $this->accessUrl = route('section-engine-audience.access', ['token' => $token]);
        $this->locale($locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'section-engine-audience::mail.deliver-offer',
            with: app(MailBranding::class)->forLocale($this->audienceLocale),
        );
    }
}
