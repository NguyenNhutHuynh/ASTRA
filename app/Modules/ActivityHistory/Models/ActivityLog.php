<?php

namespace App\Modules\ActivityHistory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'category',
        'action',
        'summary_i18n',
        'metadata_json',
        'ip_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'summary_i18n' => 'array',
            'metadata_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
