<?php

namespace Tok3\SectionEngineAudience\Actions\Claims;

use Illuminate\Support\Facades\DB;
use Tok3\SectionEngineAudience\Data\ClaimConfirmationResult;
use Tok3\SectionEngineAudience\Data\RequestProof;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;
use Tok3\SectionEngineAudience\Events\ClaimConfirmed;
use Tok3\SectionEngineAudience\Events\SubscriptionConfirmed;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\ClaimVerifier;

final readonly class ConfirmClaim
{
    public function __construct(private FulfilClaim $fulfilClaim) {}

    public function handle(Claim $claim, string $verifier, RequestProof $proof): ClaimConfirmationResult
    {
        return DB::transaction(function () use ($claim, $verifier, $proof): ClaimConfirmationResult {
            $locked = Claim::query()->with(['contact', 'subscription'])->whereKey($claim->getKey())->lockForUpdate()->firstOrFail();

            if (! ClaimVerifier::matches($verifier, $locked->confirmation_token_hash)) {
                return new ClaimConfirmationResult($locked, 'invalid');
            }
            if ($locked->confirmation_expires_at?->isPast() ?? true) {
                return new ClaimConfirmationResult($locked, 'expired');
            }
            if ($locked->status === ClaimStatus::Fulfilled) {
                return new ClaimConfirmationResult($locked, 'already_confirmed');
            }
            if (! in_array($locked->status, [ClaimStatus::Pending, ClaimStatus::Confirmed], true)) {
                return new ClaimConfirmationResult($locked, 'invalid');
            }

            if ($locked->status === ClaimStatus::Pending) {
                if ($locked->subscription?->status === SubscriptionStatus::Pending) {
                    $locked->subscription->forceFill([
                        'status' => SubscriptionStatus::Confirmed,
                        'confirmed_at' => now(),
                        'confirmed_ip' => $proof->ip,
                        'confirmed_user_agent' => $proof->userAgent,
                    ])->save();
                    $locked->subscription->events()->create([
                        'type' => 'confirmed',
                        'tag' => $locked->subscription->tag,
                        'source_page_id' => $locked->subscription->source_page_id,
                        'source_url' => $locked->subscription->source_url,
                        'ip' => $proof->ip,
                        'user_agent' => $proof->userAgent,
                        'meta' => ['combined_claim_confirmation' => true],
                    ]);
                    $subscription = $locked->subscription;
                    DB::afterCommit(fn () => SubscriptionConfirmed::dispatch($subscription->fresh()));
                }
                $locked->contact->forceFill(['verified_at' => $locked->contact->verified_at ?? now()])->save();
                $locked->forceFill([
                    'status' => ClaimStatus::Confirmed,
                    'confirmed_at' => now(),
                    'confirmed_ip' => $proof->ip,
                    'confirmed_user_agent' => $proof->userAgent,
                ])->save();
                $locked->events()->create([
                    'type' => 'confirmed',
                    'ip' => $proof->ip,
                    'user_agent' => $proof->userAgent,
                    'meta' => ['subscription_confirmed' => $locked->subscription?->status === SubscriptionStatus::Confirmed],
                ]);
                DB::afterCommit(fn () => ClaimConfirmed::dispatch($locked->fresh()));
            }

            $access = $this->fulfilClaim->handle($locked->fresh());

            return new ClaimConfirmationResult($locked->fresh(), 'confirmed', $access);
        }, 3);
    }
}
