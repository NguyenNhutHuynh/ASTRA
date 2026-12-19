<?php

namespace App\Modules\Divination\Horoscope\Engines;

use App\Modules\Divination\Horoscope\Knowledge\ZodiacKnowledgeRepository;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Pure deterministic Calculation Engine for Zodiac Sun Sign, Period Keys & Sign Compatibility.
 */
class ZodiacCalculationEngine
{
    public function __construct(
        private readonly ZodiacKnowledgeRepository $knowledge,
    ) {}

    public function resolveSignFromDate(string $birthDate): array
    {
        $date = CarbonImmutable::parse($birthDate);
        $mmdd = $date->format('m-d');

        foreach ($this->knowledge->allSigns() as $sign) {
            if ($sign['start'] <= $sign['end']) {
                if ($mmdd >= $sign['start'] && $mmdd <= $sign['end']) {
                    return $sign;
                }
            } else {
                // Capricorn wrap-around (12-22 to 01-19)
                if ($mmdd >= $sign['start'] || $mmdd <= $sign['end']) {
                    return $sign;
                }
            }
        }

        throw new InvalidArgumentException("Could not resolve zodiac sign for date: {$birthDate}");
    }

    public function computeHoroscopePeriod(string $signCode, string $period = 'daily', ?string $targetDate = null): array
    {
        $sign = $this->knowledge->findSign($signCode);
        if ($sign === null) {
            throw new InvalidArgumentException("Unsupported zodiac sign: {$signCode}");
        }

        $date = $targetDate ? CarbonImmutable::parse($targetDate) : CarbonImmutable::now('Asia/Ho_Chi_Minh');

        $periodKey = match ($period) {
            'daily' => $date->format('Y-m-d'),
            'weekly' => $date->format('o-\WW'),
            'monthly' => $date->format('Y-m'),
            'yearly' => $date->format('Y'),
            default => throw new InvalidArgumentException("Unsupported period: {$period}"),
        };

        $hash = crc32("{$sign['code']}|{$period}|{$periodKey}");
        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'sign_code' => $sign['code'],
            'period' => $period,
            'period_key' => $periodKey,
            'deterministic_seed' => $hash,
        ];
    }

    public function computeCompatibility(string $signCodeA, string $signCodeB): array
    {
        $signA = $this->knowledge->findSign($signCodeA);
        $signB = $this->knowledge->findSign($signCodeB);
        if ($signA === null || $signB === null) {
            throw new InvalidArgumentException('Invalid zodiac sign code provided for compatibility.');
        }

        $diff = abs($signA['index'] - $signB['index']);
        $steps = min($diff, 12 - $diff); // 0..6 (each step = 30 degrees)
        $angle = $steps * 30;

        [$aspectName, $baseScore, $dynamicCode] = match ($steps) {
            0 => ['Conjunction (0°)', 82, 'MIRROR'],
            1 => ['Semi-sextile (30°)', 62, 'ADJACENT_GROWTH'],
            2 => ['Sextile (60°)', 86, 'COMPLEMENTARY_FLOW'],
            3 => ['Square (90°)', 68, 'DYNAMIC_TENSION'],
            4 => ['Trine (120°)', 92, 'ELEMENTAL_HARMONY'],
            5 => ['Quincunx (150°)', 64, 'CREATIVE_ADJUSTMENT'],
            6 => ['Opposition (180°)', 78, 'POLAR_BALANCE'],
        };

        $sameElement = $signA['element'] === $signB['element'];
        $complementaryElement = in_array([$signA['element'], $signB['element']], [
            ['Fire', 'Air'], ['Air', 'Fire'], ['Earth', 'Water'], ['Water', 'Earth'],
        ], true);

        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'sign_a' => $signA['code'],
            'sign_b' => $signB['code'],
            'zodiac_steps' => $steps,
            'aspect_angle' => $angle,
            'aspect_name' => $aspectName,
            'dynamic_code' => $dynamicCode,
            'element_pair' => "{$signA['element']} + {$signB['element']}",
            'element_harmony' => $sameElement ? 'SAME_ELEMENT' : ($complementaryElement ? 'COMPLEMENTARY' : 'CONTRASTING'),
            'modality_pair' => "{$signA['modality']} + {$signB['modality']}",
            'harmony_score' => $baseScore,
        ];
    }
}
