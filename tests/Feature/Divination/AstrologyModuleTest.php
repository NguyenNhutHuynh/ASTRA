<?php

namespace Tests\Feature\Divination;

use App\Models\User;
use App\Modules\Divination\Astrology\Engines\AstrologyCalculationEngine;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AstrologyModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_julian_day_and_solar_sign_match_astronomical_reference(): void
    {
        $engine = app(AstrologyCalculationEngine::class);

        // Reference J2000.0 epoch: 2000-01-01 12:00:00 UTC == JD 2451545.0
        $jd = $engine->toJulianDay(CarbonImmutable::parse('2000-01-01 12:00:00', 'UTC'));
        $this->assertEqualsWithDelta(2451545.0, $jd, 0.0001);

        // 1996-08-18 08:30 UTC+7 -> Sun must be in Leo (~25° Leo)
        $chart = $engine->computeNatalChart('1996-08-18', '08:30', false, 10.823099, 106.629664, 'Asia/Ho_Chi_Minh');
        $this->assertSame('Leo', $chart['big_three']['sun']['sign']);
        $this->assertNotNull($chart['big_three']['rising']);
        $this->assertCount(10, $chart['planets']);
        $this->assertCount(12, $chart['houses']);
    }

    public function test_astrology_engine_omits_rising_and_houses_when_birth_time_unknown_br03(): void
    {
        $engine = app(AstrologyCalculationEngine::class);
        $chart = $engine->computeNatalChart('1996-08-18', null, true, 10.823099, 106.629664, 'Asia/Ho_Chi_Minh');

        $this->assertNull($chart['big_three']['rising']);
        $this->assertCount(0, $chart['houses']);
        $this->assertSame('±6° (birth_time_unknown)', $chart['big_three']['moon']['uncertainty_note']);
    }

    public function test_astrology_natal_and_transits_apis_persist_and_return_data(): void
    {
        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/divination/astrology/natal-chart', [])
            ->assertStatus(201)
            ->assertJsonPath('data.computed.big_three.sun.sign', 'Leo')
            ->assertJsonCount(12, 'data.computed.houses');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/divination/astrology/transits?date=2026-12-19')
            ->assertOk()
            ->assertJsonCount(10, 'data.transits.transit_planets');
    }
}
