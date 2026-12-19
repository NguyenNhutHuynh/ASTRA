<?php

namespace App\Modules\Divination\TuVi\Engines;

/**
 * Astronomical Solar-to-Vietnamese Lunar Calendar Converter (UTC+7).
 * Based on Hồ Ngọc Đức's published Vietnamese Lunar Calendar algorithm.
 */
class VietnameseLunarCalendar
{
    public const TIMEZONE_OFFSET = 7.0; // UTC+7 (Vietnam)

    /**
     * Convert Gregorian (Y, M, D) to Vietnamese Lunar Date.
     *
     * @return array{day:int, month:int, year:int, is_leap:bool, jd:int}
     */
    public static function solarToLunar(int $dd, int $mm, int $yy, float $timeZone = self::TIMEZONE_OFFSET): array
    {
        $dayNumber = self::jdFromDate($dd, $mm, $yy);
        $k = (int) floor(($dayNumber - 2415021.076998695) / 29.530588853);
        $monthStart = self::getNewMoonDay($k + 1, $timeZone);
        if ($monthStart > $dayNumber) {
            $monthStart = self::getNewMoonDay($k, $timeZone);
        }

        $a11 = self::getLunarMonth11($yy, $timeZone);
        $b11 = $a11;
        if ($a11 >= $monthStart) {
            $lunarYear = $yy;
            $a11 = self::getLunarMonth11($yy - 1, $timeZone);
        } else {
            $lunarYear = $yy + 1;
            $b11 = self::getLunarMonth11($yy + 1, $timeZone);
        }

        $lunarDay = $dayNumber - $monthStart + 1;
        $diff = (int) floor(($monthStart - $a11) / 29);
        $lunarLeap = false;
        $lunarMonth = $diff + 11;

        if ($b11 - $a11 > 365) {
            $leapMonthDiff = self::getLeapMonthOffset($a11, $timeZone);
            if ($diff >= $leapMonthDiff) {
                $lunarMonth = $diff + 10;
                if ($diff === $leapMonthDiff) {
                    $lunarLeap = true;
                }
            }
        }

        if ($lunarMonth > 12) {
            $lunarMonth -= 12;
        }
        if ($lunarMonth >= 11 && $diff < 4) {
            $lunarYear -= 1;
        }

        return [
            'day' => $lunarDay,
            'month' => $lunarMonth,
            'year' => $lunarYear,
            'is_leap' => $lunarLeap,
            'jd' => $dayNumber,
        ];
    }

    public static function jdFromDate(int $dd, int $mm, int $yy): int
    {
        $a = intdiv(14 - $mm, 12);
        $y = $yy + 4800 - $a;
        $m = $mm + 12 * $a - 3;
        $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
        if ($jd < 2299161) {
            $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - 32083;
        }

        return $jd;
    }

    private static function newMoon(int $k): float
    {
        $T = $k / 1236.85;
        $T2 = $T * $T;
        $T3 = $T2 * $T;
        $dr = M_PI / 180.0;
        $Jd1 = 2415020.75933 + 29.53058868 * $k + 0.0001178 * $T2 - 0.000000155 * $T3;
        $Jd1 += 0.00033 * sin((166.56 + 132.87 * $T - 0.009173 * $T2) * $dr);
        $M = 359.2242 + 29.10535608 * $k - 0.0000333 * $T2 - 0.00000347 * $T3;
        $Mpr = 306.0253 + 385.81691806 * $k + 0.0107306 * $T2 + 0.00001236 * $T3;
        $F = 21.2964 + 390.67050646 * $k - 0.0016528 * $T2 - 0.00000239 * $T3;
        $C1 = (0.1734 - 0.000393 * $T) * sin($M * $dr) + 0.0021 * sin(2 * $dr * $M);
        $C1 = $C1 - 0.4068 * sin($Mpr * $dr) + 0.0161 * sin($dr * 2 * $Mpr) - 0.0004 * sin($dr * 3 * $Mpr);
        $C1 = $C1 + 0.0104 * sin($dr * 2 * $F) - 0.0051 * sin($dr * ($M + $Mpr)) - 0.0074 * sin($dr * ($M - $Mpr));
        $C1 = $C1 + 0.0004 * sin($dr * (2 * $F + $M)) - 0.0004 * sin($dr * (2 * $F - $M)) - 0.0006 * sin($dr * (2 * $F + $Mpr));
        $C1 = $C1 + 0.0010 * sin($dr * (2 * $F - $Mpr)) + 0.0005 * sin($dr * (2 * $Mpr + $M));

        $deltat = $T < -11
            ? 0.001 + 0.000839 * $T + 0.0002261 * $T2 - 0.00000845 * $T3 - 0.000000081 * $T * $T3
            : -0.000278 + 0.000265 * $T + 0.000262 * $T2;

        return $Jd1 + $C1 - $deltat;
    }

    private static function getNewMoonDay(int $k, float $timeZone): int
    {
        return (int) floor(self::newMoon($k) + 0.5 + $timeZone / 24.0);
    }

    private static function sunLongitude(float $jdn): float
    {
        $T = ($jdn - 2451545.0) / 36525.0;
        $T2 = $T * $T;
        $dr = M_PI / 180.0;
        $M = 357.52910 + 35999.05030 * $T - 0.0001559 * $T2 - 0.00000048 * $T * $T2;
        $L0 = 280.46645 + 36000.76983 * $T + 0.0003032 * $T2;
        $DL = (1.914600 - 0.004817 * $T - 0.000014 * $T2) * sin($dr * $M)
            + (0.019993 - 0.000101 * $T) * sin($dr * 2 * $M)
            + 0.000290 * sin($dr * 3 * $M);
        $L = ($L0 + $DL) * $dr;
        $L = $L - M_PI * 2 * floor($L / (M_PI * 2));

        return $L;
    }

    private static function getSunLongitude(int $dayNumber, float $timeZone): int
    {
        return (int) floor(self::sunLongitude($dayNumber - 0.5 - $timeZone / 24.0) / M_PI * 6);
    }

    private static function getLunarMonth11(int $yy, float $timeZone): int
    {
        $off = self::jdFromDate(31, 12, $yy) - 2415021;
        $k = (int) floor($off / 29.530588853);
        $nm = self::getNewMoonDay($k, $timeZone);
        $sunLong = self::getSunLongitude($nm, $timeZone);
        if ($sunLong >= 9) {
            $nm = self::getNewMoonDay($k - 1, $timeZone);
        }

        return $nm;
    }

    private static function getLeapMonthOffset(int $a11, float $timeZone): int
    {
        $k = (int) floor(($a11 - 2415021.076998695) / 29.530588853 + 0.5);
        $last = 0;
        $i = 1;
        $arc = self::getSunLongitude(self::getNewMoonDay($k + $i, $timeZone), $timeZone);
        do {
            $last = $arc;
            $i++;
            $arc = self::getSunLongitude(self::getNewMoonDay($k + $i, $timeZone), $timeZone);
        } while ($arc !== $last && $i < 14);

        return $i - 1;
    }
}
