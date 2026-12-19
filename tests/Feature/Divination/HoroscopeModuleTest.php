<?php

namespace Tests\Feature\Divination;

use App\Modules\Divination\Horoscope\Engines\ZodiacCalculationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HoroscopeModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_zodiac_date_resolution_handles_capricorn_year_boundary(): void
    {
        $engine = app(ZodiacCalculationEngine::class);

        $this->assertSame('leo', $engine->resolveSignFromDate('1996-08-18')['code']);
        $this->assertSame('capricorn', $engine->resolveSignFromDate('1995-12-25')['code']);
        $this->assertSame('capricorn', $engine->resolveSignFromDate('1996-01-10')['code']);
        $this->assertSame('aries', $engine->resolveSignFromDate('2000-03-21')['code']);
    }

    public function test_compatibility_engine_calculates_exact_trine_and_opposition(): void
    {
        $engine = app(ZodiacCalculationEngine::class);

        $trine = $engine->computeCompatibility('leo', 'sagittarius');
        $this->assertSame(120, $trine['aspect_angle']);
        $this->assertSame('SAME_ELEMENT', $trine['element_harmony']);
        $this->assertSame(92, $trine['harmony_score']);

        $opp = $engine->computeCompatibility('aries', 'libra');
        $this->assertSame(180, $opp['aspect_angle']);
        $this->assertSame('POLAR_BALANCE', $opp['dynamic_code']);
    }

    public function test_horoscope_and_compatibility_apis_work_for_all_periods(): void
    {
        $this->getJson('/api/v1/divination/zodiac/signs')
            ->assertOk()
            ->assertJsonPath('data.metadata.sign_count', 12);

        foreach (['daily', 'weekly', 'monthly', 'yearly'] as $period) {
            $this->getJson("/api/v1/divination/horoscope?sign=leo&period={$period}&date=2026-12-19")
                ->assertOk()
                ->assertJsonPath('data.computed.period', $period)
                ->assertJsonPath('data.computed.sign_code', 'leo');
        }

        $this->getJson('/api/v1/divination/zodiac/compatibility?sign_a=leo&sign_b=libra')
            ->assertOk()
            ->assertJsonPath('data.computed.aspect_angle', 60);
    }
}
