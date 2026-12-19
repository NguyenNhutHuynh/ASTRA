<?php

namespace App\Modules\Profile\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ActivityHistory\Services\ActivityLogger;
use App\Modules\Profile\Models\JournalEntry;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalApiController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $entries = JournalEntry::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return ApiResponse::success([
            'items' => collect($entries->items())->map(fn (JournalEntry $e) => $this->serialize($e))->all(),
            'pagination' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'note' => ['required', 'string', 'min:2', 'max:5000'],
            'mood_tag' => ['nullable', 'string', 'max:32'],
            'system_tag' => ['nullable', 'in:TAROT,HOROSCOPE,ASTROLOGY,NUMEROLOGY,TUVI,UNIFIED'],
        ]);

        $entry = JournalEntry::create([
            'user_id' => $user->id,
            'title' => trim($validated['title']),
            'note_enc' => trim($validated['note']),
            'mood_tag' => $validated['mood_tag'] ?? null,
            'system_tag' => $validated['system_tag'] ?? 'UNIFIED',
        ]);

        $this->activityLogger->record(
            $user,
            'JOURNAL',
            'JOURNAL_CREATED',
            [
                'vi' => 'Thêm ghi chú mới vào Nhật ký chiêm nghiệm',
                'en' => 'Added a new reflection journal entry',
            ],
            ['journal_id' => $entry->id, 'system_tag' => $entry->system_tag],
            $request
        );

        return ApiResponse::success(['entry' => $this->serialize($entry)], 201);
    }

    public function update(Request $request, JournalEntry $journalEntry): JsonResponse
    {
        // Anti-IDOR ownership check
        if ($journalEntry->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền chỉnh sửa ghi chú này.', 403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'min:2', 'max:160'],
            'note' => ['sometimes', 'string', 'min:2', 'max:5000'],
            'mood_tag' => ['nullable', 'string', 'max:32'],
            'system_tag' => ['nullable', 'in:TAROT,HOROSCOPE,ASTROLOGY,NUMEROLOGY,TUVI,UNIFIED'],
        ]);

        if (isset($validated['title'])) {
            $journalEntry->title = trim($validated['title']);
        }
        if (isset($validated['note'])) {
            $journalEntry->note_enc = trim($validated['note']);
        }
        if (array_key_exists('mood_tag', $validated)) {
            $journalEntry->mood_tag = $validated['mood_tag'];
        }
        if (array_key_exists('system_tag', $validated)) {
            $journalEntry->system_tag = $validated['system_tag'];
        }
        $journalEntry->save();

        return ApiResponse::success(['entry' => $this->serialize($journalEntry)]);
    }

    public function destroy(Request $request, JournalEntry $journalEntry): JsonResponse
    {
        if ($journalEntry->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền xóa ghi chú này.', 403);
        }

        $id = $journalEntry->id;
        $journalEntry->delete();

        $this->activityLogger->record(
            $request->user(),
            'JOURNAL',
            'JOURNAL_DELETED',
            [
                'vi' => 'Xóa một ghi chú trong Nhật ký chiêm nghiệm',
                'en' => 'Deleted a reflection journal entry',
            ],
            ['journal_id' => $id],
            $request
        );

        return ApiResponse::success(['deleted' => true]);
    }

    private function serialize(JournalEntry $e): array
    {
        return [
            'id' => $e->id,
            'title' => $e->title,
            'note' => $e->note_enc,
            'mood_tag' => $e->mood_tag,
            'system_tag' => $e->system_tag,
            'created_at' => $e->created_at?->toIso8601String(),
            'updated_at' => $e->updated_at?->toIso8601String(),
        ];
    }
}
