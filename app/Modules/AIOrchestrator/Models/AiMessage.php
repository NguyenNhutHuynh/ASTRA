<?php

namespace App\Modules\AIOrchestrator\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiMessage extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'conversation_id',
        'sender_role',
        'content_enc',
        'citations_json',
        'meta_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'content_enc' => 'encrypted',
            'citations_json' => 'array',
            'meta_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
