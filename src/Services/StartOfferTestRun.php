<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\StartedOfferTestRun;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Support\OfferTestToken;

final class StartOfferTestRun
{
    public function __construct(private readonly SendOfferTestRunMail $mail) {}

    public function handle(Offer $offer, Authenticatable $user, string $locale): StartedOfferTestRun
    {
        $email = data_get($user, 'email');
        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                'email' => __('section-engine-audience::offers.test_email_missing'),
            ]);
        }

        $verifier = OfferTestToken::issue();
        $run = DB::transaction(fn (): OfferTestRun => OfferTestRun::query()->create([
            'offer_id' => $offer->getKey(),
            'recipient' => mb_strtolower(trim($email)),
            'locale' => $locale,
            'confirmation_token_hash' => OfferTestToken::hashConfirmation($verifier),
            'confirmation_expires_at' => now()->addHours((int) config('audience.confirmation_ttl_hours', 48)),
        ]));
        $this->mail->confirmation($run, $verifier);

        return new StartedOfferTestRun($run, $verifier);
    }
}
