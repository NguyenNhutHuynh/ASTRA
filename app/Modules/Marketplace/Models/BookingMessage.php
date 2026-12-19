<?php

namespace App\Modules\Marketplace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingMessage extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['booking_id', 'sender_user_id', 'body_enc', 'created_at'];

    protected function casts(): array
    {
        return [
            'body_enc' => 'encrypted',
            'created_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
