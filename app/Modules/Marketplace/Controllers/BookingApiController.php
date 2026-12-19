<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ActivityHistory\Services\ActivityLogger;
use App\Modules\Billing\Contracts\PaymentGatewayPort;
use App\Modules\Billing\Models\EscrowLedger;
use App\Modules\Billing\Models\PaymentOrder;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Marketplace\Models\Booking;
use App\Modules\Marketplace\Models\BookingContextGrant;
use App\Modules\Marketplace\Models\BookingMessage;
use App\Modules\Marketplace\Models\BookingReview;
use App\Modules\Marketplace\Models\ReaderProfile;
use App\Modules\Marketplace\Models\ReaderService;
use App\Modules\Shared\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingApiController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayPort $paymentGateway,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::where('user_id', $request->user()->id)
            ->with(['reader:id,display_name,rating_avg', 'service', 'review'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return ApiResponse::success([
            'items' => $bookings->items(),
            'pagination' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reader_id' => ['required', 'uuid', 'exists:reader_profiles,id'],
            'service_id' => ['required', 'uuid', 'exists:reader_services,id'],
            'scheduled_start' => ['required', 'date', 'after:now'],
            'question' => ['nullable', 'string', 'max:1000'],
            'meeting_url' => ['nullable', 'url', 'max:255'],
            'share_context' => ['sometimes', 'boolean'],
            'reading_id' => ['nullable', 'uuid', 'exists:readings,id'],
        ]);

        $user = $request->user();
        $reader = ReaderProfile::findOrFail($validated['reader_id']);
        $service = ReaderService::where('id', $validated['service_id'])
            ->where('reader_id', $reader->id)
            ->where('is_active', true)
            ->first();

        if (! $service || $reader->verification_status !== 'APPROVED') {
            return ApiResponse::error('SERVICE_UNAVAILABLE', 'Dịch vụ hoặc chuyên gia không khả dụng.', 422);
        }

        $start = CarbonImmutable::parse($validated['scheduled_start']);
        $end = $start->addMinutes($service->duration_minutes);

        // Prevent double booking same reader slot
        $conflict = Booking::where('reader_id', $reader->id)
            ->whereIn('status', ['PENDING_PAYMENT', 'CONFIRMED', 'IN_PROGRESS'])
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('scheduled_start', [$start, $end->subSecond()])
                    ->orWhereBetween('scheduled_end', [$start->addSecond(), $end]);
            })
            ->exists();

        if ($conflict) {
            return ApiResponse::error('SLOT_CONFLICT', 'Khung giờ này đã có người đặt. Vui lòng chọn khung giờ khác.', 409);
        }

        $isFree = $service->price_amount === 0;

        $result = DB::transaction(function () use ($user, $reader, $service, $start, $end, $validated, $isFree, $request): array {
            $booking = Booking::create([
                'user_id' => $user->id,
                'reader_id' => $reader->id,
                'service_id' => $service->id,
                'scheduled_start' => $start,
                'scheduled_end' => $end,
                'session_mode' => $service->session_mode,
                'meeting_url' => $validated['meeting_url'] ?? ($service->session_mode === 'EXTERNAL_MEETING' ? 'https://meet.google.com/astra-'.Str::lower(Str::random(6)) : null),
                'status' => $isFree ? 'CONFIRMED' : 'PENDING_PAYMENT',
                'price_amount' => $service->price_amount,
                'currency' => $service->currency,
                'is_free_tier' => $isFree,
                'user_question_enc' => $validated['question'] ?? null,
            ]);

            // BR-09: Explicit Context Handoff Consent (auto-revoked 7 days after session)
            if (! empty($validated['share_context'])) {
                $snapshot = [];
                if ($user->birthProfile) {
                    $snapshot['birth_summary'] = [
                        'normalized_name' => $user->birthProfile->normalized_name,
                        'birth_date' => $user->birthProfile->birth_date?->format('Y-m-d'),
                        'birth_time_unknown' => $user->birthProfile->birth_time_unknown,
                    ];
                }
                $readingId = null;
                if (! empty($validated['reading_id'])) {
                    $reading = Reading::where('id', $validated['reading_id'])->where('user_id', $user->id)->first();
                    if ($reading) {
                        $readingId = $reading->id;
                        $snapshot['reading_summary'] = [
                            'reading_type' => $reading->reading_type,
                            'interpretation' => $reading->interpretation_json,
                        ];
                    }
                }

                BookingContextGrant::create([
                    'booking_id' => $booking->id,
                    'user_id' => $user->id,
                    'reader_id' => $reader->id,
                    'reading_id' => $readingId,
                    'include_birth_summary' => $user->birthProfile !== null,
                    'snapshot_payload_json' => $snapshot,
                    'consented_at' => now(),
                    'expires_at' => $end->addDays(7),
                ]);
            }

            $checkout = null;
            if (! $isFree) {
                $order = PaymentOrder::create([
                    'user_id' => $user->id,
                    'order_type' => 'BOOKING',
                    'reference_id' => $booking->id,
                    'idempotency_key' => $request->header('Idempotency-Key') ?: 'bk-'.$booking->id,
                    'provider' => $this->paymentGateway->providerName(),
                    'amount' => $service->price_amount,
                    'currency' => $service->currency,
                    'status' => 'PENDING',
                ]);
                $checkout = $this->paymentGateway->createCheckout($order);
            }

            $this->activityLogger->record(
                $user,
                'BOOKING',
                'BOOKING_CREATED',
                [
                    'vi' => "Đặt lịch phiên tư vấn cùng {$reader->display_name}",
                    'en' => "Booked a consultation session with {$reader->display_name}",
                ],
                ['booking_id' => $booking->id, 'is_free_tier' => $isFree],
                $request
            );

            return ['booking' => $booking->load(['reader:id,display_name', 'service', 'contextGrant']), 'checkout' => $checkout];
        });

        return ApiResponse::success($result, 201);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        if (! $this->isParticipant($request, $booking)) {
            return ApiResponse::error('FORBIDDEN', 'Không có quyền hủy lịch hẹn này.', 403);
        }

        if (in_array($booking->status, ['COMPLETED', 'CANCELLED'], true)) {
            return ApiResponse::error('INVALID_STATUS', 'Không thể hủy lịch hẹn ở trạng thái hiện tại.', 422);
        }

        $booking->update([
            'status' => 'CANCELLED',
            'cancellation_reason' => $request->input('reason', 'Cancelled by participant'),
        ]);

        if ($booking->contextGrant) {
            $booking->contextGrant->update(['revoked_at' => now()]);
        }

        return ApiResponse::success(['booking' => $booking->fresh()]);
    }

    public function sharedContext(Request $request, Booking $booking): JsonResponse
    {
        $readerProfile = ReaderProfile::where('user_id', $request->user()->id)->first();
        $isOwner = $booking->user_id === $request->user()->id;
        $isAssignedReader = $readerProfile && $booking->reader_id === $readerProfile->id;

        if (! $isOwner && ! $isAssignedReader) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền truy cập ngữ cảnh phiên này.', 403);
        }

        $grant = $booking->contextGrant;
        if (! $grant || ! $grant->isAccessible()) {
            return ApiResponse::error('CONTEXT_UNAVAILABLE', 'Người dùng chưa cấp quyền chia sẻ ngữ cảnh hoặc quyền truy cập đã hết hạn (BR-09).', 403);
        }

        return ApiResponse::success([
            'context_grant' => [
                'consented_at' => $grant->consented_at->toIso8601String(),
                'expires_at' => $grant->expires_at->toIso8601String(),
                'snapshot' => $grant->snapshot_payload_json,
            ],
        ]);
    }

    public function messages(Request $request, Booking $booking): JsonResponse
    {
        if (! $this->isParticipant($request, $booking)) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không thuộc phiên tư vấn này.', 403);
        }

        $msgs = $booking->messages()->with('sender:id,name,role')->get()->map(fn (BookingMessage $m) => [
            'id' => $m->id,
            'sender' => $m->sender,
            'body' => $m->body_enc,
            'created_at' => $m->created_at?->toIso8601String(),
        ]);

        return ApiResponse::success(['items' => $msgs]);
    }

    public function sendMessage(Request $request, Booking $booking): JsonResponse
    {
        if (! $this->isParticipant($request, $booking)) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không thuộc phiên tư vấn này.', 403);
        }

        $validated = $request->validate(['body' => ['required', 'string', 'min:1', 'max:2000']]);

        $msg = BookingMessage::create([
            'booking_id' => $booking->id,
            'sender_user_id' => $request->user()->id,
            'body_enc' => trim($validated['body']),
            'created_at' => now(),
        ]);

        return ApiResponse::success([
            'message' => [
                'id' => $msg->id,
                'body' => $msg->body_enc,
                'created_at' => $msg->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function complete(Request $request, Booking $booking): JsonResponse
    {
        $readerProfile = ReaderProfile::where('user_id', $request->user()->id)->first();
        if (! $readerProfile || $booking->reader_id !== $readerProfile->id) {
            return ApiResponse::error('FORBIDDEN', 'Chỉ chuyên gia phụ trách mới được đánh dấu hoàn tất phiên.', 403);
        }

        if ($booking->status !== 'CONFIRMED' && $booking->status !== 'IN_PROGRESS') {
            return ApiResponse::error('INVALID_STATUS', 'Phiên chưa ở trạng thái xác nhận.', 422);
        }

        DB::transaction(function () use ($booking): void {
            $booking->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            if ($booking->escrow && $booking->escrow->status === 'HELD') {
                $booking->escrow->update([
                    'status' => 'RELEASED',
                    'released_at' => now(),
                ]);
            }
        });

        return ApiResponse::success([
            'booking' => $booking->fresh()->load('escrow'),
        ]);
    }

    public function review(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Chỉ người đặt lịch mới có thể đánh giá phiên này.', 403);
        }
        if ($booking->status !== 'COMPLETED') {
            return ApiResponse::error('BOOKING_NOT_COMPLETED', 'Chỉ có thể đánh giá sau khi phiên tư vấn đã hoàn tất.', 422);
        }
        if ($booking->review) {
            return ApiResponse::error('ALREADY_REVIEWED', 'Bạn đã đánh giá phiên này rồi.', 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = DB::transaction(function () use ($booking, $validated, $request): BookingReview {
            $rev = BookingReview::create([
                'booking_id' => $booking->id,
                'user_id' => $request->user()->id,
                'reader_id' => $booking->reader_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);

            $stats = BookingReview::where('reader_id', $booking->reader_id)
                ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total_reviews')
                ->first();

            $booking->reader->update([
                'rating_avg' => round((float) $stats->avg_rating, 2),
                'review_count' => (int) $stats->total_reviews,
            ]);

            return $rev;
        });

        return ApiResponse::success(['review' => $review], 201);
    }

    private function isParticipant(Request $request, Booking $booking): bool
    {
        if ($booking->user_id === $request->user()->id) {
            return true;
        }
        $reader = ReaderProfile::where('user_id', $request->user()->id)->first();

        return $reader !== null && $booking->reader_id === $reader->id;
    }
}
