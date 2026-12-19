<?php

namespace Tests\Feature\Stage7;

use App\Models\User;
use App\Modules\Billing\Contracts\PaymentGatewayPort;
use App\Modules\Marketplace\Models\ReaderProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceBookingPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_marketplace_search_and_filter_returns_approved_readers(): void
    {
        $this->getJson('/api/v1/readers?specialty=TUVI&language=vi')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.display_name', 'Lan Phương');

        $reader = ReaderProfile::where('display_name', 'Lan Phương')->firstOrFail();
        $this->getJson("/api/v1/readers/{$reader->id}")
            ->assertOk()
            ->assertJsonPath('data.reader.display_name', 'Lan Phương');
    }

    public function test_full_paid_booking_webhook_idempotency_context_handoff_chat_escrow_review_and_payout(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();
        $readerUser = User::where('email', 'lanphuong@astra.local')->firstOrFail();
        $reader = ReaderProfile::where('user_id', $readerUser->id)->firstOrFail();
        $paidService = $reader->services()->where('price_amount', '>', 0)->firstOrFail();

        // 1. User creates paid booking with Explicit Context Handoff consent
        $startTime = now()->addDays(2)->setTime(20, 0, 0)->toIso8601String();
        $bkRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', [
            'reader_id' => $reader->id,
            'service_id' => $paidService->id,
            'scheduled_start' => $startTime,
            'question' => 'Tư vấn lộ trình quản lý trong 6 tháng tới.',
            'share_context' => true,
        ]);

        $bkRes->assertStatus(201)
            ->assertJsonPath('data.booking.status', 'PENDING_PAYMENT');

        $bookingId = $bkRes->json('data.booking.id');
        $orderId = $bkRes->json('data.checkout.order_id');

        // 2. Double booking same slot is blocked (409)
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', [
            'reader_id' => $reader->id,
            'service_id' => $paidService->id,
            'scheduled_start' => $startTime,
        ])->assertStatus(409);

        // 3. Payment Webhook (signed HMAC) confirms booking & creates Escrow (20% commission)
        $gateway = app(PaymentGatewayPort::class);
        $webhookPayload = json_encode([
            'event_id' => 'evt-vnpay-001',
            'order_id' => $orderId,
            'provider_tx_id' => 'VNP123456',
            'status' => 'PAID',
        ]);
        $sig = $gateway->signPayload($webhookPayload);

        $this->call('POST', '/api/v1/payments/webhooks/vnpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], $webhookPayload)->assertOk()->assertJsonPath('data.processed', true);

        // Idempotency replay test (BR-08)
        $this->call('POST', '/api/v1/payments/webhooks/vnpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], $webhookPayload)->assertOk()->assertJsonPath('data.idempotent', true);

        // 4. Reader accesses shared Context Handoff (BR-09) & exchanges In-app Chat
        $this->actingAs($readerUser, 'sanctum')
            ->getJson("/api/v1/bookings/{$bookingId}/context")
            ->assertOk()
            ->assertJsonPath('data.context_grant.snapshot.birth_summary.normalized_name', 'NGUYEN MINH ANH');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/bookings/{$bookingId}/messages", ['body' => 'Chào chị, em đã gửi câu hỏi ạ.'])
            ->assertStatus(201);

        // 5. Reader completes session -> Escrow released (250,000 - 20% = 200,000 net)
        $this->actingAs($readerUser, 'sanctum')
            ->postJson("/api/v1/bookings/{$bookingId}/complete")
            ->assertOk()
            ->assertJsonPath('data.booking.status', 'COMPLETED')
            ->assertJsonPath('data.booking.escrow.status', 'RELEASED')
            ->assertJsonPath('data.booking.escrow.reader_net_amount', 200000);

        // 6. User posts 5-star review
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/bookings/{$bookingId}/review", [
                'rating' => 5,
                'comment' => 'Tư vấn rất rõ ràng và sâu sắc!',
            ])->assertStatus(201);

        // 7. Reader checks Dashboard revenue & requests payout
        $this->actingAs($readerUser, 'sanctum')
            ->getJson('/api/v1/reader/dashboard')
            ->assertOk()
            ->assertJsonPath('data.metrics.gross_gmv', 250000)
            ->assertJsonPath('data.metrics.platform_fees', 50000)
            ->assertJsonPath('data.metrics.available_balance', 200000);

        $this->actingAs($readerUser, 'sanctum')
            ->postJson('/api/v1/reader/payouts', [
                'amount' => 150000,
                'bank_info' => 'VCB 0123456789 NGUYEN LAN PHUONG',
            ])->assertStatus(201);
    }
}
