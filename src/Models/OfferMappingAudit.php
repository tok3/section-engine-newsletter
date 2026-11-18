<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $offer_id
 * @property string|null $actor_identifier
 * @property array<string, mixed>|null $before_mapping
 * @property array<string, mixed>|null $after_mapping
 */
class OfferMappingAudit extends Model
{
    public $timestamps = false;

    protected $table = 'section_engine_audience_offer_mapping_audits';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'before_mapping' => 'array',
            'after_mapping' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn () => throw new LogicException('Audience offer mapping audits are append-only.'));
        self::deleting(fn () => throw new LogicException('Audience offer mapping audits are append-only.'));
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
