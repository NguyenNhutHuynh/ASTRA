<?php

namespace App\Modules\Profile\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ActivityHistory\Services\ActivityLogger;
use App\Modules\Profile\Models\BirthProfile;
use App\Modules\Shared\Support\ApiResponse;
use App\Modules\Shared\Support\VietnameseNameNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileApiController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function showBirthProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->birthProfile;

        return ApiResponse::success([
            'birth_profile' => $profile ? $this->serializeProfile($profile) : null,
        ]);
    }

    public function upsertBirthProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'birth_date' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'birth_time_unknown' => ['required', 'boolean'],
            'birth_time' => ['nullable', 'required_if:birth_time_unknown,false', 'date_format:H:i'],
            'birth_place_label' => ['required', 'string', 'min:2', 'max:255'],
            'birth_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'birth_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'birth_timezone' => ['sometimes', 'string', 'timezone'],
            'gender' => ['required', 'in:male,female,other'],
        ]);

        // BR-03: Never fabricate birth time when unknown
        $birthTimeUnknown = (bool) $validated['birth_time_unknown'];
        $birthTime = $birthTimeUnknown ? null : ($validated['birth_time'].':00');
        $normalizedName = VietnameseNameNormalizer::normalize($validated['full_name']);

        $profile = BirthProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name_enc' => trim($validated['full_name']),
                'normalized_name' => $normalizedName,
                'birth_date' => $validated['birth_date'],
                'birth_time' => $birthTime,
                'birth_time_unknown' => $birthTimeUnknown,
                'birth_place_label' => trim($validated['birth_place_label']),
                'birth_lat' => $validated['birth_lat'] ?? 10.823099,
                'birth_lng' => $validated['birth_lng'] ?? 106.629664,
                'birth_timezone' => $validated['birth_timezone'] ?? 'Asia/Ho_Chi_Minh',
                'gender' => $validated['gender'],
                'cached_pillars_json' => null, // Invalidate cache on update
            ]
        );

        $this->activityLogger->record(
            $user,
            'PROFILE',
            'BIRTH_PROFILE_UPDATED',
            [
                'vi' => 'Cập nhật Hồ sơ Bản mệnh thống nhất',
                'en' => 'Updated Unified Birth Profile',
            ],
            [
                'birth_time_unknown' => $birthTimeUnknown,
                'normalized_name' => $normalizedName,
            ],
            $request
        );

        return ApiResponse::success([
            'birth_profile' => $this->serializeProfile($profile),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'preferred_locale' => ['sometimes', 'in:vi,en'],
            'preferred_theme' => ['sometimes', 'in:dark,light'],
            'explanation_level' => ['sometimes', 'in:beginner,intermediate,advanced'],
        ]);

        $user->fill($validated)->save();

        if ($request->hasSession() && isset($validated['preferred_locale'])) {
            $request->session()->put('astra_locale', $validated['preferred_locale']);
        }

        $this->activityLogger->record(
            $user,
            'PROFILE',
            'PREFERENCES_UPDATED',
            [
                'vi' => 'Cập nhật cài đặt ngôn ngữ, giao diện hoặc trình độ diễn giải',
                'en' => 'Updated language, theme, or explanation preferences',
            ],
            array_intersect_key($validated, array_flip(['preferred_locale', 'preferred_theme', 'explanation_level'])),
            $request
        );

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'preferred_locale' => $user->preferred_locale,
                'preferred_theme' => $user->preferred_theme,
                'explanation_level' => $user->explanation_level,
            ],
        ]);
    }

    private function serializeProfile(BirthProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'full_name' => $profile->full_name_enc,
            'normalized_name' => $profile->normalized_name,
            'birth_date' => $profile->birth_date?->format('Y-m-d'),
            'birth_time' => $profile->birth_time ? substr($profile->birth_time, 0, 5) : null,
            'birth_time_unknown' => $profile->birth_time_unknown,
            'birth_place_label' => $profile->birth_place_label,
            'birth_lat' => $profile->birth_lat,
            'birth_lng' => $profile->birth_lng,
            'birth_timezone' => $profile->birth_timezone,
            'gender' => $profile->gender,
            'updated_at' => $profile->updated_at?->toIso8601String(),
        ];
    }
}
