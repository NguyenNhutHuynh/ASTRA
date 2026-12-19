<?php

namespace App\Modules\Admin\Services;

use App\Models\User;
use App\Modules\Admin\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(
        ?User $actor,
        string $action,
        string $targetType,
        string $targetId,
        array $metadata = [],
        ?Request $request = null,
    ): AuditLog {
        $ip = $request?->ip() ?? (app()->bound('request') ? request()->ip() : null);

        return AuditLog::create([
            'actor_user_id' => $actor?->id,
            'action' => strtoupper($action),
            'target_type' => $targetType,
            'target_id' => $targetId,
            'metadata_json' => $metadata,
            'ip_hash' => $ip ? hash('sha256', $ip . '|' . config('app.key')) : null,
            'created_at' => now(),
        ]);
    }
}
