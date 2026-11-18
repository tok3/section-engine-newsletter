<?php

namespace Tok3\SectionEngineAudience\Actions\Claims;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Events\ClaimFulfilled;
use Tok3\SectionEngineAudience\Jobs\DeliverClaim;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Support\AccessToken;
use Tok3\SectionEngineAudience\Support\IssuedAccessLink;

final class FulfilClaim
{
    public function handle(Claim $claim): IssuedAccessLink
    {
        return DB::transaction(function () use ($claim): IssuedAccessLink {
            $locked = Claim::query()->with(['accessGrant', 'delivery', 'offer'])->whereKey($claim->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->accessGrant !== null && $locked->delivery !== null && $locked->status === ClaimStatus::Fulfilled) {
                return new IssuedAccessLink($locked->accessGrant, null);
            }

            if ($locked->status !== ClaimStatus::Confirmed) {
                throw new DomainException('Only a confirmed claim can be fulfilled.');
            }

            if (! in_array($locked->offer->delivery_type, [DeliveryType::PrivateFile, DeliveryType::InternalRedirect], true)) {
                throw new DomainException('This delivery type is not available in the current rollout.');
            }

            $deliveryInput = DeliveryInput::validated($locked->offer->delivery_type, $locked->offer->delivery_config);
            $token = AccessToken::issue();
            $grant = $locked->accessGrant()->create([
                'token_hash' => AccessToken::hash($token),
                'expires_at' => now()->addDays($locked->offer->access_lifetime_days),
            ]);
            $delivery = $locked->delivery()->create([
                'type' => $deliveryInput->type,
                'status' => DeliveryStatus::Queued,
                'attempt_count' => 0,
            ]);
            $locked->forceFill([
                'status' => ClaimStatus::Fulfilled,
                'pending_key' => null,
                'fulfilment_key' => hash('sha256', (string) Str::uuid()),
                'fulfilled_at' => now(),
            ])->save();
            $locked->events()->create([
                'type' => 'fulfilled',
                'ip' => $locked->confirmed_ip,
                'user_agent' => $locked->confirmed_user_agent,
                'meta' => ['access_expires_at' => $grant->expires_at->toISOString(), 'delivery_id' => $delivery->id],
            ]);

            DB::afterCommit(function () use ($locked, $delivery, $token): void {
                ClaimFulfilled::dispatch($locked->fresh());
                $dispatch = DeliverClaim::dispatch($delivery->getKey(), $token);
                if (filled(config('audience.queue'))) {
                    $dispatch->onConnection((string) config('audience.queue'));
                }
            });

            return new IssuedAccessLink($grant, $token);
        });
    }
}
