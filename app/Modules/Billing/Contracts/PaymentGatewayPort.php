<?php

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Models\PaymentOrder;

interface PaymentGatewayPort
{
    public function providerName(): string;

    /**
     * @return array{checkout_url:string, provider:string, order_id:string}
     */
    public function createCheckout(PaymentOrder $order): array;

    public function verifyWebhookSignature(string $rawPayload, string $signature): bool;

    public function signPayload(string $rawPayload): string;
}
