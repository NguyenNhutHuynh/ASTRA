<?php

namespace Tests\Feature\Divination;

use App\Models\User;
use App\Modules\Divination\Tarot\Engines\TarotDrawEngine;
use App\Modules\Divination\Tarot\Knowledge\TarotKnowledgeRepository;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarotModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tarot_knowledge_base_has_exact_78_unique_rws_cards(): void
    {
        $repo = app(TarotKnowledgeRepository::class);
        $cards = $repo->allCards();

        $this->assertCount(78, $cards);
        $codes = array_column($cards, 'canonical_code');
        $this->assertCount(78, array_unique($codes));

        $majors = array_filter($cards, fn ($c) => $c['arcana'] === 'MAJOR');
        $minors = array_filter($cards, fn ($c) => $c['arcana'] === 'MINOR');
        $this->assertCount(22, $majors);
        $this->assertCount(56, $minors);
    }

    public function test_tarot_draw_engine_returns_unique_cards_and_respects_reversed_flag(): void
    {
        $engine = app(TarotDrawEngine::class);
        $draw = $engine->draw('five_card_clarity', false, 20261219);

        $this->assertCount(5, $draw['cards']);
        $codes = array_column($draw['cards'], 'canonical_code');
        $this->assertCount(5, array_unique($codes));
        foreach ($draw['cards'] as $card) {
            $this->assertSame('UPRIGHT', $card['orientation']);
        }
    }

    public function test_tarot_draw_api_persists_reading_citations_and_history(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $this->getJson('/api/v1/divination/tarot/deck')
            ->assertOk()
            ->assertJsonPath('data.metadata.card_count', 78);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/divination/tarot/draw', [
            'spread_code' => 'three_card_action',
            'allow_reversed' => true,
            'question' => 'Tôi nên tập trung kỹ năng nào trong quý tới?',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data.computed.cards')
            ->assertJsonCount(3, 'data.citations');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/divination/tarot/history')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_tarot_manual_selection_supports_3_to_7_cards_topic_mode_images_and_contact(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        // All 78 cards must have image_url
        $cards = app(TarotKnowledgeRepository::class)->allCards();
        foreach ($cards as $c) {
            $this->assertNotEmpty($c['image_url']);
        }

        // Selecting fewer than 3 cards must fail validation (422)
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/divination/tarot/draw', [
            'mode' => 'topic',
            'topic' => 'love',
            'selected_cards' => ['TAROT_RWS_MAJ_00', 'TAROT_RWS_MAJ_01'],
        ])->assertStatus(422);

        // Selecting 5 cards in Topic mode succeeds & returns contact footer
        $res = $this->actingAs($user, 'sanctum')->postJson('/api/v1/divination/tarot/draw', [
            'mode' => 'topic',
            'topic' => 'career',
            'selected_cards' => [
                'TAROT_RWS_MAJ_00',
                'TAROT_RWS_MAJ_17',
                'TAROT_RWS_PENTACLES_08',
                'TAROT_RWS_WANDS_01',
                'TAROT_RWS_CUPS_06',
            ],
            'allow_reversed' => true,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.computed.mode', 'topic')
            ->assertJsonPath('data.computed.topic', 'career')
            ->assertJsonCount(5, 'data.interpretation.positions')
            ->assertJsonPath('data.interpretation.personal_energy_contact.name', 'Nguyễn Nhựt Huỳnh')
            ->assertJsonPath('data.interpretation.personal_energy_contact.zalo', '0382583013');
    }
}
