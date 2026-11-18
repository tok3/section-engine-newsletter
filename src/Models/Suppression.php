<?php

namespace Tok3\SectionEngineAudience\Models;

use Illuminate\Database\Eloquent\Model;

class Suppression extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'section_engine_audience_suppressions';

    protected $primaryKey = 'email_hash';

    protected $keyType = 'string';

    protected $guarded = [];
}
