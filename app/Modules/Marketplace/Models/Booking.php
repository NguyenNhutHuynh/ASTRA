<?php

namespace App\Modules\Marketplace\Models;

use App\Models\User;
use App\Modules\Billing\Models\EscrowLedger;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'reader_id', 'service_id', 'scheduled_start', 'scheduled_end',
        'session_mode', 'meeting_url', 'status', 'price_amount', 'currency',
        'is_free_tier', 'user_question_enc', 'cancellation_reason', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_start' => 'datetime',
            'scheduled_end' => 'datetime',
            'completed_at' => 'datetime',
            'is_free_tier' => 'boolean',
            'user_question_enc' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(ReaderProfile::class, 'reader_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ReaderService::class, 'service_id');
    }

    public function contextGrant(): HasOne
    {
        return $this->hasOne(BookingContextGrant::class, 'booking_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class, 'booking_id')->orderBy('created_at');
    }

    public function review(): HasOne
    {
        return $this->hasOne(BookingReview::class, 'booking_id');
    }

    public function escrow(): HasOne
    {
        return $this->hasOne(EscrowLedger::class, 'booking_id');
    }
}
