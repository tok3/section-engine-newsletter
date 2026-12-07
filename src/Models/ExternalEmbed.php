<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Tok3\SectionEngineAudience\Database\Factories\ExternalEmbedFactory;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

/**
 * @property int $id
 * @property int $list_id
 * @property string $key
 * @property string $name
 * @property array<int, string> $allowed_origins
 * @property string $locale
 * @property string|null $return_url
 * @property bool $active
 */
class ExternalEmbed extends Model
{
    /** @use HasFactory<ExternalEmbedFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'section_engine_audience_external_embeds';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'allowed_origins' => 'array',
        ];
    }

    protected static function newFactory(): ExternalEmbedFactory
    {
        return ExternalEmbedFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /** @return BelongsTo<NewsletterList, $this> */
    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id')->withTrashed();
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'external_embed_id');
    }

    public function allowsOrigin(?string $origin): bool
    {
        $normalized = ExternalOrigin::normalize($origin);
        if ($normalized === null) {
            return false;
        }

        return collect($this->allowed_origins)
            ->map(fn (string $allowed): ?string => ExternalOrigin::normalize($allowed))
            ->contains($normalized);
    }

    public function allowsPageUrl(?string $url): bool
    {
        $origin = ExternalOrigin::fromPageUrl($url);

        return $origin !== null && $this->allowsOrigin($origin);
    }
}
