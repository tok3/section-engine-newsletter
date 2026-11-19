<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Support\MailBranding;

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
        $copy = is_array($claim->offer->copy[$locale] ?? null) ? $claim->offer->copy[$locale] : [];
        $this->offerTitle = $claim->offer_title_snapshot;
        $this->intro = (string) ($copy['delivery_intro'] ?? __('section-engine-audience::offers.delivery_intro', ['offer' => $this->offerTitle], $locale));
        $this->buttonText = (string) ($copy['button_text'] ?? __('section-engine-audience::offers.defaults.button_text', [], $locale));
        $this->subjectLine = (string) ($copy['delivery_subject'] ?? __('section-engine-audience::offers.defaults.delivery_subject', [], $locale));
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
