<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tok3\SectionEngineAudience\Database\Factories\AccessGrantFactory;

/**
 * @property int $id
 * @property int $claim_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $last_accessed_at
 * @property Claim $claim
 */
class AccessGrant extends Model
{
    /** @use HasFactory<AccessGrantFactory> */
    use HasFactory;

    protected $table = 'section_engine_audience_access_grants';

    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'last_accessed_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): AccessGrantFactory
    {
        return AccessGrantFactory::new();
    }

    /** @return BelongsTo<Claim, $this> */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }
}
