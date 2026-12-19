<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AuditLog;
use App\Modules\Admin\Models\KbEntry;
use App\Modules\Admin\Models\KbEntryVersion;
use App\Modules\Admin\Services\AuditLogger;
use App\Modules\Profile\Models\BirthProfile;
use App\Modules\Profile\Models\JournalEntry;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminApiController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function overview(): JsonResponse
    {
        return ApiResponse::success([
            'metrics' => [
                'total_users' => User::count(),
                'active_users' => User::where('status', 'ACTIVE')->count(),
                'suspended_users' => User::where('status', 'SUSPENDED')->count(),
                'birth_profiles' => BirthProfile::count(),
                'journal_entries' => JournalEntry::count(),
                'kb_published' => KbEntryVersion::where('status', 'PUBLISHED')->count(),
                'kb_in_review' => KbEntryVersion::where('status', 'IN_REVIEW')->count(),
            ],
            'features' => config('astra.features'),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['nullable', 'in:USER,READER,SME_REVIEWER,SUPER_ADMIN'],
            'status' => ['nullable', 'in:PENDING_VERIFY,ACTIVE,SUSPENDED,DELETED'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::query()->orderByDesc('created_at');

        if (! empty($validated['role'])) {
            $query->where('role', $validated['role']);
        }
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['q'])) {
            $q = $validated['q'];
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        $users = $query->paginate(20);

        return ApiResponse::success([
            'items' => collect($users->items())->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'status' => $u->status,
                'preferred_locale' => $u->preferred_locale,
                'created_at' => $u->created_at?->toIso8601String(),
            ])->all(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['sometimes', 'in:USER,READER,SME_REVIEWER,SUPER_ADMIN'],
            'status' => ['sometimes', 'in:ACTIVE,SUSPENDED'],
        ]);

        if ($user->id === $request->user()->id && ($validated['status'] ?? null) === 'SUSPENDED') {
            return ApiResponse::error('CANNOT_SELF_SUSPEND', 'Không thể tự khóa tài khoản quản trị đang sử dụng.', 422);
        }

        $before = ['role' => $user->role, 'status' => $user->status];
        $user->fill($validated)->save();

        if ($user->status === 'SUSPENDED') {
            $user->tokens()->delete();
        }

        $this->auditLogger->record(
            $request->user(),
            'USER_UPDATED',
            'user',
            (string) $user->id,
            ['before' => $before, 'after' => ['role' => $user->role, 'status' => $user->status]],
            $request
        );

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
            ],
        ]);
    }

    public function knowledgeEntries(): JsonResponse
    {
        $entries = KbEntry::with(['versions' => fn ($q) => $q->with('reviewer:id,name')->limit(1)])
            ->orderBy('canonical_code')
            ->get()
            ->map(function (KbEntry $entry) {
                $latest = $entry->versions->first();

                return [
                    'id' => $entry->id,
                    'canonical_code' => $entry->canonical_code,
                    'system_type' => $entry->system_type,
                    'school' => $entry->school,
                    'latest_version' => $latest ? [
                        'id' => $latest->id,
                        'version_number' => $latest->version_number,
                        'status' => $latest->status,
                        'title_i18n' => $latest->title_i18n,
                        'summary_i18n' => $latest->summary_i18n,
                        'reviewer_name' => $latest->reviewer?->name,
                        'published_at' => $latest->published_at?->toIso8601String(),
                    ] : null,
                ];
            });

        return ApiResponse::success(['items' => $entries]);
    }

    public function approveKnowledgeVersion(Request $request, KbEntryVersion $version): JsonResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($version->status === 'PUBLISHED') {
            return ApiResponse::error('ALREADY_PUBLISHED', 'Phiên bản tri thức này đã được xuất bản.', 422);
        }

        DB::transaction(function () use ($request, $version, $validated): void {
            // Archive previous published versions for the same KB entry
            KbEntryVersion::where('kb_entry_id', $version->kb_entry_id)
                ->where('status', 'PUBLISHED')
                ->update(['status' => 'ARCHIVED']);

            $version->update([
                'status' => 'PUBLISHED',
                'reviewer_id' => $request->user()->id,
                'review_note' => $validated['review_note'] ?? 'SME Approved',
                'published_at' => now(),
            ]);

            $version->entry()->update([
                'published_version_id' => $version->id,
            ]);

            $this->auditLogger->record(
                $request->user(),
                'KB_PUBLISHED',
                'kb_entry_version',
                $version->id,
                [
                    'canonical_code' => $version->entry->canonical_code,
                    'version_number' => $version->version_number,
                ],
                $request
            );
        });

        return ApiResponse::success([
            'version' => [
                'id' => $version->id,
                'status' => $version->fresh()->status,
                'published_at' => $version->fresh()->published_at?->toIso8601String(),
            ],
        ]);
    }

    public function auditLogs(): JsonResponse
    {
        $logs = AuditLog::with('actor:id,name,email,role')
            ->orderByDesc('created_at')
            ->paginate(20);

        return ApiResponse::success([
            'items' => collect($logs->items())->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'target_type' => $log->target_type,
                'target_id' => $log->target_id,
                'actor' => $log->actor ? [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'role' => $log->actor->role,
                ] : null,
                'metadata' => $log->metadata_json,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->all(),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
