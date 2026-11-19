<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Facades\Mail;
use Tok3\SectionEngineAudience\Mail\ConfirmOfferTestRunMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferTestRunMail;
use Tok3\SectionEngineAudience\Models\OfferTestRun;

final class SendOfferTestRunMail
{
    public function confirmation(OfferTestRun $run, string $verifier): void
    {
        $this->dispatch($run, new ConfirmOfferTestRunMail($run->getKey(), $verifier));
    }

    public function delivery(OfferTestRun $run, string $token): void
    {
        $this->dispatch($run, new DeliverOfferTestRunMail($run->getKey(), $token));
    }

    private function dispatch(OfferTestRun $run, ConfirmOfferTestRunMail|DeliverOfferTestRunMail $mail): void
    {
        $pending = Mail::mailer(filled(config('audience.mailer')) ? (string) config('audience.mailer') : null)
            ->to($run->recipient);
        $connection = config('audience.queue');

        if (is_string($connection) && $connection !== '') {
            $pending->queue($mail->onConnection($connection));

            return;
        }

        $pending->send($mail);
    }
}
