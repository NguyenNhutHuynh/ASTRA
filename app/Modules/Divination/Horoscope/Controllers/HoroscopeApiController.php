<?php

namespace App\Modules\Divination\Horoscope\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Horoscope\Engines\HoroscopeInterpretationEngine;
use App\Modules\Divination\Horoscope\Engines\ZodiacCalculationEngine;
use App\Modules\Divination\Horoscope\Knowledge\ZodiacKnowledgeRepository;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HoroscopeApiController extends Controller
{
    public function __construct(
        private readonly ZodiacKnowledgeRepository $knowledge,
        private readonly ZodiacCalculationEngine $calculator,
        private readonly HoroscopeInterpretationEngine $interpreter,
        private readonly ReadingRecorder $recorder,
    ) {}

    public function signs(): JsonResponse
    {
        $payload = Cache::remember('astra:zodiac:signs:v1', now()->addHours(12), fn () => [
            'metadata' => $this->knowledge->metadata(),
            'signs' => $this->knowledge->allSigns(),
        ]);

        return ApiResponse::success($payload);
    }

    public function horoscope(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sign' => ['nullable', 'string', 'in:aries,taurus,gemini,cancer,leo,virgo,libra,scorpio,sagittarius,capricorn,aquarius,pisces'],
            'period' => ['sometimes', 'string', 'in:daily,weekly,monthly,yearly'],
            'date' => ['nullable', 'date'],
        ]);

        $signCode = $validated['sign'] ?? null;
        if (! $signCode && $request->user()?->birthProfile?->birth_date) {
            $resolved = $this->calculator->resolveSignFromDate($request->user()->birthProfile->birth_date->format('Y-m-d'));
            $signCode = $resolved['code'];
        }
        $signCode = $signCode ?: 'aries';

        $period = $validated['period'] ?? 'daily';
        $locale = app()->getLocale();
        $computed = $this->calculator->computeHoroscopePeriod($signCode, $period, $validated['date'] ?? null);
        $interpreted = $this->interpreter->interpretHoroscope($computed, $locale);

        $readingId = null;
        if ($request->user()) {
            $reading = $this->recorder->record(
                user: $request->user(),
                readingType: 'HOROSCOPE',
                school: $computed['school'],
                dataVersion: $computed['data_version'],
                locale: $locale,
                inputSnapshot: ['sign' => $signCode, 'period' => $period, 'date' => $validated['date'] ?? null],
                computedFacts: $computed,
                interpretation: $interpreted['interpretation'],
                citations: $interpreted['citations'],
                request: $request,
            );
            $readingId = $reading->id;
        }

        return ApiResponse::success([
            'reading_id' => $readingId,
            'computed' => $computed,
            'interpretation' => $interpreted['interpretation'],
            'citations' => $interpreted['citations'],
        ]);
    }

    public function compatibility(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sign_a' => ['required', 'string', 'in:aries,taurus,gemini,cancer,leo,virgo,libra,scorpio,sagittarius,capricorn,aquarius,pisces'],
            'sign_b' => ['required', 'string', 'in:aries,taurus,gemini,cancer,leo,virgo,libra,scorpio,sagittarius,capricorn,aquarius,pisces'],
        ]);

        $locale = app()->getLocale();
        $computed = $this->calculator->computeCompatibility($validated['sign_a'], $validated['sign_b']);
        $interpreted = $this->interpreter->interpretCompatibility($computed, $locale);

        return ApiResponse::success([
            'computed' => $computed,
            'interpretation' => $interpreted['interpretation'],
            'citations' => $interpreted['citations'],
        ]);
    }
}
