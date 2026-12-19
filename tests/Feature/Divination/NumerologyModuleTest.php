<?php

namespace Tests\Feature\Divination;

use App\Models\User;
use App\Modules\Divination\Numerology\Engines\NumerologyCalculationEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NumerologyModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pythagoras_formulas_preserve_master_numbers_and_verify_math(): void
    {
        $engine = app(NumerologyCalculationEngine::class);

        // 1996-08-18: Month(8) + Day(18->9) + Year(1996->25->7) = 24 -> 6
        // Birthday: 18 -> 9
        // Personal Year 2026: Day(9) + Month(8) + Year(2026->10->1) = 18 -> 9
        // Personal Month 12/2026: 9 + 12 = 21 -> 3
        $res = $engine->calculate('Nguyễn Minh Anh', '1996-08-18', '2026-12-19');

        $this->assertSame('NGUYEN MINH ANH', $res['normalized_name']);
        $this->assertSame(6, $res['indicators']['life_path']['value']);
        $this->assertSame(9, $res['indicators']['birthday']['value']);
        $this->assertSame(9, $res['indicators']['personal_year']['value']);
        $this->assertSame(3, $res['indicators']['personal_month']['value']);
        $this->assertSame($res['indicators']['expression']['value'], $res['indicators']['destiny']['value']);

        // Master number preservation test: 1992-11-29 -> Month(11) + Day(29->11) + Year(1992->21->3) = 25 -> 7; Birthday 29 -> 11
        $master = $engine->calculate('An', '1992-11-29', '2026-05-01');
        $this->assertSame(11, $master['indicators']['birthday']['value']);
        $this->assertSame(22, $engine->reduce(22, true));
        $this->assertSame(33, $engine->reduce(33, true));
    }

    public function test_numerology_api_calculates_and_saves_reading(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/divination/numerology/calculate', ['target_date' => '2026-12-19'])
            ->assertStatus(201)
            ->assertJsonPath('data.computed.indicators.life_path.value', 6)
            ->assertJsonPath('data.computed.indicators.personal_year.value', 9)
            ->assertJsonCount(7, 'data.citations');
    }
}
