<?php

namespace Tok3\SectionEngineAudience\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Tok3\SectionEngineAudience\Actions\Delivery\DispatchDelivery;
use Tok3\SectionEngineAudience\Models\Delivery;

final class DeliverClaim implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly int $deliveryId, private readonly string $token) {}

    public function handle(DispatchDelivery $dispatchDelivery): void
    {
        $delivery = Delivery::query()->find($this->deliveryId);
        if ($delivery !== null) {
            $dispatchDelivery->handle($delivery, $this->token);
        }
    }
}
