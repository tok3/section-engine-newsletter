<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;
use Tok3\SectionEngineAudience\Database\Factories\OfferFactory;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Services\OfferMappingAuditor;

/**
 * @property int $id
 * @property int|null $list_id
 * @property string $key
 * @property string $title
 * @property string|null $description
 * @property ConsentMode $consent_mode
 * @property string|null $default_source_tag
 * @property OfferStatus $status
 * @property array<string, mixed>|null $copy
 * @property DeliveryType $delivery_type
 * @property array<string, mixed> $delivery_config
 * @property int $access_lifetime_days
 * @property bool $automatic_page_enabled
 * @property bool $exclude_from_search_engines
 * @property array<int, string>|null $allowed_source_values
 * @property NewsletterList|null $list
 * @property int $claims_count
 * @property int $confirmed_claims_count
 */
class Offer extends Model
{
    /** @use HasFactory<OfferFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'section_engine_audience_offers';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'consent_mode' => ConsentMode::class,
            'delivery_type' => DeliveryType::class,
            'delivery_config' => 'array',
            'copy' => 'array',
            'allowed_source_values' => 'array',
            'status' => OfferStatus::class,
            'automatic_page_enabled' => 'boolean',
            'exclude_from_search_engines' => 'boolean',
            'access_lifetime_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $offer): void {
            if ($offer->consent_mode === ConsentMode::NoList && $offer->list_id !== null) {
                throw new LogicException('Offers without list consent cannot reference a list.');
            }

            if ($offer->consent_mode !== ConsentMode::NoList && $offer->list_id === null) {
                throw new LogicException('List consent modes require a list.');
            }
        });
        static::created(fn (self $offer) => app(OfferMappingAuditor::class)->recordCreated($offer));
        static::updated(fn (self $offer) => app(OfferMappingAuditor::class)->recordUpdated($offer));
    }

    protected static function newFactory(): OfferFactory
    {
        return OfferFactory::new();
    }

    public static function findPublishedByKey(string $key): ?self
    {
        return self::query()->where('key', $key)->where('status', OfferStatus::Published)->first();
    }

    /** @return BelongsTo<NewsletterList, $this> */
    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id')->withTrashed();
    }

    /** @return HasMany<Claim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
