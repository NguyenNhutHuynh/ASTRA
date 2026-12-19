<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReaderService extends Model
{
    use HasUuids;

    protected $fillable = ['reader_id', 'title_i18n', 'session_mode', 'duration_minutes', 'price_amount', 'currency', 'is_active'];

    protected function casts(): array
    {
        return [
            'title_i18n' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(ReaderProfile::class, 'reader_id');
    }
}
