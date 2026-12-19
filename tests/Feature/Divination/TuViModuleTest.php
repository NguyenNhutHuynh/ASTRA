<?php

namespace Tests\Feature\Divination;

use App\Models\User;
use App\Modules\Divination\TuVi\Engines\TuViCalculationEngine;
use App\Modules\Divination\TuVi\Engines\VietnameseLunarCalendar;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TuViModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_vietnamese_lunar_calendar_matches_known_tet_and_leap_dates(): void
    {
        // Tết Nguyên Đán Bính Tý: 1996-02-19 -> 01/01/1996 Âm lịch
        $tet1996 = VietnameseLunarCalendar::solarToLunar(19, 2, 1996);
        $this->assertSame(1, $tet1996['day']);
        $this->assertSame(1, $tet1996['month']);
        $this->assertSame(1996, $tet1996['year']);
        $this->assertFalse($tet1996['is_leap']);

        // Tết Nguyên Đán Giáp Thìn: 2024-02-10 -> 01/01/2024 Âm lịch
        $tet2024 = VietnameseLunarCalendar::solarToLunar(10, 2, 2024);
        $this->assertSame(1, $tet2024['day']);
        $this->assertSame(1, $tet2024['month']);
        $this->assertSame(2024, $tet2024['year']);

        // 1996-08-18 -> 05/07/1996 Âm lịch
        $aug1996 = VietnameseLunarCalendar::solarToLunar(18, 8, 1996);
        $this->assertSame(5, $aug1996['day']);
        $this->assertSame(7, $aug1996['month']);
        $this->assertSame(1996, $aug1996['year']);
    }

    public function test_tuvi_chart_places_all_14_main_stars_12_palaces_and_cycles(): void
    {
        $engine = app(TuViCalculationEngine::class);
        $chart = $engine->computeChart('1996-08-18', '08:30', false, 'female', 2026);

        $this->assertSame('Bính Tý', $chart['year_can_chi']);
        $this->assertSame('Dương Nữ', $chart['am_duong']);
        $this->assertCount(12, $chart['palaces']);

        // Verify all 14 Chính Tinh are placed exactly once across the 12 palaces
        $allPlacedMainStars = [];
        foreach ($chart['palaces'] as $p) {
            foreach ($p['main_stars'] as $s) {
                $allPlacedMainStars[] = $s;
            }
        }
        $this->assertCount(14, $allPlacedMainStars);
        $this->assertCount(14, array_unique($allPlacedMainStars));

        // Verify Đại hạn, Tiểu hạn, Lưu niên exist
        $this->assertCount(12, $chart['dai_han']['all']);
        $this->assertNotNull($chart['dai_han']['current']);
        $this->assertSame(2026, $chart['tieu_han']['target_year']);
        $this->assertSame(2026, $chart['luu_nien']['target_year']);
    }

    public function test_tuvi_respects_missing_birth_time_br03_and_api_saves_reading(): void
    {
        $engine = app(TuViCalculationEngine::class);
        $partial = $engine->computeChart('1996-08-18', null, true, 'female', 2026);
        $this->assertTrue($partial['birth_time_unknown']);
        $this->assertCount(0, $partial['palaces']);

        $user = User::where('email', 'minhanh@astra.local')->firstOrFail();
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/divination/tuvi/chart', ['target_year' => 2026])
            ->assertStatus(201)
            ->assertJsonPath('data.computed.year_can_chi', 'Bính Tý')
            ->assertJsonCount(12, 'data.computed.palaces');
    }
}
