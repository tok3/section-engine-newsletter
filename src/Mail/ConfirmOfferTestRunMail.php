<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Support\MailBranding;
use Tok3\SectionEngineAudience\Support\OfferTextResolver;
use Tok3\SectionEngineAudience\Support\PublicAppUrl;

final class ConfirmOfferTestRunMail extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(
        public readonly int $testRunId,
        public readonly string $verifier,
    ) {}

    public function build(): static
    {
        $run = OfferTestRun::query()->with('offer')->findOrFail($this->testRunId);
        $copy = app(OfferTextResolver::class)->forOffer($run->offer, $run->locale);

        return $this->locale($run->locale)
            ->subject(__('section-engine-audience::offers.test_subject', ['subject' => $copy['confirmation_subject']], $run->locale))
            ->markdown('section-engine-audience::mail.confirm-claim', [
                'offerTitle' => $run->offer->title,
                'intro' => __('section-engine-audience::offers.test_intro', ['text' => $copy['confirmation_intro']], $run->locale),
                'confirmationUrl' => app(PublicAppUrl::class)->route('section-engine-audience.test-run.confirm.show', [
                    'testRun' => $run,
                    'verifier' => $this->verifier,
                ]),
                'buttonText' => __('section-engine-audience::offers.confirm_claim_button', [], $run->locale),
            ] + app(MailBranding::class)->forLocale($run->locale));
    }
}
