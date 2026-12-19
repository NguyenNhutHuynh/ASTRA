<?php

namespace App\Modules\Billing\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\PaymentGatewayPort;
use App\Modules\Billing\Models\EscrowLedger;
use App\Modules\Billing\Models\PaymentOrder;
use App\Modules\Billing\Models\PaymentWebhookEvent;
use App\Modules\Marketplace\Models\Booking;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayPort $gateway,
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Webhook-Signature', '');

        if (! $this->gateway->verifyWebhookSignature($rawBody, $signature)) {
            return ApiResponse::error('INVALID_SIGNATURE', 'Chữ ký webhook thanh toán không hợp lệ.', 401);
        }

        $payload = $request->validate([
            'event_id' => ['required', 'string', 'max:128'],
            'order_id' => ['required', 'uuid'],
            'provider_tx_id' => ['required', 'string', 'max:128'],
            'status' => ['required', 'in:PAID,FAILED'],
        ]);

        $providerCode = strtoupper($provider);

        // BR-08: Idempotent webhook processing
        $alreadyProcessed = PaymentWebhookEvent::where('provider', $providerCode)
            ->where('provider_event_id', $payload['event_id'])
            ->exists();

        if ($alreadyProcessed) {
            return ApiResponse::success(['idempotent' => true, 'processed' => false]);
        }

        $order = PaymentOrder::find($payload['order_id']);
        if (! $order) {
            return ApiResponse::error('ORDER_NOT_FOUND', 'Không tìm thấy đơn thanh toán.', 404);
        }

        DB::transaction(function () use ($providerCode, $payload, $order): void {
            PaymentWebhookEvent::create([
                'provider' => $providerCode,
                'provider_event_id' => $payload['event_id'],
                'payload_json' => $payload,
                'processed_at' => now(),
            ]);

            if ($payload['status'] === 'PAID' && $order->status !== 'PAID') {
                $order->update([
                    'status' => 'PAID',
                    'provider_tx_id' => $payload['provider_tx_id'],
                    'paid_at' => now(),
                ]);

                if ($order->order_type === 'BOOKING') {
                    $booking = Booking::with('reader')->find($order->reference_id);
                    if ($booking) {
                        $booking->update(['status' => 'CONFIRMED']);
                        $rate = (float) ($booking->reader->commission_rate ?? 0.20);
                        $platformFee = (int) round($order->amount * $rate);
                        $readerNet = $order->amount - $platformFee;

                        EscrowLedger::firstOrCreate(
                            ['booking_id' => $booking->id],
                            [
                                'payment_order_id' => $order->id,
                                'gross_amount' => $order->amount,
                                'commission_rate' => $rate,
                                'platform_fee' => $platformFee,
                                'reader_net_amount' => $readerNet,
                                'status' => 'HELD',
                            ]
                        );
                    }
                }
            } elseif ($payload['status'] === 'FAILED') {
                $order->update(['status' => 'FAILED']);
            }
        });

        return ApiResponse::success(['idempotent' => false, 'processed' => true]);
    }
}
