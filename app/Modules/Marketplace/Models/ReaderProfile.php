<?php

namespace App\Modules\Marketplace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReaderProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'display_name', 'bio_i18n', 'specialties_json', 'languages_json',
        'years_experience', 'verification_status', 'ethics_signed_at',
        'rating_avg', 'review_count', 'commission_rate',
    ];

    protected function casts(): array
    {
        return [
            'bio_i18n' => 'array',
            'specialties_json' => 'array',
            'languages_json' => 'array',
            'ethics_signed_at' => 'datetime',
            'rating_avg' => 'float',
            'commission_rate' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(ReaderService::class, 'reader_id');
    }

    public function availability(): HasMany
    {
        return $this->hasMany(ReaderAvailability::class, 'reader_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'reader_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BookingReview::class, 'reader_id')->orderByDesc('created_at');
    }
}
