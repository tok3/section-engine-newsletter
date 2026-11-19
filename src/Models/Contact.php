<?php

namespace Tok3\SectionEngineAudience\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Database\Factories\ContactFactory;
use Tok3\SectionEngineAudience\Events\ContactCreated;
use Tok3\SectionEngineAudience\Events\ContactDeleted;

/**
 * @property int $id
 * @property string $email
 * @property string $locale
 * @property string $public_reference
 * @property CarbonImmutable|null $verified_at
 * @property CarbonInterface $created_at
 */
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    protected $table = 'section_engine_audience_contacts';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (self $contact): void {
            $contact->public_reference ??= (string) Str::ulid();
        });
        static::created(fn (self $contact) => DB::afterCommit(fn () => ContactCreated::dispatch($contact)));
        static::deleted(fn (self $contact) => DB::afterCommit(fn () => ContactDeleted::dispatch($contact)));
    }

    protected function casts(): array
    {
        return ['verified_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): ContactFactory
    {
        return ContactFactory::new();
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalizeEmail($value));
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasMany<Claim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
