<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Tok3\SectionEngineAudience\Database\Factories\NewsletterListFactory;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property array<string, string> $consent_text
 * @property array<string, string>|null $success_text
 * @property array<string, string>|null $confirmation_subject
 * @property array<string, string>|null $confirmation_intro
 * @property bool $active
 * @property string|null $brand_name
 * @property string|null $brand_logo_path
 * @property string|null $brand_accent_color
 */
class NewsletterList extends Model
{
    /** @use HasFactory<NewsletterListFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'section_engine_audience_lists';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'consent_text' => 'array',
            'success_text' => 'array',
            'confirmation_subject' => 'array',
            'confirmation_intro' => 'array',
        ];
    }

    protected static function newFactory(): NewsletterListFactory
    {
        return NewsletterListFactory::new();
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'list_id');
    }

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'list_id');
    }

    /** @return HasMany<ExternalEmbed, $this> */
    public function externalEmbeds(): HasMany
    {
        return $this->hasMany(ExternalEmbed::class, 'list_id');
    }
}
