<?php

namespace Tests\Feature\Divination;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeepDivinationSystemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deep_horoscope_and_compatibility_return_scores_and_profiles(): void
    {
        $res = $this->getJson('/api/v1/divination/horoscope?sign=leo&period=daily');
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'interpretation' => [
                        'sign_name', 'element_vi', 'modality_vi', 'ruler_vi',
                        'energy_scores' => ['love', 'career', 'finance', 'health'],
                        'sign_profile' => ['love_style', 'career_style', 'money_style', 'lucky_colors', 'gemstone'],
                        'sections' => ['overview', 'work', 'relationships', 'finance', 'health', 'growth_reminder'],
                    ],
                ],
            ]);

        $compat = $this->getJson('/api/v1/divination/zodiac/compatibility?sign_a=leo&sign_b=sagittarius');
        $compat->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'interpretation' => [
                        'harmony_score',
                        'breakdown' => ['love', 'communication', 'trust', 'teamwork'],
                        'advice',
                    ],
                ],
            ]);
    }

    public function test_deep_astrology_numerology_tuvi_and_esoteric_engines(): void
    {
        $user = User::factory()->create();

        // 1. Astrology deep natal + inline transits
        $astro = $this->actingAs($user)->postJson('/api/v1/divination/astrology/natal-chart', [
            'birth_date' => '1998-08-15',
            'birth_time' => '09:30',
            'birth_time_unknown' => false,
            'birth_lat' => 10.823099,
            'birth_lng' => 106.629664,
        ]);
        $astro->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'interpretation' => [
                        'big_three_details' => ['sun', 'moon', 'rising'],
                        'element_balance' => ['counts', 'percentages', 'dominant_vi'],
                        'modality_balance' => ['counts', 'percentages', 'dominant_vi'],
                        'aspect_interpretations',
                    ],
                ],
            ]);

        $transits = $this->actingAs($user)->getJson('/api/v1/divination/astrology/transits?birth_date=1998-08-15&birth_time=09:30&birth_time_unknown=0');
        $transits->assertOk()->assertJsonPath('success', true);

        // 2. Numerology 3x3 Birth Chart + Arrows + 4 Pinnacles
        $num = $this->actingAs($user)->postJson('/api/v1/divination/numerology/calculate', [
            'full_name' => 'Nguyễn Minh Anh',
            'birth_date' => '1998-08-15',
        ]);
        $num->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'computed' => [
                        'birth_chart' => ['counts', 'strength_arrows', 'empty_arrows'],
                        'pinnacles',
                    ],
                    'interpretation' => [
                        'arrows' => ['strengths', 'empty'],
                        'pinnacles',
                    ],
                ],
            ]);
        $this->assertCount(4, $num->json('data.computed.pinnacles'));

        // 3. Tu Vi all 12 palaces + Menh-Cuc relation
        $tuvi = $this->actingAs($user)->postJson('/api/v1/divination/tuvi/chart', [
            'birth_date' => '1998-08-15',
            'birth_time' => '10:00',
            'birth_time_unknown' => false,
            'gender' => 'female',
            'target_year' => 2026,
        ]);
        $tuvi->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'interpretation' => [
                        'menh_cuc_relation' => ['label', 'desc'],
                        'all_palaces' => ['MENH', 'QUAN_LOC', 'TAI_BACH', 'PHU_THE', 'PHUC_DUC'],
                    ],
                ],
            ]);
        $this->assertCount(12, $tuvi->json('data.interpretation.all_palaces'));

        // 4. Esoteric: I Ching 64 Hexagrams (with moving line -> transformed hexagram)
        $iching = $this->actingAs($user)->postJson('/api/v1/divination/esoteric/iching', [
            'question' => 'Hướng đi sự nghiệp năm nay?',
            'lines' => [9, 7, 7, 8, 8, 8], // Lower Càn (111), Upper Khôn (000) = Địa Thiên Thái (#11), Line 1 moving -> Địa Phong Thăng (#46)
        ]);
        $iching->assertCreated()
            ->assertJsonPath('data.computed.primary.number', 11)
            ->assertJsonPath('data.computed.primary.name', 'Địa Thiên Thái')
            ->assertJsonPath('data.computed.transformed.number', 46)
            ->assertJsonPath('data.computed.transformed.name', 'Địa Phong Thăng');

        // 5. Esoteric: Five Elements & Four Pillars (Bát Tự)
        $battu = $this->actingAs($user)->postJson('/api/v1/divination/esoteric/five-elements', [
            'birth_date' => '1998-08-15',
            'birth_hour' => 10,
        ]);
        $battu->assertCreated()
            ->assertJsonPath('data.computed.nap_am', 'Thành Đầu Thổ')
            ->assertJsonStructure([
                'data' => [
                    'computed' => ['pillars' => ['year', 'month', 'day', 'hour'], 'elements_count', 'dominant_element', 'deficient_element'],
                    'interpretation' => ['overview', 'day_master_traits', 'balance_advice', 'guide'],
                ],
            ]);
    }
}
