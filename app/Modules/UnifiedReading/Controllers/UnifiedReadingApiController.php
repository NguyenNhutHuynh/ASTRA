<?php

namespace App\Modules\UnifiedReading\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Shared\Support\ApiResponse;
use App\Modules\UnifiedReading\Services\UnifiedSynthesisEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnifiedReadingApiController extends Controller
{
    public function __construct(
        private readonly UnifiedSynthesisEngine $synthesisEngine,
    ) {}

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'systems' => ['required', 'array', 'min:2', 'max:5'],
            'systems.*' => ['string', 'in:TAROT,HOROSCOPE,ASTROLOGY,NUMEROLOGY,TUVI'],
            'theme' => ['sometimes', 'string', 'in:self,career,love,decision,general'],
            'question' => ['nullable', 'string', 'max:500'],
        ]);

        $systems = array_values(array_unique($validated['systems']));
        if (count($systems) < 2) {
            return ApiResponse::error('MIN_TWO_SYSTEMS', 'Unified Reading yêu cầu tối thiểu 2 hệ thống khác nhau.', 422);
        }

        // If user selected birth-dependent systems without BirthProfile, guide clearly
        $needsProfile = array_diff($systems, ['TAROT']);
        if (count($needsProfile) > 0 && ! $request->user()->birthProfile) {
            return ApiResponse::error('BIRTH_PROFILE_REQUIRED', 'Vui lòng thiết lập Hồ sơ Bản mệnh trước khi tổng hợp các hệ thống phụ thuộc ngày sinh.', 422);
        }

        $result = $this->synthesisEngine->generate(
            user: $request->user(),
            systems: $systems,
            theme: $validated['theme'] ?? 'general',
            question: isset($validated['question']) ? trim($validated['question']) : null,
            locale: app()->getLocale(),
            request: $request,
        );

        if ($result['blocked']) {
            return ApiResponse::success([
                'guardrail_blocked' => true,
                'reason' => $result['guardrail_reason'],
                'message' => $result['message'],
            ]);
        }

        /** @var Reading $reading */
        $reading = $result['reading'];

        return ApiResponse::success([
            'reading_id' => $reading->id,
            'school' => $reading->school,
            'data_version' => $reading->data_version,
            'computed' => $reading->computed_facts_json,
            'report' => $reading->interpretation_json,
            'citations' => $reading->citations,
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $readings = Reading::where('user_id', $request->user()->id)
            ->where('reading_type', 'UNIFIED')
            ->with('citations')
            ->orderByDesc('created_at')
            ->paginate(15);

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
        if ($reading->user_id !== $request->user()->id || $reading->reading_type !== 'UNIFIED') {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền xem báo cáo Unified Reading này.', 403);
        }

        return ApiResponse::success(['reading' => $reading->load('citations')]);
    }
}
