<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Tok3\SectionEngineAudience\Support\MailBranding;

class OfferPreviewMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $offerTitle,
        public readonly string $audienceLocale,
        public readonly string $syntheticAccessUrl,
    ) {
        $this->locale($audienceLocale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('section-engine-audience::offers.test_mail_subject', ['offer' => $this->offerTitle], $this->audienceLocale));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'section-engine-audience::mail.offer-preview',
            with: app(MailBranding::class)->forLocale($this->audienceLocale),
        );
    }
}
