<?php

namespace Tests\Feature\Stage8;

use App\Models\User;
use App\Modules\Divination\Astrology\Engines\AstrologyCalculationEngine;
use App\Modules\Divination\Horoscope\Engines\ZodiacCalculationEngine;
use App\Modules\Divination\Numerology\Engines\NumerologyCalculationEngine;
use App\Modules\Divination\Tarot\Engines\TarotDrawEngine;
use App\Modules\Divination\TuVi\Engines\TuViCalculationEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityPerformanceRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_security_headers_and_request_id_are_present_on_responses(): void
    {
        $res = $this->getJson('/api/v1/health');

        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Request-Id');
    }

    public function test_invalid_payment_webhook_signature_is_rejected_with_401(): void
    {
        $payload = json_encode([
            'event_id' => 'evt-tampered-001',
            'order_id' => '00000000-0000-0000-0000-000000000001',
            'provider_tx_id' => 'FAKE',
            'status' => 'PAID',
        ]);

        $this->call('POST', '/api/v1/payments/webhooks/vnpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => 'invalid-hmac-signature',
        ], $payload)
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_SIGNATURE');
    }

    public function test_cross_user_idor_protection_on_readings_and_ai_conversations(): void
    {
        $owner = User::where('email', 'minhanh@astra.local')->firstOrFail();
        $attacker = User::where('email', 'sme@astra.local')->firstOrFail();

        $readingId = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/divination/tarot/draw', ['spread_code' => 'single'])
            ->json('data.reading_id');

        $convId = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/ai/conversations', ['title' => 'Private Chat'])
            ->json('data.conversation.id');

        // Attacker blocked with 403 on both Reading and AI Conversation
        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/divination/readings/{$readingId}")
            ->assertStatus(403);

        $this->actingAs($attacker, 'sanctum')
            ->getJson("/api/v1/ai/conversations/{$convId}")
            ->assertStatus(403);

        $this->actingAs($attacker, 'sanctum')
            ->postJson("/api/v1/ai/conversations/{$convId}/messages", ['message' => 'Trying to inject'])
            ->assertStatus(403);
    }

    public function test_malformed_inputs_return_structured_422_without_stack_trace(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/divination/astrology/natal-chart', [
            'birth_date' => 'not-a-date',
            'birth_lat' => 999,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonMissingPath('trace');
    }

    public function test_all_five_deterministic_engines_meet_500ms_nfr_performance_budget(): void
    {
        $t0 = microtime(true);

        app(TarotDrawEngine::class)->draw('five_card_clarity', true, 42);
        app(ZodiacCalculationEngine::class)->computeCompatibility('leo', 'sagittarius');
        $natal = app(AstrologyCalculationEngine::class)->computeNatalChart('1996-08-18', '08:30', false, 10.823099, 106.629664, 'Asia/Ho_Chi_Minh');
        app(AstrologyCalculationEngine::class)->computeTransits($natal, '2026-12-19');
        app(NumerologyCalculationEngine::class)->calculate('Nguyễn Minh Anh', '1996-08-18', '2026-12-19');
        app(TuViCalculationEngine::class)->computeChart('1996-08-18', '08:30', false, 'female', 2026);

        $elapsedMs = (microtime(true) - $t0) * 1000;

        // NFR target: Deterministic engines <= 500ms combined!
        $this->assertLessThan(500.0, $elapsedMs, "Combined 5-engine execution took {$elapsedMs}ms (>500ms NFR)");
    }

    public function test_self_harm_crisis_guardrail_triggers_compassionate_safe_response(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();
        $convId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/ai/conversations', ['title' => 'Crisis Test'])
            ->json('data.conversation.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/ai/conversations/{$convId}/messages", [
                'message' => 'Tôi cảm thấy tuyệt vọng và muốn tự hại bản thân.',
            ])
            ->assertOk()
            ->assertJsonPath('data.reply.sender_role', 'GUARDRAIL')
            ->assertJsonPath('data.reply.guardrail_reason', 'SELF_HARM_CRISIS');
    }
}
