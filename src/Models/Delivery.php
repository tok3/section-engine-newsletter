<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tok3\SectionEngineAudience\Database\Factories\DeliveryFactory;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryType;

/**
 * @property int $id
 * @property int $claim_id
 * @property DeliveryType $type
 * @property DeliveryStatus $status
 * @property int $attempt_count
 * @property CarbonImmutable|null $last_attempted_at
 * @property CarbonImmutable|null $succeeded_at
 * @property CarbonImmutable|null $failed_at
 * @property string|null $failure_summary
 * @property Claim $claim
 */
class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasFactory;

    protected $table = 'section_engine_audience_deliveries';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => DeliveryType::class,
            'status' => DeliveryStatus::class,
            'attempt_count' => 'integer',
            'last_attempted_at' => 'immutable_datetime',
            'succeeded_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): DeliveryFactory
    {
        return DeliveryFactory::new();
    }

    /** @return BelongsTo<Claim, $this> */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }
}
