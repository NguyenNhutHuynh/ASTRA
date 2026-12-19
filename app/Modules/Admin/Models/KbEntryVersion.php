<?php

namespace App\Modules\Admin\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KbEntryVersion extends Model
{
    use HasUuids;

    protected $fillable = [
        'kb_entry_id',
        'version_number',
        'status',
        'title_i18n',
        'summary_i18n',
        'content_i18n',
        'author_id',
        'reviewer_id',
        'review_note',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'title_i18n' => 'array',
            'summary_i18n' => 'array',
            'content_i18n' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(KbEntry::class, 'kb_entry_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
