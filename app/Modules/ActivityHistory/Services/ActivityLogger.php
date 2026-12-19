<?php

namespace App\Modules\ActivityHistory\Services;

use App\Models\User;
use App\Modules\ActivityHistory\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function record(
        User $user,
        string $category,
        string $action,
        array $summaryI18n,
        array $metadata = [],
        ?Request $request = null,
    ): ActivityLog {
        $ip = $request?->ip() ?? (app()->bound('request') ? request()->ip() : null);

        return ActivityLog::create([
            'user_id' => $user->id,
            'category' => strtoupper($category),
            'action' => strtoupper($action),
            'summary_i18n' => $summaryI18n,
            'metadata_json' => $metadata,
            'ip_hash' => $ip ? hash('sha256', $ip . '|' . config('app.key')) : null,
            'created_at' => now(),
        ]);
    }
}
