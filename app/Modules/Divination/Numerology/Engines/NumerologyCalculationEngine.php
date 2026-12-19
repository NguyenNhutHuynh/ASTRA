<?php

namespace App\Modules\Divination\Numerology\Engines;

use App\Modules\Divination\Numerology\Knowledge\NumerologyKnowledgeRepository;
use App\Modules\Shared\Support\VietnameseNameNormalizer;
use Carbon\CarbonImmutable;

/**
 * Pure deterministic Pythagorean Numerology Calculation Engine.
 * Computes Life Path, Birthday, Soul Urge, Expression, Destiny, Personal Year & Personal Month.
 */
class NumerologyCalculationEngine
{
    private const MASTER_NUMBERS = [11, 22, 33];

    public function __construct(
        private readonly NumerologyKnowledgeRepository $knowledge,
    ) {}

    public function calculate(string $fullName, string $birthDate, ?string $targetDate = null): array
    {
        $normalized = VietnameseNameNormalizer::normalize($fullName);
        $birth = CarbonImmutable::parse($birthDate);
        $target = $targetDate ? CarbonImmutable::parse($targetDate) : CarbonImmutable::now('Asia/Ho_Chi_Minh');

        $day = (int) $birth->day;
        $month = (int) $birth->month;
        $year = (int) $birth->year;

        // 1. Life Path (Component method: reduce Month, Day, Year separately, then sum)
        $rMonth = $this->reduce($month, true);
        $rDay = $this->reduce($day, true);
        $rYear = $this->reduce($this->sumDigits($year), true);
        $lpSum = $rMonth + $rDay + $rYear;
        $lifePath = $this->reduce($lpSum, true);

        // 2. Birthday Number (preserve 11 and 22)
        $birthday = $this->reduce($day, true);

        // 3. Expression / Destiny (all letters) & Soul Urge (vowels)
        $map = $this->knowledge->letterMap();
        $words = array_values(array_filter(explode(' ', $normalized)));

        $allWordSums = [];
        $vowelWordSums = [];
        foreach ($words as $word) {
            $letters = str_split($word);
            $hasStandardVowel = count(array_intersect($letters, ['A', 'E', 'I', 'O', 'U'])) > 0;
            $wordAll = 0;
            $wordVowels = 0;

            foreach ($letters as $ch) {
                $val = $map[$ch] ?? 0;
                $wordAll += $val;
                $isVowel = in_array($ch, ['A', 'E', 'I', 'O', 'U'], true)
                    || ($ch === 'Y' && ! $hasStandardVowel);
                if ($isVowel) {
                    $wordVowels += $val;
                }
            }

            $allWordSums[] = $this->reduce($wordAll, true);
            if ($wordVowels > 0) {
                $vowelWordSums[] = $this->reduce($wordVowels, true);
            }
        }

        $expressionRaw = array_sum($allWordSums);
        $expression = $this->reduce($expressionRaw, true);
        // In Pythagorean Numerology, Destiny is derived from the full birth name (equivalent to Expression)
        $destiny = $expression;

        $soulUrgeRaw = array_sum($vowelWordSums);
        $soulUrge = $soulUrgeRaw > 0 ? $this->reduce($soulUrgeRaw, true) : 0;

        // 4. Personal Year & Personal Month (reduced single digit 1..9 standard cycle)
        $targetYear = (int) $target->year;
        $targetMonth = (int) $target->month;
        $pyRaw = $this->reduce($day, false) + $this->reduce($month, false) + $this->reduce($this->sumDigits($targetYear), false);
        $personalYear = $this->reduce($pyRaw, false);
        $personalMonth = $this->reduce($personalYear + $targetMonth, false);

        // 5. Birth Chart 3x3 Grid & Pythagoras Arrows (from DDMMYYYY)
        $birthDigitsStr = sprintf('%02d%02d%04d', $day, $month, $year);
        $gridCounts = array_fill(1, 9, 0);
        foreach (str_split($birthDigitsStr) as $ch) {
            $d = (int) $ch;
            if ($d >= 1 && $d <= 9) {
                $gridCounts[$d]++;
            }
        }

        $arrowLines = [
            '1-2-3' => [1, 2, 3],
            '4-5-6' => [4, 5, 6],
            '7-8-9' => [7, 8, 9],
            '1-4-7' => [1, 4, 7],
            '2-5-8' => [2, 5, 8],
            '3-6-9' => [3, 6, 9],
            '1-5-9' => [1, 5, 9],
            '3-5-7' => [3, 5, 7],
        ];
        $strengthArrows = [];
        $emptyArrows = [];
        foreach ($arrowLines as $code => $nums) {
            if ($gridCounts[$nums[0]] > 0 && $gridCounts[$nums[1]] > 0 && $gridCounts[$nums[2]] > 0) {
                $strengthArrows[] = $code;
            } elseif ($gridCounts[$nums[0]] === 0 && $gridCounts[$nums[1]] === 0 && $gridCounts[$nums[2]] === 0) {
                $emptyArrows[] = $code;
            }
        }

        // 6. 4 Life Pinnacles & 4 Challenges (Pythagoras Pyramid)
        $mSingle = $this->reduce($month, false);
        $dSingle = $this->reduce($day, false);
        $ySingle = $this->reduce($this->sumDigits($year), false);
        $lpSingle = $this->reduce($lifePath, false);

        $age1End = 36 - $lpSingle;
        $age2End = $age1End + 9;
        $age3End = $age2End + 9;

        $p1 = $this->reduce($mSingle + $dSingle, true);
        $p2 = $this->reduce($dSingle + $ySingle, true);
        $p3 = $this->reduce($p1 + $p2, true);
        $p4 = $this->reduce($mSingle + $ySingle, true);

        $c1 = abs($mSingle - $dSingle);
        $c2 = abs($dSingle - $ySingle);
        $c3 = abs($c1 - $c2);
        $c4 = abs($mSingle - $ySingle);

        $pinnacles = [
            ['stage' => 1, 'from_age' => 0, 'to_age' => $age1End, 'peak_year' => $year + $age1End, 'value' => $p1, 'challenge' => $c1],
            ['stage' => 2, 'from_age' => $age1End + 1, 'to_age' => $age2End, 'peak_year' => $year + $age2End, 'value' => $p2, 'challenge' => $c2],
            ['stage' => 3, 'from_age' => $age2End + 1, 'to_age' => $age3End, 'peak_year' => $year + $age3End, 'value' => $p3, 'challenge' => $c3],
            ['stage' => 4, 'from_age' => $age3End + 1, 'to_age' => null, 'peak_year' => $year + $age3End + 9, 'value' => $p4, 'challenge' => $c4],
        ];

        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'normalized_name' => $normalized,
            'birth_date' => $birth->format('Y-m-d'),
            'target_date' => $target->format('Y-m-d'),
            'birth_chart' => [
                'digits_raw' => $birthDigitsStr,
                'counts' => $gridCounts,
                'strength_arrows' => $strengthArrows,
                'empty_arrows' => $emptyArrows,
            ],
            'pinnacles' => $pinnacles,
            'indicators' => [
                'life_path' => [
                    'value' => $lifePath,
                    'formula' => sprintf('Month(%d→%d) + Day(%d→%d) + Year(%d→%d) = %d → %d', $month, $rMonth, $day, $rDay, $year, $rYear, $lpSum, $lifePath),
                ],
                'birthday' => [
                    'value' => $birthday,
                    'formula' => sprintf('Day(%d) → %d', $day, $birthday),
                ],
                'soul_urge' => [
                    'value' => $soulUrge,
                    'formula' => sprintf('Vowels(%s) = %d → %d', implode('+', $vowelWordSums) ?: '0', $soulUrgeRaw, $soulUrge),
                ],
                'expression' => [
                    'value' => $expression,
                    'formula' => sprintf('Words(%s) = %d → %d', implode('+', $allWordSums) ?: '0', $expressionRaw, $expression),
                ],
                'destiny' => [
                    'value' => $destiny,
                    'formula' => sprintf('Pythagorean Full-Name Destiny = Expression (%d)', $destiny),
                ],
                'personal_year' => [
                    'value' => $personalYear,
                    'year' => $targetYear,
                    'formula' => sprintf('Day(%d) + Month(%d) + TargetYear(%d) = %d → %d', $this->reduce($day, false), $this->reduce($month, false), $this->reduce($this->sumDigits($targetYear), false), $pyRaw, $personalYear),
                ],
                'personal_month' => [
                    'value' => $personalMonth,
                    'month' => $targetMonth,
                    'formula' => sprintf('PersonalYear(%d) + TargetMonth(%d) = %d → %d', $personalYear, $targetMonth, $personalYear + $targetMonth, $personalMonth),
                ],
            ],
        ];
    }

    public function reduce(int $n, bool $preserveMaster = true): int
    {
        $val = abs($n);
        while ($val > 9) {
            if ($preserveMaster && in_array($val, self::MASTER_NUMBERS, true)) {
                return $val;
            }
            $val = $this->sumDigits($val);
        }

        return $val;
    }

    private function sumDigits(int $n): int
    {
        return array_sum(array_map('intval', str_split((string) abs($n))));
    }
}
