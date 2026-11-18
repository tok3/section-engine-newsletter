<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $claim_id
 * @property string $type
 * @property string|null $ip
 * @property string|null $user_agent
 * @property array<string, mixed>|null $meta
 * @property CarbonImmutable $created_at
 */
final class ClaimEvent extends Model
{
    public $timestamps = false;

    protected $table = 'section_engine_audience_claim_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        self::creating(fn (self $event) => $event->setAttribute('created_at', $event->getAttribute('created_at') ?? now()));
        self::updating(fn () => throw new LogicException('Audience claim proof events are append-only.'));
        self::deleting(fn () => throw new LogicException('Audience claim proof events are append-only.'));
    }

    /** @return BelongsTo<Claim, $this> */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }
}
