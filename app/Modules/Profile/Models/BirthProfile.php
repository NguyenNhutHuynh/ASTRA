<?php

namespace App\Modules\Profile\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BirthProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'full_name_enc',
        'normalized_name',
        'birth_date',
        'birth_time',
        'birth_time_unknown',
        'birth_place_label',
        'birth_lat',
        'birth_lng',
        'birth_timezone',
        'gender',
        'cached_pillars_json',
    ];

    protected function casts(): array
    {
        return [
            'full_name_enc' => 'encrypted',
            'birth_date' => 'date:Y-m-d',
            'birth_time_unknown' => 'boolean',
            'birth_lat' => 'float',
            'birth_lng' => 'float',
            'cached_pillars_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
