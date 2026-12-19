<?php

namespace App\Modules\Divination\Shared\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reading extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'reading_type',
        'school',
        'data_version',
        'locale',
        'input_snapshot_json',
        'computed_facts_json',
        'interpretation_json',
    ];

    protected function casts(): array
    {
        return [
            'input_snapshot_json' => 'array',
            'computed_facts_json' => 'array',
            'interpretation_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function citations(): HasMany
    {
        return $this->hasMany(ReadingCitation::class);
    }
}
