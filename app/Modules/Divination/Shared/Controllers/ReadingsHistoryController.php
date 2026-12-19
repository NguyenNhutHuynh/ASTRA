<?php

namespace App\Modules\Divination\Shared\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReadingsHistoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:TAROT,HOROSCOPE,ASTROLOGY,NUMEROLOGY,TUVI'],
        ]);

        $query = Reading::where('user_id', $request->user()->id)
            ->with('citations')
            ->orderByDesc('created_at');

        if (! empty($validated['type'])) {
            $query->where('reading_type', $validated['type']);
        }

        $readings = $query->paginate(15);

        return ApiResponse::success([
            'items' => $readings->items(),
            'pagination' => [
                'current_page' => $readings->currentPage(),
                'last_page' => $readings->lastPage(),
                'total' => $readings->total(),
            ],
        ]);
    }

    public function show(Request $request, Reading $reading): JsonResponse
    {
        if ($reading->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền xem phiên luận giải này.', 403);
        }

        return ApiResponse::success([
            'reading' => $reading->load('citations'),
        ]);
    }
}
