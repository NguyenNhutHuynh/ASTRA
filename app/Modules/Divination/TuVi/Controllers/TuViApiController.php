<?php

namespace App\Modules\Divination\TuVi\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Divination\TuVi\Engines\TuViCalculationEngine;
use App\Modules\Divination\TuVi\Engines\TuViInterpretationEngine;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TuViApiController extends Controller
{
    public function __construct(
        private readonly TuViCalculationEngine $calculator,
        private readonly TuViInterpretationEngine $interpreter,
        private readonly ReadingRecorder $recorder,
    ) {}

    public function chart(Request $request): JsonResponse
    {
        $profile = $request->user()?->birthProfile;

        $validated = $request->validate([
            'birth_date' => [$profile ? 'sometimes' : 'required', 'date', 'before_or_equal:today'],
            'birth_time_unknown' => ['sometimes', 'boolean'],
            'birth_time' => ['nullable', 'date_format:H:i'],
            'gender' => ['sometimes', 'in:male,female,other'],
            'target_year' => ['nullable', 'integer', 'between:1900,2100'],
        ]);

        $birthDate = $validated['birth_date'] ?? $profile->birth_date->format('Y-m-d');
        $birthTimeUnknown = array_key_exists('birth_time_unknown', $validated)
            ? (bool) $validated['birth_time_unknown']
            : ($profile ? $profile->birth_time_unknown : true);
        $birthTime = $birthTimeUnknown
            ? null
            : ($validated['birth_time'] ?? ($profile && $profile->birth_time ? substr($profile->birth_time, 0, 5) : null));
        $gender = $validated['gender'] ?? ($profile?->gender ?? 'female');
        $targetYear = $validated['target_year'] ?? null;
        $locale = app()->getLocale();

        $computed = $this->calculator->computeChart($birthDate, $birthTime, $birthTimeUnknown, $gender, $targetYear);
        $interpreted = $this->interpreter->interpret($computed, $locale);

        $reading = $this->recorder->record(
            user: $request->user(),
            readingType: 'TUVI',
            school: $computed['school'],
            dataVersion: $computed['data_version'],
            locale: $locale,
            inputSnapshot: compact('birthDate', 'birthTime', 'birthTimeUnknown', 'gender', 'targetYear'),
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
}
