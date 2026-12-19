<?php

namespace App\Modules\Dashboard\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ActivityHistory\Models\ActivityLog;
use App\Modules\Admin\Models\KbEntryVersion;
use App\Modules\Profile\Models\JournalEntry;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->birthProfile;

        $birthTimeUnknown = $profile ? $profile->birth_time_unknown : true;
        $hasProfile = $profile !== null;

        // Dynamic 5-system readiness derived from database profile (never hardcoded)
        $systemsReadiness = [
            ['code' => 'TAROT', 'ready' => true, 'mode' => 'READY', 'note' => '78 lá RWS (Sẵn sàng)'],
            ['code' => 'HOROSCOPE', 'ready' => $hasProfile, 'mode' => $hasProfile ? 'READY' : 'NEEDS_PROFILE', 'note' => $hasProfile ? 'Theo ngày sinh' : 'Cần ngày sinh'],
            ['code' => 'NUMEROLOGY', 'ready' => $hasProfile, 'mode' => $hasProfile ? 'READY' : 'NEEDS_PROFILE', 'note' => $hasProfile ? $profile->normalized_name : 'Cần họ tên & ngày sinh'],
            ['code' => 'ASTROLOGY', 'ready' => $hasProfile, 'mode' => ! $hasProfile ? 'NEEDS_PROFILE' : ($birthTimeUnknown ? 'PARTIAL_NO_TIME' : 'READY'), 'note' => ! $hasProfile ? 'Cần hồ sơ sinh' : ($birthTimeUnknown ? 'Ẩn Rising/Nhà (BR-03)' : 'Đủ 12 Nhà Whole Sign')],
            ['code' => 'TUVI', 'ready' => $hasProfile && ! $birthTimeUnknown, 'mode' => ! $hasProfile ? 'NEEDS_PROFILE' : ($birthTimeUnknown ? 'BASIC_YEAR_ONLY' : 'READY'), 'note' => ! $hasProfile ? 'Cần hồ sơ sinh' : ($birthTimeUnknown ? 'Chỉ Can Chi năm sinh' : 'Đủ lá số 12 cung UTC+7')],
        ];

        $recentJournals = JournalEntry::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (JournalEntry $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'note' => $e->note_enc,
                'system_tag' => $e->system_tag,
                'created_at' => $e->created_at?->toIso8601String(),
            ]);

        $recentActivities = ActivityLog::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (ActivityLog $a) => [
                'id' => $a->id,
                'category' => $a->category,
                'action' => $a->action,
                'summary_i18n' => $a->summary_i18n,
                'created_at' => $a->created_at?->toIso8601String(),
            ]);

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'preferred_locale' => $user->preferred_locale,
                'preferred_theme' => $user->preferred_theme,
                'explanation_level' => $user->explanation_level,
            ],
            'birth_profile' => $profile ? [
                'full_name' => $profile->full_name_enc,
                'normalized_name' => $profile->normalized_name,
                'birth_date' => $profile->birth_date?->format('Y-m-d'),
                'birth_time' => $profile->birth_time ? substr($profile->birth_time, 0, 5) : null,
                'birth_time_unknown' => $profile->birth_time_unknown,
                'birth_place_label' => $profile->birth_place_label,
            ] : null,
            'systems_readiness' => $systemsReadiness,
            'stats' => [
                'journal_count' => JournalEntry::where('user_id', $user->id)->count(),
                'activity_count' => ActivityLog::where('user_id', $user->id)->count(),
                'kb_published_count' => KbEntryVersion::where('status', 'PUBLISHED')->count(),
            ],
            'recent_journals' => $recentJournals,
            'recent_activities' => $recentActivities,
            'features' => config('astra.features'),
        ]);
    }
}
