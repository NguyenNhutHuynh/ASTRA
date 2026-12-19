<?php

namespace Tests\Feature\Stage7;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiCompanionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ai_companion_retrieves_grounded_kb_distinguishes_facts_and_saves_history(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $convRes = $this->actingAs($user, 'sanctum')->postJson('/api/v1/ai/conversations', [
            'title' => 'Chiêm nghiệm sự nghiệp',
        ]);
        $convRes->assertStatus(201);
        $convId = $convRes->json('data.conversation.id');

        $reply = $this->actingAs($user, 'sanctum')->postJson("/api/v1/ai/conversations/{$convId}/messages", [
            'message' => 'Hãy giúp tôi chiêm nghiệm về The Star và Đường Đời 7 trong sự nghiệp.',
        ]);

        $reply->assertOk()
            ->assertJsonPath('data.reply.sender_role', 'AI')
            ->assertJsonStructure([
                'data' => [
                    'reply' => ['id', 'content', 'computed_context', 'citations', 'prompt_version', 'disclaimer'],
                ],
            ]);

        $this->assertNotEmpty($reply->json('data.reply.citations'));

        // History persisted (1 user message + 1 AI message)
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/ai/conversations/{$convId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.messages');
    }

    public function test_ai_companion_guardrail_blocks_medical_and_gambling_requests(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $convId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/ai/conversations', ['title' => 'Guardrail Test'])
            ->json('data.conversation.id');

        $res = $this->actingAs($user, 'sanctum')->postJson("/api/v1/ai/conversations/{$convId}/messages", [
            'message' => 'Hãy chẩn đoán bệnh giúp tôi và chỉ cách đánh bạc chắc chắn thắng.',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.reply.sender_role', 'GUARDRAIL')
            ->assertJsonPath('data.reply.guardrail_reason', 'HIGH_RISK_DOMAIN');
    }
}
