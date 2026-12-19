<?php

namespace App\Modules\Billing\Adapters;

use App\Modules\Billing\Contracts\PaymentGatewayPort;
use App\Modules\Billing\Models\PaymentOrder;

/**
 * VNPay / VietQR Adapter with real HMAC-SHA256 webhook signature verification.
 * Ready to swap sandbox secret with production VNPAY_HASH_SECRET via .env.
 */
class SimulatedVNPayAdapter implements PaymentGatewayPort
{
    public function providerName(): string
    {
        return 'VNPAY';
    }

    public function createCheckout(PaymentOrder $order): array
    {
        return [
            'checkout_url' => url("/checkout/vnpay/{$order->id}?amount={$order->amount}&currency={$order->currency}"),
            'provider' => $this->providerName(),
            'order_id' => $order->id,
        ];
    }

    public function verifyWebhookSignature(string $rawPayload, string $signature): bool
    {
        $expected = $this->signPayload($rawPayload);

        return hash_equals($expected, $signature);
    }

    public function signPayload(string $rawPayload): string
    {
        $secret = (string) env('VNPAY_WEBHOOK_SECRET', config('app.key'));

        return hash_hmac('sha256', $rawPayload, $secret);
    }
}
