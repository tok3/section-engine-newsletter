<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tok3\SectionEngineAudience\Database\Factories\AccessGrantFactory;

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
