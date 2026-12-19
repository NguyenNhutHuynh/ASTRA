<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BookingContextGrant extends Model
{
    use HasUuids;

    protected $fillable = [
        'booking_id', 'user_id', 'reader_id', 'reading_id',
        'include_birth_summary', 'snapshot_payload_json',
        'consented_at', 'expires_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'include_birth_summary' => 'boolean',
            'snapshot_payload_json' => 'array',
            'consented_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isAccessible(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
