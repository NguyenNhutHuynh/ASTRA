<?php

namespace App\Modules\ActivityHistory\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ActivityHistory\Models\ActivityLog;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'in:AUTH,PROFILE,JOURNAL,READING,ADMIN'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = ActivityLog::where('user_id', $request->user()->id)
            ->orderByDesc('created_at');

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        $logs = $query->paginate($validated['per_page'] ?? 15);

        return ApiResponse::success([
            'items' => collect($logs->items())->map(fn (ActivityLog $a) => [
                'id' => $a->id,
                'category' => $a->category,
                'action' => $a->action,
                'summary_i18n' => $a->summary_i18n,
                'metadata' => $a->metadata_json,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->all(),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
