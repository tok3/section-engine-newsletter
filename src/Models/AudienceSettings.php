<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property array<string, array<string, string|null>>|null $offer_copy
 * @property string|null $mail_brand_name
 * @property string|null $mail_logo_path
 * @property int|null $mail_logo_width
 * @property string|null $mail_accent_color
 * @property array<string, string|null>|null $mail_footer
 */
class AudienceSettings extends Model
{
    protected $table = 'section_engine_audience_settings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'offer_copy' => 'array',
            'mail_logo_width' => 'integer',
            'mail_footer' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::query()->find(1) ?? new self(['id' => 1]);
    }
}
