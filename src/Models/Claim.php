<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Tok3\SectionEngineAudience\Database\Factories\ClaimFactory;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;

class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    protected $table = 'section_engine_audience_claims';

    protected $guarded = [];

    protected $hidden = ['confirmation_token_hash'];

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'consent_mode_snapshot' => ConsentMode::class,
            'requested_at' => 'immutable_datetime',
            'confirmation_mail_sent_at' => 'immutable_datetime',
            'confirmation_expires_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'fulfilled_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
            'expired_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ClaimFactory
    {
        return ClaimFactory::new();
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class)->withTrashed();
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return HasOne<AccessGrant, $this> */
    public function accessGrant(): HasOne
    {
        return $this->hasOne(AccessGrant::class);
    }

    /** @return HasOne<Delivery, $this> */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }
}
