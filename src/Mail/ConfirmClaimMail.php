<?php

namespace Tok3\SectionEngineAudience\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SentMessage;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;
use Tok3\SectionEngineAudience\Support\MailBranding;

final class ConfirmClaimMail extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(
        public readonly int $claimId,
        public readonly string $verifier,
        private readonly ?string $proofIp,
        private readonly ?string $proofUserAgent,
    ) {
        $this->afterCommit();
    }

    public function build(): static
    {
        $claim = Claim::query()->with('offer')->findOrFail($this->claimId);
        $locale = $this->locale ?? $claim->locale;
        $copy = is_array($claim->offer->copy[$locale] ?? null) ? $claim->offer->copy[$locale] : [];

        return $this->subject((string) ($copy['confirmation_subject'] ?? __('section-engine-audience::offers.defaults.confirmation_subject', [], $locale)))
            ->markdown('section-engine-audience::mail.confirm-claim', [
                'offerTitle' => $claim->offer_title_snapshot,
                'intro' => (string) ($copy['confirmation_intro'] ?? __('section-engine-audience::offers.confirmation_intro', ['offer' => $claim->offer_title_snapshot], $locale)),
                'confirmationUrl' => route('section-engine-audience.claim.confirm.show', ['claim' => $claim, 'verifier' => $this->verifier]),
                'buttonText' => __('section-engine-audience::offers.confirm_claim_button', [], $locale),
            ] + app(MailBranding::class)->forLocale($locale));
    }

    /** @param Factory|Mailer|null $mailer */
    public function send($mailer): ?SentMessage
    {
        $claim = Claim::query()->find($this->claimId);
        if ($claim === null || ! ClaimVerifier::matches($this->verifier, $claim->confirmation_token_hash)) {
            return null;
        }

        $sent = parent::send($mailer);
        if ($sent !== null) {
            $claim->forceFill([
                'confirmation_mail_sent_at' => now(),
                'confirmation_mail_ip' => $this->proofIp,
                'confirmation_mail_user_agent' => $this->proofUserAgent,
            ])->save();
            $claim->events()->create([
                'type' => 'confirmation_sent',
                'ip' => $this->proofIp,
                'user_agent' => $this->proofUserAgent,
                'meta' => ['mailer' => $this->mailer, 'queued' => filled($this->connection)],
            ]);
        }

        return $sent;
    }
}
