<?php

namespace Tests\Feature\Stage7;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedReadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unified_reading_synthesizes_five_systems_with_transparent_contrasts_and_citations(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/unified/readings', [
            'systems' => ['TAROT', 'HOROSCOPE', 'ASTROLOGY', 'NUMEROLOGY', 'TUVI'],
            'theme' => 'career',
            'question' => 'Giai đoạn này tôi nên mở rộng vai trò quản lý hay tập trung củng cố chuyên môn?',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'data.computed.included_systems')
            ->assertJsonStructure([
                'data' => [
                    'reading_id',
                    'report' => [
                        'executive_summary',
                        'convergence',
                        'divergences_and_nuances',
                        'system_signals',
                        'reflection_questions',
                        'disclaimer',
                    ],
                    'citations',
                ],
            ]);

        // Transparent contrast must be surfaced (Leo/Sun expansive vs Numerology PY9/TuVi consolidating)
        $this->assertNotEmpty($res->json('data.report.divergences_and_nuances'));
        $this->assertNotEmpty($res->json('data.citations'));

        $readingId = $res->json('data.reading_id');

        // User can retrieve saved report
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/unified/readings/{$readingId}")
            ->assertOk()
            ->assertJsonPath('data.reading.reading_type', 'UNIFIED');
    }

    public function test_unified_reading_requires_at_least_two_systems(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/unified/readings', [
            'systems' => ['TAROT'],
            'theme' => 'self',
        ])->assertStatus(422);
    }
}
