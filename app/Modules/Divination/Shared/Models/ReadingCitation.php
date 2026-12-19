<?php

namespace App\Modules\Divination\Shared\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingCitation extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'reading_id',
        'system_type',
        'canonical_code',
        'source_reference',
        'data_version',
        'created_at',
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }
}
