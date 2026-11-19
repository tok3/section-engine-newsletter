<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $offer_id
 * @property string $recipient
 * @property string $locale
 * @property string $confirmation_token_hash
 * @property string|null $access_token_hash
 * @property CarbonImmutable $confirmation_expires_at
 * @property CarbonImmutable|null $access_expires_at
 * @property CarbonImmutable|null $confirmed_at
 * @property Offer $offer
 */
final class OfferTestRun extends Model
{
    protected $table = 'section_engine_audience_offer_test_runs';

    protected $guarded = [];

    protected $hidden = ['confirmation_token_hash', 'access_token_hash'];

    protected function casts(): array
    {
        return [
            'confirmation_expires_at' => 'immutable_datetime',
            'access_expires_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
