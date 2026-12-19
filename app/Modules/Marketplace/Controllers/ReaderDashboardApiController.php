<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\EscrowLedger;
use App\Modules\Billing\Models\PayoutRequest;
use App\Modules\Marketplace\Models\Booking;
use App\Modules\Marketplace\Models\ReaderAvailability;
use App\Modules\Marketplace\Models\ReaderProfile;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReaderDashboardApiController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $reader = ReaderProfile::where('user_id', $request->user()->id)->first();
        if (! $reader) {
            return ApiResponse::error('READER_PROFILE_NOT_FOUND', 'Tài khoản này chưa có hồ sơ Reader.', 403);
        }

        $bookings = Booking::where('reader_id', $reader->id)
            ->with(['user:id,name', 'service'])
            ->orderByDesc('scheduled_start')
            ->limit(20)
            ->get();

        $escrows = EscrowLedger::whereIn('booking_id', Booking::where('reader_id', $reader->id)->pluck('id'))->get();
        $grossGmv = $escrows->sum('gross_amount');
        $platformFees = $escrows->sum('platform_fee');
        $releasedNet = $escrows->where('status', 'RELEASED')->sum('reader_net_amount');
        $heldEscrow = $escrows->where('status', 'HELD')->sum('reader_net_amount');
        $requestedPayouts = PayoutRequest::where('reader_id', $reader->id)
            ->whereIn('status', ['PENDING', 'APPROVED', 'PAID'])
            ->sum('amount');

        return ApiResponse::success([
            'reader' => $reader,
            'metrics' => [
                'total_bookings' => Booking::where('reader_id', $reader->id)->count(),
                'completed_bookings' => Booking::where('reader_id', $reader->id)->where('status', 'COMPLETED')->count(),
                'rating_avg' => $reader->rating_avg,
                'review_count' => $reader->review_count,
                'gross_gmv' => $grossGmv,
                'platform_fees' => $platformFees,
                'held_escrow_net' => $heldEscrow,
                'available_balance' => max(0, $releasedNet - $requestedPayouts),
            ],
            'bookings' => $bookings,
        ]);
    }

    public function updateAvailability(Request $request): JsonResponse
    {
        $reader = ReaderProfile::where('user_id', $request->user()->id)->first();
        if (! $reader) {
            return ApiResponse::error('READER_PROFILE_NOT_FOUND', 'Tài khoản này chưa có hồ sơ Reader.', 403);
        }

        $validated = $request->validate([
            'slots' => ['required', 'array', 'min:1', 'max:21'],
            'slots.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.end_time' => ['required', 'date_format:H:i'],
            'slots.*.timezone' => ['sometimes', 'string', 'timezone'],
        ]);

        DB::transaction(function () use ($reader, $validated): void {
            ReaderAvailability::where('reader_id', $reader->id)->delete();
            foreach ($validated['slots'] as $slot) {
                ReaderAvailability::create([
                    'reader_id' => $reader->id,
                    'day_of_week' => $slot['day_of_week'],
                    'start_time' => $slot['start_time'].':00',
                    'end_time' => $slot['end_time'].':00',
                    'timezone' => $slot['timezone'] ?? 'Asia/Ho_Chi_Minh',
                ]);
            }
        });

        return ApiResponse::success([
            'availability' => $reader->availability()->get(),
        ]);
    }

    public function requestPayout(Request $request): JsonResponse
    {
        $reader = ReaderProfile::where('user_id', $request->user()->id)->first();
        if (! $reader) {
            return ApiResponse::error('READER_PROFILE_NOT_FOUND', 'Tài khoản này chưa có hồ sơ Reader.', 403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:50000'],
            'bank_info' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        $releasedNet = EscrowLedger::whereIn('booking_id', Booking::where('reader_id', $reader->id)->pluck('id'))
            ->where('status', 'RELEASED')
            ->sum('reader_net_amount');
        $alreadyRequested = PayoutRequest::where('reader_id', $reader->id)
            ->whereIn('status', ['PENDING', 'APPROVED', 'PAID'])
            ->sum('amount');
        $available = max(0, $releasedNet - $alreadyRequested);

        if ($validated['amount'] > $available) {
            return ApiResponse::error('INSUFFICIENT_BALANCE', "Số dư khả dụng ({$available} đ) không đủ cho yêu cầu rút tiền.", 422);
        }

        $payout = PayoutRequest::create([
            'reader_id' => $reader->id,
            'amount' => $validated['amount'],
            'bank_info_enc' => trim($validated['bank_info']),
            'status' => 'PENDING',
        ]);

        return ApiResponse::success(['payout' => $payout], 201);
    }
}
