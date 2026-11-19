<?php

namespace Tok3\SectionEngineAudience\Actions\Claims;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Tok3\SectionEngineAudience\Data\ClaimRequestResult;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Enums\SubscriptionEventType;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Events\ClaimRequested;
use Tok3\SectionEngineAudience\Events\SubscriptionRequested;
use Tok3\SectionEngineAudience\Mail\ConfirmClaimMail;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\Subscription;
use Tok3\SectionEngineAudience\Services\RequestSubscription;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;

final readonly class RequestClaim
{
    public function __construct(
        private FulfilClaim $fulfilClaim,
        private RequestSubscription $requestSubscription,
    ) {}

    public function handle(Offer $offer, OfferRequestData $input, RequestProof $proof): ClaimRequestResult
    {
        return DB::transaction(function () use ($offer, $input, $proof): ClaimRequestResult {
            $offer = Offer::query()->with('list')->whereKey($offer->getKey())->where('status', OfferStatus::Published)->lockForUpdate()->firstOrFail();
            $email = Contact::normalizeEmail($input->email);
            $contact = Contact::query()->firstOrCreate(['email' => $email], ['locale' => $input->locale]);
            $subscription = $offer->list_id === null ? null : Subscription::query()
                ->where('contact_id', $contact->id)
                ->where('list_id', $offer->list_id)
                ->lockForUpdate()
                ->first();
            $confirmedList = $subscription?->status === SubscriptionStatus::Confirmed;
            $verified = $contact->verified_at !== null || $confirmedList;
            if ($confirmedList && $contact->verified_at === null) {
                $contact->forceFill(['verified_at' => $subscription->confirmed_at ?? now()])->save();
            }

            $direct = match ($offer->consent_mode) {
                ConsentMode::ListRequired => $confirmedList,
                ConsentMode::ListOptional, ConsentMode::NoList => $verified,
            };
            $wantsList = $offer->consent_mode === ConsentMode::ListRequired
                || ($offer->consent_mode === ConsentMode::ListOptional && $input->subscribeToList);
            $pendingKey = hash_hmac('sha256', 'pending:'.$contact->id.':'.$offer->id, (string) config('app.key'));
            $claim = Claim::query()->where('pending_key', $pendingKey)->lockForUpdate()->first();
            $withinCooldown = $claim !== null
                && $claim->requested_at->isAfter(now()->subMinutes((int) config('audience.claim_resend_cooldown_minutes')));
            $verifier = $direct || $withinCooldown ? null : ClaimVerifier::issue();
            $now = now();
            $created = false;

            if ($claim === null) {
                $claim = Claim::query()->createOrFirst(['pending_key' => $pendingKey], [
                    'contact_id' => $contact->id,
                    'offer_id' => $offer->id,
                    'subscription_id' => null,
                    'status' => $direct ? ClaimStatus::Confirmed : ClaimStatus::Pending,
                    'source_page_id' => $input->sourcePageId,
                    'source_url' => $input->sourceUrl,
                    'locale' => $input->locale,
                    'source_tag' => $input->sourceTag ?: $offer->default_source_tag,
                    'offer_key_snapshot' => $offer->key,
                    'offer_title_snapshot' => $offer->title,
                    'list_key_snapshot' => $offer->list?->key,
                    'consent_mode_snapshot' => $offer->consent_mode,
                    'confirmation_token_hash' => $verifier === null ? null : ClaimVerifier::hash($verifier),
                    'confirmation_expires_at' => $verifier === null ? null : now()->addHours((int) config('audience.confirmation_ttl_hours')),
                    'requested_at' => $now,
                    'requested_ip' => $proof->ip,
                    'requested_user_agent' => $proof->userAgent,
                    'confirmed_at' => $direct ? $now : null,
                    'confirmed_ip' => $direct ? $proof->ip : null,
                    'confirmed_user_agent' => $direct ? $proof->userAgent : null,
                ]);
                $created = $claim->wasRecentlyCreated;
                if (! $created) {
                    $withinCooldown = $claim->requested_at->isAfter(now()->subMinutes((int) config('audience.claim_resend_cooldown_minutes')));
                    $verifier = $direct || $withinCooldown ? null : ClaimVerifier::issue();
                }
            }

            if (! $created && $direct) {
                $claim->forceFill([
                    'status' => ClaimStatus::Confirmed,
                    'confirmation_token_hash' => null,
                    'confirmation_expires_at' => null,
                    'confirmed_at' => $now,
                    'confirmed_ip' => $proof->ip,
                    'confirmed_user_agent' => $proof->userAgent,
                ])->save();
            } elseif (! $created && $verifier !== null) {
                $claim->forceFill([
                    'source_page_id' => $input->sourcePageId,
                    'source_url' => $input->sourceUrl,
                    'locale' => $input->locale,
                    'source_tag' => $input->sourceTag ?: $offer->default_source_tag,
                    'confirmation_token_hash' => ClaimVerifier::hash($verifier),
                    'confirmation_expires_at' => now()->addHours((int) config('audience.confirmation_ttl_hours')),
                    'requested_at' => $now,
                    'requested_ip' => $proof->ip,
                    'requested_user_agent' => $proof->userAgent,
                ])->save();
            }

            if ($wantsList && ! $confirmedList) {
                if ($direct) {
                    $subscription = $this->requestSeparateListConsent($offer, $input, $proof);
                } else {
                    $subscription = $this->prepareCombinedListConsent($offer, $contact, $subscription, $input, $proof, $verifier);
                }
                $claim->forceFill(['subscription_id' => $subscription->id])->save();
            } elseif ($confirmedList) {
                $claim->forceFill(['subscription_id' => $subscription->id])->save();
            }

            $claim->events()->create([
                'type' => 'requested',
                'ip' => $proof->ip,
                'user_agent' => $proof->userAgent,
                'meta' => [
                    'mail_requested' => $verifier !== null,
                    'direct_delivery' => $direct,
                    'source_url' => $input->sourceUrl,
                    'source_tag' => $claim->source_tag,
                    'locale' => $input->locale,
                    'consent_text_snapshot' => $wantsList ? $input->consentTextSnapshot : null,
                ],
            ]);
            DB::afterCommit(fn () => ClaimRequested::dispatch($claim->fresh()));

            if ($direct) {
                $claim->events()->create([
                    'type' => 'confirmed_via_existing_proof',
                    'ip' => $proof->ip,
                    'user_agent' => $proof->userAgent,
                    'meta' => ['verified_at' => $contact->verified_at?->toISOString()],
                ]);
                $access = $this->fulfilClaim->handle($claim);

                return new ClaimRequestResult($claim->fresh(), $access, false);
            }

            if ($verifier !== null) {
                $this->dispatchConfirmationMail($claim, $verifier, $proof);
            }

            return new ClaimRequestResult($claim->fresh(), null, $verifier !== null);
        }, 3);
    }

    private function requestSeparateListConsent(Offer $offer, OfferRequestData $input, RequestProof $proof): Subscription
    {
        $request = Request::create($input->sourceUrl ?? url('/'), 'POST', server: array_filter([
            'REMOTE_ADDR' => $proof->ip,
            'HTTP_USER_AGENT' => $proof->userAgent,
        ]));

        return $this->requestSubscription->handle($input->email, $this->subscriptionContext($offer, $input), $request);
    }

    private function prepareCombinedListConsent(
        Offer $offer,
        Contact $contact,
        ?Subscription $subscription,
        OfferRequestData $input,
        RequestProof $proof,
        ?string $verifier,
    ): Subscription {
        $isNew = $subscription === null;
        $resubscribe = $subscription?->status === SubscriptionStatus::Unsubscribed;
        $subscription ??= new Subscription(['contact_id' => $contact->id, 'list_id' => $offer->list_id]);
        $snapshot = (string) $input->consentTextSnapshot;
        $subscription->forceFill([
            'status' => SubscriptionStatus::Pending,
            'tag' => $input->sourceTag ?: $offer->default_source_tag,
            'source_page_id' => $input->sourcePageId,
            'source_url' => $input->sourceUrl,
            'source_locale' => $input->locale,
            'consent_text_snapshot' => $snapshot,
            'consent_hash' => hash('sha256', $snapshot),
            'requested_at' => now(),
            'last_requested_at' => now(),
            'requested_ip' => $proof->ip,
            'requested_user_agent' => $proof->userAgent,
            'confirmed_at' => null,
            'confirmed_ip' => null,
            'confirmed_user_agent' => null,
            'unsubscribed_at' => null,
            'unsubscribed_ip' => null,
            'confirmation_token_hash' => $verifier === null ? $subscription->confirmation_token_hash : ClaimVerifier::hash($verifier),
            'confirmation_expires_at' => $verifier === null ? $subscription->confirmation_expires_at : now()->addHours((int) config('audience.confirmation_ttl_hours')),
        ])->save();
        $subscription->events()->create([
            'type' => $resubscribe ? SubscriptionEventType::ResubscribeRequested : SubscriptionEventType::Requested,
            'tag' => $subscription->tag,
            'source_page_id' => $subscription->source_page_id,
            'source_url' => $subscription->source_url,
            'ip' => $proof->ip,
            'user_agent' => $proof->userAgent,
            'meta' => ['combined_claim_confirmation' => true, 'consent_text_snapshot' => $snapshot, 'consent_hash' => hash('sha256', $snapshot), 'locale' => $input->locale],
        ]);
        if ($isNew || $resubscribe) {
            DB::afterCommit(fn () => SubscriptionRequested::dispatch($subscription));
        }

        return $subscription;
    }

    /** @return array<string, mixed> */
    private function subscriptionContext(Offer $offer, OfferRequestData $input): array
    {
        return [
            'list' => $offer->list->key,
            'tag' => $input->sourceTag ?: $offer->default_source_tag,
            'page_id' => $input->sourcePageId,
            'url' => $input->sourceUrl ?? url('/'),
            'locale' => $input->locale,
            'consent_snapshot' => (string) $input->consentTextSnapshot,
        ];
    }

    private function dispatchConfirmationMail(Claim $claim, string $verifier, RequestProof $proof): void
    {
        DB::afterCommit(function () use ($claim, $verifier, $proof): void {
            try {
                $mail = (new ConfirmClaimMail($claim->id, $verifier, $proof->ip, $proof->userAgent))->locale($claim->locale);
                $pending = Mail::mailer(config('audience.mailer'))->to($claim->contact->email);
                $connection = config('audience.queue');
                if (is_string($connection) && $connection !== '') {
                    $pending->queue($mail->onConnection($connection));
                } else {
                    app()->terminating(fn () => $pending->send($mail));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
