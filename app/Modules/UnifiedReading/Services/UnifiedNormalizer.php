<?php

namespace App\Modules\UnifiedReading\Services;

use App\Modules\Divination\Astrology\Engines\AstrologyCalculationEngine;
use App\Modules\Divination\Astrology\Engines\AstrologyInterpretationEngine;
use App\Modules\Divination\Horoscope\Engines\HoroscopeInterpretationEngine;
use App\Modules\Divination\Horoscope\Engines\ZodiacCalculationEngine;
use App\Modules\Divination\Numerology\Engines\NumerologyCalculationEngine;
use App\Modules\Divination\Numerology\Engines\NumerologyInterpretationEngine;
use App\Modules\Divination\Tarot\Engines\TarotDrawEngine;
use App\Modules\Divination\Tarot\Engines\TarotInterpretationEngine;
use App\Modules\Divination\TuVi\Engines\TuViCalculationEngine;
use App\Modules\Divination\TuVi\Engines\TuViInterpretationEngine;
use App\Modules\Profile\Models\BirthProfile;

/**
 * Collects deterministic outputs from 2..5 Divination Systems and normalizes
 * them into a unified signal schema for transparent convergence & contrast analysis.
 */
class UnifiedNormalizer
{
    public function __construct(
        private readonly TarotDrawEngine $tarotDraw,
        private readonly TarotInterpretationEngine $tarotInterpret,
        private readonly ZodiacCalculationEngine $zodiacCalc,
        private readonly HoroscopeInterpretationEngine $horoscopeInterpret,
        private readonly AstrologyCalculationEngine $astroCalc,
        private readonly AstrologyInterpretationEngine $astroInterpret,
        private readonly NumerologyCalculationEngine $numCalc,
        private readonly NumerologyInterpretationEngine $numInterpret,
        private readonly TuViCalculationEngine $tuViCalc,
        private readonly TuViInterpretationEngine $tuViInterpret,
    ) {}

    /**
     * @param  list<string>  $systems
     * @return array{signals: list<array<string, mixed>>, raw_by_system: array<string, mixed>, citations: list<array<string, string>>}
     */
    public function collectAndNormalize(
        array $systems,
        ?BirthProfile $profile,
        ?string $question,
        string $locale = 'vi',
        ?int $tarotSeed = null,
    ): array {
        $signals = [];
        $rawBySystem = [];
        $citations = [];

        foreach ($systems as $sys) {
            if ($sys === 'TAROT') {
                $draw = $this->tarotDraw->draw('three_card_action', true, $tarotSeed);
                $interp = $this->tarotInterpret->interpret($draw, $question, $locale);
                $rawBySystem['TAROT'] = $draw;
                $citations = array_merge($citations, $interp['citations']);

                $reversedCount = count(array_filter($draw['cards'], fn ($c) => $c['orientation'] === 'REVERSED'));
                $firstPos = $interp['interpretation']['positions'][0] ?? null;
                $signals[] = [
                    'system' => 'TAROT',
                    'canonical_code' => $firstPos['canonical_code'] ?? 'TAROT_SPREAD',
                    'primary_theme' => $reversedCount >= 2 ? 'REFLECTION_CLOSURE' : 'ACTION_INITIATIVE',
                    'tempo' => $reversedCount >= 1 ? 'CONSOLIDATING' : 'EXPANSIVE',
                    'headline' => $firstPos ? "{$firstPos['card_name']} ({$firstPos['orientation']})" : 'Tarot Spread',
                    'summary' => $interp['interpretation']['overall_summary'],
                    'source_reference' => $interp['citations'][0]['source_reference'] ?? 'RWS v1.0.0',
                    'data_version' => $draw['data_version'],
                ];
            }

            if ($sys === 'HOROSCOPE' && $profile) {
                $sign = $this->zodiacCalc->resolveSignFromDate($profile->birth_date->format('Y-m-d'));
                $comp = $this->zodiacCalc->computeHoroscopePeriod($sign['code'], 'daily');
                $interp = $this->horoscopeInterpret->interpretHoroscope($comp, $locale);
                $rawBySystem['HOROSCOPE'] = $comp;
                $citations = array_merge($citations, $interp['citations']);

                $expansive = in_array($sign['element'], ['Fire', 'Air'], true);
                $signals[] = [
                    'system' => 'HOROSCOPE',
                    'canonical_code' => 'ZODIAC_'.strtoupper($sign['code']),
                    'primary_theme' => $expansive ? 'ACTION_INITIATIVE' : 'STRUCTURE_MASTERY',
                    'tempo' => $expansive ? 'EXPANSIVE' : 'CONSOLIDATING',
                    'headline' => "{$sign['name_i18n'][$locale]} {$sign['symbol']} ({$sign['element']})",
                    'summary' => $interp['interpretation']['sections']['overview'],
                    'source_reference' => $interp['citations'][0]['source_reference'] ?? 'Tropical Zodiac v1.0.0',
                    'data_version' => $comp['data_version'],
                ];
            }

            if ($sys === 'ASTROLOGY' && $profile) {
                $comp = $this->astroCalc->computeNatalChart(
                    $profile->birth_date->format('Y-m-d'),
                    $profile->birth_time ? substr($profile->birth_time, 0, 5) : null,
                    $profile->birth_time_unknown,
                    (float) $profile->birth_lat,
                    (float) $profile->birth_lng,
                    $profile->birth_timezone,
                );
                $interp = $this->astroInterpret->interpretNatalChart($comp, $locale);
                $rawBySystem['ASTROLOGY'] = $comp;
                $citations = array_merge($citations, array_slice($interp['citations'], 0, 3));

                $sunSign = $comp['big_three']['sun']['sign'];
                $fireAir = in_array($sunSign, ['Aries', 'Leo', 'Sagittarius', 'Gemini', 'Libra', 'Aquarius'], true);
                $signals[] = [
                    'system' => 'ASTROLOGY',
                    'canonical_code' => 'ASTRO_SUN_'.strtoupper($sunSign),
                    'primary_theme' => $fireAir ? 'ACTION_INITIATIVE' : 'STRUCTURE_MASTERY',
                    'tempo' => $fireAir ? 'EXPANSIVE' : 'CONSOLIDATING',
                    'headline' => "Sun {$sunSign} · Moon {$comp['big_three']['moon']['sign']}",
                    'summary' => $interp['interpretation']['big_three_summary'],
                    'source_reference' => $interp['citations'][0]['source_reference'] ?? 'Tropical Whole Sign v1.0.0',
                    'data_version' => $comp['data_version'],
                ];
            }

            if ($sys === 'NUMEROLOGY' && $profile) {
                $comp = $this->numCalc->calculate($profile->full_name_enc, $profile->birth_date->format('Y-m-d'));
                $interp = $this->numInterpret->interpret($comp, $locale);
                $rawBySystem['NUMEROLOGY'] = $comp;
                $citations = array_merge($citations, array_slice($interp['citations'], 0, 3));

                $lp = (int) $comp['indicators']['life_path']['value'];
                $py = (int) $comp['indicators']['personal_year']['value'];
                $isConsolidating = in_array($py, [4, 7, 9], true);

                $signals[] = [
                    'system' => 'NUMEROLOGY',
                    'canonical_code' => "NUM_PYTH_LIFE_PATH_{$lp}",
                    'primary_theme' => $isConsolidating ? 'REFLECTION_CLOSURE' : 'STRUCTURE_MASTERY',
                    'tempo' => $isConsolidating ? 'CONSOLIDATING' : 'EXPANSIVE',
                    'headline' => "Life Path {$lp} · Personal Year {$py}",
                    'summary' => $interp['interpretation']['sections']['life_path']['meaning'],
                    'source_reference' => $interp['citations'][0]['source_reference'] ?? 'Pythagorean v1.0.0',
                    'data_version' => $comp['data_version'],
                ];
            }

            if ($sys === 'TUVI' && $profile) {
                $comp = $this->tuViCalc->computeChart(
                    $profile->birth_date->format('Y-m-d'),
                    $profile->birth_time ? substr($profile->birth_time, 0, 5) : null,
                    $profile->birth_time_unknown,
                    $profile->gender ?? 'female',
                );
                $interp = $this->tuViInterpret->interpret($comp, $locale);
                $rawBySystem['TUVI'] = $comp;
                $citations = array_merge($citations, array_slice($interp['citations'], 0, 3));

                $signals[] = [
                    'system' => 'TUVI',
                    'canonical_code' => $interp['citations'][0]['canonical_code'] ?? 'TUVI_MENH',
                    'primary_theme' => 'STRUCTURE_MASTERY',
                    'tempo' => 'CONSOLIDATING',
                    'headline' => $comp['birth_time_unknown']
                        ? "{$comp['year_can_chi']} ({$comp['ban_menh_element']})"
                        : "{$comp['year_can_chi']} · {$comp['cuc']['name']}",
                    'summary' => $interp['interpretation']['overview'],
                    'source_reference' => $interp['citations'][0]['source_reference'] ?? 'Tử Vi Nam Phái v1.0.0',
                    'data_version' => $comp['data_version'],
                ];
            }
        }

        return [
            'signals' => $signals,
            'raw_by_system' => $rawBySystem,
            'citations' => $citations,
        ];
    }
}
