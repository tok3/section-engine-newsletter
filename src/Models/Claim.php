<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Tok3\SectionEngineAudience\Database\Factories\ClaimFactory;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\ConsentMode;

/**
 * @property int $id
 * @property int $contact_id
 * @property int $offer_id
 * @property int|null $subscription_id
 * @property ClaimStatus $status
 * @property string|null $pending_key
 * @property string $locale
 * @property string $offer_key_snapshot
 * @property string $offer_title_snapshot
 * @property string|null $source_tag
 * @property string|null $source_url
 * @property string|null $confirmation_token_hash
 * @property CarbonImmutable|null $confirmation_expires_at
 * @property CarbonImmutable $requested_at
 * @property CarbonImmutable|null $confirmed_at
 * @property string|null $fulfilment_key
 * @property CarbonImmutable|null $fulfilled_at
 * @property CarbonImmutable|null $expired_at
 * @property string|null $confirmed_ip
 * @property string|null $confirmed_user_agent
 * @property Contact $contact
 * @property Offer $offer
 * @property AccessGrant|null $accessGrant
 * @property Delivery|null $delivery
 */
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

    /** @return HasMany<ClaimEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ClaimEvent::class)->orderBy('id');
    }
}
