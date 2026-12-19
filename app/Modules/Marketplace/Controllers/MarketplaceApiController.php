<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\ReaderProfile;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'specialty' => ['nullable', 'in:TAROT,HOROSCOPE,ASTROLOGY,NUMEROLOGY,TUVI,UNIFIED'],
            'language' => ['nullable', 'in:vi,en'],
            'min_rating' => ['nullable', 'numeric', 'between:1,5'],
            'session_mode' => ['nullable', 'in:IN_APP_CHAT,ASYNC_REPORT,EXTERNAL_MEETING,VOICE_CALL'],
        ]);

        $query = ReaderProfile::where('verification_status', 'APPROVED')
            ->with(['services' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('rating_avg');

        if (! empty($validated['q'])) {
            $q = $validated['q'];
            $query->where('display_name', 'like', "%{$q}%");
        }
        if (! empty($validated['min_rating'])) {
            $query->where('rating_avg', '>=', $validated['min_rating']);
        }

        $all = $query->get()->filter(function (ReaderProfile $r) use ($validated) {
            if (! empty($validated['specialty']) && ! in_array($validated['specialty'], $r->specialties_json ?? [], true)) {
                return false;
            }
            if (! empty($validated['language']) && ! in_array($validated['language'], $r->languages_json ?? [], true)) {
                return false;
            }
            if (! empty($validated['session_mode'])) {
                $hasMode = $r->services->contains(fn ($s) => $s->session_mode === $validated['session_mode']);
                if (! $hasMode) {
                    return false;
                }
            }

            return true;
        })->values();

        return ApiResponse::success([
            'items' => $all,
            'total' => $all->count(),
        ]);
    }

    public function show(ReaderProfile $readerProfile): JsonResponse
    {
        if ($readerProfile->verification_status !== 'APPROVED') {
            return ApiResponse::error('NOT_FOUND', 'Hồ sơ chuyên gia không khả dụng.', 404);
        }

        $readerProfile->load([
            'services' => fn ($q) => $q->where('is_active', true),
            'availability',
            'reviews.user:id,name',
        ]);

        return ApiResponse::success(['reader' => $readerProfile]);
    }
}
