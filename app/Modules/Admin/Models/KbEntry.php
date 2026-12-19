<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbEntry extends Model
{
    use HasUuids;

    protected $fillable = [
        'canonical_code',
        'system_type',
        'school',
        'published_version_id',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(KbEntryVersion::class)->orderByDesc('version_number');
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(KbEntryVersion::class, 'published_version_id');
    }
}
