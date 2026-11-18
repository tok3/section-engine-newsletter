<?php

namespace Tok3\SectionEngineAudience\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;

/** @extends Factory<Delivery> */
class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    public function definition(): array
    {
        return [
            'claim_id' => Claim::factory(),
            'type' => DeliveryType::PrivateFile,
            'status' => DeliveryStatus::Queued,
            'attempt_count' => 0,
            'last_attempted_at' => null,
            'succeeded_at' => null,
            'failed_at' => null,
            'failure_summary' => null,
        ];
    }
}
