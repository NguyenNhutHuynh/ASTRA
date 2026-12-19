<?php

namespace App\Modules\AIOrchestrator\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'feature',
        'provider',
        'model_name',
        'input_tokens',
        'output_tokens',
        'latency_ms',
        'status',
        'created_at',
    ];
}
