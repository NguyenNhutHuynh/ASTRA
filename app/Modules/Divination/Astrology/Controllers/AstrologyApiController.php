<?php

namespace App\Modules\Divination\Astrology\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Astrology\Engines\AstrologyCalculationEngine;
use App\Modules\Divination\Astrology\Engines\AstrologyInterpretationEngine;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AstrologyApiController extends Controller
{
    public function __construct(
        private readonly AstrologyCalculationEngine $calculator,
        private readonly AstrologyInterpretationEngine $interpreter,
        private readonly ReadingRecorder $recorder,
    ) {}

    public function natalChart(Request $request): JsonResponse
    {
        $profile = $request->user()?->birthProfile;

        $validated = $request->validate([
            'birth_date' => [$profile ? 'sometimes' : 'required', 'date', 'before_or_equal:today'],
            'birth_time_unknown' => ['sometimes', 'boolean'],
            'birth_time' => ['nullable', 'date_format:H:i'],
            'birth_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'birth_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'birth_timezone' => ['sometimes', 'string', 'timezone'],
        ]);

        $birthDate = $validated['birth_date'] ?? $profile->birth_date->format('Y-m-d');
        $birthTimeUnknown = array_key_exists('birth_time_unknown', $validated)
            ? (bool) $validated['birth_time_unknown']
            : ($profile ? $profile->birth_time_unknown : true);
        $birthTime = $birthTimeUnknown
            ? null
            : ($validated['birth_time'] ?? ($profile && $profile->birth_time ? substr($profile->birth_time, 0, 5) : null));
        $lat = (float) ($validated['birth_lat'] ?? ($profile?->birth_lat ?? 10.823099));
        $lng = (float) ($validated['birth_lng'] ?? ($profile?->birth_lng ?? 106.629664));
        $tz = $validated['birth_timezone'] ?? ($profile?->birth_timezone ?? 'Asia/Ho_Chi_Minh');
        $locale = app()->getLocale();

        $computed = $this->calculator->computeNatalChart($birthDate, $birthTime, $birthTimeUnknown, $lat, $lng, $tz);
        $interpreted = $this->interpreter->interpretNatalChart($computed, $locale);

        $reading = $this->recorder->record(
            user: $request->user(),
            readingType: 'ASTROLOGY',
            school: $computed['school'],
            dataVersion: $computed['data_version'],
            locale: $locale,
            inputSnapshot: compact('birthDate', 'birthTime', 'birthTimeUnknown', 'lat', 'lng', 'tz'),
            computedFacts: $computed,
            interpretation: $interpreted['interpretation'],
            citations: $interpreted['citations'],
            request: $request,
        );

        return ApiResponse::success([
            'reading_id' => $reading->id,
            'computed' => $computed,
            'interpretation' => $interpreted['interpretation'],
            'citations' => $interpreted['citations'],
        ], 201);
    }

    public function transits(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'birth_time_unknown' => ['nullable', 'boolean'],
            'birth_time' => ['nullable', 'date_format:H:i'],
            'birth_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'birth_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'birth_timezone' => ['nullable', 'string', 'timezone'],
        ]);

        $profile = $request->user()?->birthProfile;
        if (! $profile && empty($validated['birth_date'])) {
            return ApiResponse::error('BIRTH_PROFILE_REQUIRED', 'Vui lòng thiết lập Hồ sơ Bản mệnh trước khi xem Transits.', 422);
        }

        $birthDate = $validated['birth_date'] ?? $profile->birth_date->format('Y-m-d');
        $birthTimeUnknown = array_key_exists('birth_time_unknown', $validated)
            ? (bool) $validated['birth_time_unknown']
            : ($profile ? $profile->birth_time_unknown : true);
        $birthTime = $birthTimeUnknown
            ? null
            : ($validated['birth_time'] ?? ($profile && $profile->birth_time ? substr($profile->birth_time, 0, 5) : null));
        $lat = (float) ($validated['birth_lat'] ?? ($profile?->birth_lat ?? 10.823099));
        $lng = (float) ($validated['birth_lng'] ?? ($profile?->birth_lng ?? 106.629664));
        $tz = $validated['birth_timezone'] ?? ($profile?->birth_timezone ?? 'Asia/Ho_Chi_Minh');

        $natal = $this->calculator->computeNatalChart($birthDate, $birthTime, $birthTimeUnknown, $lat, $lng, $tz);
        $transits = $this->calculator->computeTransits($natal, $validated['date'] ?? null);

        return ApiResponse::success([
            'transits' => $transits,
            'disclaimer' => ReadingRecorder::disclaimer(app()->getLocale()),
        ]);
    }
}
