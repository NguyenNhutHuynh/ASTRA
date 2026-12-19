<?php

namespace App\Modules\Divination\Numerology\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Numerology\Engines\NumerologyCalculationEngine;
use App\Modules\Divination\Numerology\Engines\NumerologyInterpretationEngine;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NumerologyApiController extends Controller
{
    public function __construct(
        private readonly NumerologyCalculationEngine $calculator,
        private readonly NumerologyInterpretationEngine $interpreter,
        private readonly ReadingRecorder $recorder,
    ) {}

    public function calculate(Request $request): JsonResponse
    {
        $profile = $request->user()?->birthProfile;

        $validated = $request->validate([
            'full_name' => [$profile ? 'sometimes' : 'required', 'string', 'min:2', 'max:150'],
            'birth_date' => [$profile ? 'sometimes' : 'required', 'date', 'before_or_equal:today'],
            'target_date' => ['nullable', 'date'],
        ]);

        $fullName = $validated['full_name'] ?? $profile->full_name_enc;
        $birthDate = $validated['birth_date'] ?? $profile->birth_date->format('Y-m-d');
        $targetDate = $validated['target_date'] ?? null;
        $locale = app()->getLocale();

        $computed = $this->calculator->calculate($fullName, $birthDate, $targetDate);
        $interpreted = $this->interpreter->interpret($computed, $locale);

        $reading = $this->recorder->record(
            user: $request->user(),
            readingType: 'NUMEROLOGY',
            school: $computed['school'],
            dataVersion: $computed['data_version'],
            locale: $locale,
            inputSnapshot: [
                'normalized_name' => $computed['normalized_name'],
                'birth_date' => $birthDate,
                'target_date' => $computed['target_date'],
            ],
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
