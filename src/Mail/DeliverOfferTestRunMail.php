<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Support\MailBranding;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;
use Tok3\SectionEngineAudience\Support\PublicAppUrl;

final class DeliverOfferTestRunMail extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(
        public readonly int $testRunId,
        public readonly string $token,
    ) {}

    public function build(): static
    {
        $run = OfferTestRun::query()->with('offer')->findOrFail($this->testRunId);
        $copy = app(OfferTextResolver::class)->forOffer($run->offer, $run->locale);

        return $this->locale($run->locale)
            ->subject(__('section-engine-audience::offers.test_subject', ['subject' => $copy['delivery_subject']], $run->locale))
            ->markdown('section-engine-audience::mail.deliver-offer', [
                'offerTitle' => $run->offer->title,
                'intro' => __('section-engine-audience::offers.test_intro', ['text' => $copy['delivery_intro']], $run->locale),
                'accessUrl' => app(PublicAppUrl::class)->route('section-engine-audience.test-run.access', ['token' => $this->token]),
                'buttonText' => $copy['button_text'],
            ] + app(MailBranding::class)->forLocale($run->locale));
    }
}
