<?php

namespace App\Modules\Divination\Esoteric\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Esoteric\Engines\FiveElementsEngine;
use App\Modules\Divination\Esoteric\Engines\IChingEngine;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EsotericApiController extends Controller
{
    public function __construct(
        private readonly IChingEngine $iching,
        private readonly FiveElementsEngine $fiveElements,
    ) {}

    public function castIChing(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['nullable', 'string', 'max:300'],
            'lines' => ['nullable', 'array', 'size:6'],
            'lines.*' => ['integer', 'in:6,7,8,9'],
        ]);

        $result = $this->iching->cast(
            question: $validated['question'] ?? null,
            lines: $validated['lines'] ?? null,
            locale: app()->getLocale(),
        );

        return ApiResponse::success($result, 201);
    }

    public function analyzeFiveElements(Request $request): JsonResponse
    {
        $profile = $request->user()?->birthProfile;

        $validated = $request->validate([
            'birth_date' => [$profile ? 'sometimes' : 'required', 'date', 'before_or_equal:today'],
            'birth_hour' => ['nullable', 'integer', 'between:0,23'],
        ]);

        $birthDate = $validated['birth_date'] ?? $profile->birth_date->format('Y-m-d');
        $birthHour = array_key_exists('birth_hour', $validated)
            ? ($validated['birth_hour'] !== null ? (int) $validated['birth_hour'] : null)
            : ($profile && ! $profile->birth_time_unknown && $profile->birth_time ? (int) substr($profile->birth_time, 0, 2) : null);

        $result = $this->fiveElements->analyze($birthDate, $birthHour, app()->getLocale());

        return ApiResponse::success($result, 201);
    }
}
