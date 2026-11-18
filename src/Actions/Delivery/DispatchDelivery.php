<?php

namespace Tok3\SectionEngineAudience\Actions\Delivery;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Events\DeliveryFailed;
use Tok3\SectionEngineAudience\Events\DeliverySucceeded;
use Tok3\SectionEngineAudience\Mail\DeliverOfferMail;
use Tok3\SectionEngineAudience\Models\Delivery;
use Tok3\SectionEngineAudience\Support\AccessToken;

final class DispatchDelivery
{
    public function handle(Delivery $delivery, string $token): void
    {
        $attempt = DB::transaction(function () use ($delivery, $token): ?Delivery {
            $locked = Delivery::query()->with('claim.accessGrant')->whereKey($delivery->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === DeliveryStatus::Succeeded) {
                return null;
            }

            if ($locked->status === DeliveryStatus::Running
                && $locked->last_attempted_at !== null
                && $locked->last_attempted_at->isAfter(now()->subMinutes((int) config('audience.delivery_lease_minutes', 10)))) {
                return null;
            }

            $grant = $locked->claim->accessGrant;
            if ($grant === null || ! AccessToken::matches($token, $grant->token_hash)) {
                throw new DomainException('Delivery access token does not match its grant.');
            }

            $locked->forceFill([
                'status' => DeliveryStatus::Running,
                'attempt_count' => $locked->attempt_count + 1,
                'last_attempted_at' => now(),
                'failed_at' => null,
                'failure_summary' => null,
            ])->save();

            return $locked;
        });

        if ($attempt === null) {
            return;
        }

        try {
            $mailer = Mail::mailer(filled(config('audience.mailer')) ? (string) config('audience.mailer') : null);
            $mailer->to($attempt->claim->contact->email)->send(new DeliverOfferMail($attempt->getKey(), $token));
        } catch (Throwable $exception) {
            DB::transaction(function () use ($attempt, $exception): void {
                $failed = Delivery::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
                $failed->forceFill([
                    'status' => DeliveryStatus::Failed,
                    'failed_at' => now(),
                    'failure_summary' => 'Delivery failed ('.class_basename($exception).').',
                ])->save();
                $failed->claim->events()->create([
                    'type' => 'delivery_failed',
                    'meta' => ['delivery_id' => $failed->id, 'attempt_count' => $failed->attempt_count, 'failure_summary' => $failed->failure_summary],
                ]);
                DB::afterCommit(fn () => DeliveryFailed::dispatch($failed->fresh()));
            });

            throw $exception;
        }

        DB::transaction(function () use ($attempt): void {
            $succeeded = Delivery::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $succeeded->forceFill([
                'status' => DeliveryStatus::Succeeded,
                'succeeded_at' => now(),
                'failed_at' => null,
                'failure_summary' => null,
            ])->save();
            $succeeded->claim->events()->create([
                'type' => 'delivery_succeeded',
                'meta' => ['delivery_id' => $succeeded->id, 'attempt_count' => $succeeded->attempt_count],
            ]);
            DB::afterCommit(fn () => DeliverySucceeded::dispatch($succeeded->fresh()));
        });
    }
}
