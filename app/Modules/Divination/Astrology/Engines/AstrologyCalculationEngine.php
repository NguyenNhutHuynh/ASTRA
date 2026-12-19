<?php

namespace App\Modules\Divination\Astrology\Engines;

use App\Modules\Divination\Astrology\Knowledge\AstrologyKnowledgeRepository;
use Carbon\CarbonImmutable;

/**
 * Pure deterministic Astronomical Calculation Engine for Western Astrology
 * (Tropical Zodiac + Whole Sign Houses, Julian Day, Planetary Longitudes, Ascendant, Aspects, Transits).
 */
class AstrologyCalculationEngine
{
    public function __construct(
        private readonly AstrologyKnowledgeRepository $knowledge,
    ) {}

    public function computeNatalChart(
        string $birthDate,
        ?string $birthTime,
        bool $birthTimeUnknown,
        float $lat,
        float $lng,
        string $timezone = 'Asia/Ho_Chi_Minh',
    ): array {
        $effectiveTime = $birthTimeUnknown || ! $birthTime ? '12:00:00' : (strlen($birthTime) === 5 ? "{$birthTime}:00" : $birthTime);
        $utc = CarbonImmutable::parse("{$birthDate} {$effectiveTime}", $timezone)->setTimezone('UTC');
        $jd = $this->toJulianDay($utc);
        $d = $jd - 2451545.0; // Days since J2000.0

        $longitudes = $this->computeAllPlanetaryLongitudes($d);

        // Ascendant & Whole Sign Houses (strictly omitted if birth_time_unknown = true per BR-03)
        $rising = null;
        $houses = [];
        $risingSignIndex = null;

        if (! $birthTimeUnknown && $birthTime !== null) {
            $ascDeg = $this->computeAscendant($jd, $lat, $lng);
            $rising = $this->formatLongitude($ascDeg);
            $risingSignIndex = $rising['sign_index'];

            $signs = $this->knowledge->signs();
            for ($h = 1; $h <= 12; $h++) {
                $signIdx = ($risingSignIndex + $h - 1) % 12;
                $houses[] = [
                    'house' => $h,
                    'sign' => $signs[$signIdx],
                    'sign_index' => $signIdx,
                    'cusp_degree' => $signIdx * 30.0,
                ];
            }
        }

        $planets = [];
        foreach ($longitudes as $planetName => $lon) {
            $pos = $this->formatLongitude($lon);
            $houseNum = $risingSignIndex !== null
                ? (($pos['sign_index'] - $risingSignIndex + 12) % 12) + 1
                : null;

            $planets[$planetName] = array_merge($pos, [
                'planet' => $planetName,
                'house' => $houseNum,
                'uncertainty_note' => ($planetName === 'Moon' && $birthTimeUnknown) ? '±6° (birth_time_unknown)' : null,
            ]);
        }

        $aspects = $this->computeAspectsBetween($longitudes, $longitudes, true);
        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'julian_day' => round($jd, 6),
            'utc_timestamp' => $utc->toIso8601String(),
            'birth_time_unknown' => $birthTimeUnknown,
            'big_three' => [
                'sun' => $planets['Sun'],
                'moon' => $planets['Moon'],
                'rising' => $rising,
            ],
            'planets' => array_values($planets),
            'houses' => $houses,
            'aspects' => $aspects,
        ];
    }

    public function computeTransits(array $natalChart, ?string $targetDate = null): array
    {
        $utc = $targetDate
            ? CarbonImmutable::parse("{$targetDate} 12:00:00", 'UTC')
            : CarbonImmutable::now('UTC');
        $jd = $this->toJulianDay($utc);
        $transitLongs = $this->computeAllPlanetaryLongitudes($jd - 2451545.0);

        $natalLongs = [];
        foreach ($natalChart['planets'] as $p) {
            if (in_array($p['planet'], ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars'], true)) {
                $natalLongs[$p['planet']] = $p['longitude'];
            }
        }
        if (! empty($natalChart['big_three']['rising'])) {
            $natalLongs['Ascendant'] = $natalChart['big_three']['rising']['longitude'];
        }

        $transitAspects = $this->computeAspectsBetween($transitLongs, $natalLongs, false, 4.0);
        $formattedTransits = [];
        foreach ($transitLongs as $name => $lon) {
            $formattedTransits[] = array_merge(['planet' => $name], $this->formatLongitude($lon));
        }

        return [
            'target_date_utc' => $utc->toDateString(),
            'julian_day' => round($jd, 6),
            'transit_planets' => $formattedTransits,
            'active_transits' => $transitAspects,
        ];
    }

    public function toJulianDay(CarbonImmutable $utc): float
    {
        $y = (int) $utc->year;
        $m = (int) $utc->month;
        $dayFraction = $utc->day + ($utc->hour + $utc->minute / 60.0 + $utc->second / 3600.0) / 24.0;

        if ($m <= 2) {
            $y -= 1;
            $m += 12;
        }
        $a = intdiv($y, 100);
        $b = 2 - $a + intdiv($a, 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $dayFraction + $b - 1524.5;
    }

    private function computeAllPlanetaryLongitudes(float $d): array
    {
        // Sun geocentric ecliptic longitude (Meeus Ch. 25, ~0.01° accuracy)
        $gSun = $this->normDeg(357.5291092 + 0.98560028 * $d);
        $lSun = $this->normDeg(280.46646 + 0.98564736 * $d);
        $gRad = deg2rad($gSun);
        $sunLon = $this->normDeg($lSun + 1.914602 * sin($gRad) + 0.019993 * sin(2 * $gRad));

        // Earth heliocentric coordinates (r in AU)
        $rEarth = 1.00014 - 0.01671 * cos($gRad) - 0.00014 * cos(2 * $gRad);
        $earthLonRad = deg2rad($this->normDeg($sunLon + 180.0));
        $xE = $rEarth * cos($earthLonRad);
        $yE = $rEarth * sin($earthLonRad);

        // Moon geocentric longitude (Meeus Ch. 47 simplified principal terms)
        $lMoon = $this->normDeg(218.3164477 + 13.17639648 * $d);
        $mMoon = deg2rad($this->normDeg(134.9633964 + 13.06499295 * $d));
        $dMoon = deg2rad($this->normDeg(297.8501921 + 12.19074912 * $d));
        $fMoon = deg2rad($this->normDeg(93.2720950 + 13.22935024 * $d));
        $moonLon = $this->normDeg(
            $lMoon
            + 6.289 * sin($mMoon)
            + 1.274 * sin(2 * $dMoon - $mMoon)
            + 0.658 * sin(2 * $dMoon)
            + 0.214 * sin(2 * $mMoon)
            - 0.186 * sin($gRad)
            - 0.114 * sin(2 * $fMoon)
        );

        // Mean Keplerian orbital elements at J2000.0: [a(AU), e, L0(deg), rate(deg/day), perihelion(deg)]
        $elements = [
            'Mercury' => [0.387099, 0.205635, 252.2509, 4.09233445, 77.4561],
            'Venus' => [0.723332, 0.006773, 181.9798, 1.60213034, 131.5637],
            'Mars' => [1.523679, 0.093405, 355.4330, 0.52403295, 336.0602],
            'Jupiter' => [5.202603, 0.048498, 34.3515, 0.08309121, 14.3312],
            'Saturn' => [9.554909, 0.055546, 50.0774, 0.03345965, 93.0572],
            'Uranus' => [19.218446, 0.046381, 314.0550, 0.01173129, 173.0053],
            'Neptune' => [30.110387, 0.009456, 304.3487, 0.00598103, 48.1203],
            'Pluto' => [39.482117, 0.248827, 238.9290, 0.00397557, 224.0689],
        ];

        $result = [
            'Sun' => $sunLon,
            'Moon' => $moonLon,
        ];

        foreach ($elements as $name => [$a, $e, $l0, $rate, $wBar]) {
            $L = $this->normDeg($l0 + $rate * $d);
            $M = deg2rad($this->normDeg($L - $wBar));
            // Solve Kepler's equation E - e*sin(E) = M (3 Newton iterations)
            $E = $M;
            for ($k = 0; $k < 3; $k++) {
                $E -= ($E - $e * sin($E) - $M) / (1 - $e * cos($E));
            }
            $xv = $a * (cos($E) - $e);
            $yv = $a * sqrt(1 - $e * $e) * sin($E);
            $v = atan2($yv, $xv);
            $r = sqrt($xv * $xv + $yv * $yv);
            $helioLon = $v + deg2rad($wBar);

            $xP = $r * cos($helioLon);
            $yP = $r * sin($helioLon);
            $geoLon = rad2deg(atan2($yP - $yE, $xP - $xE));
            $result[$name] = $this->normDeg($geoLon);
        }

        return $result;
    }

    private function computeAscendant(float $jd, float $lat, float $lng): float
    {
        $T = ($jd - 2451545.0) / 36525.0;
        $gmst = $this->normDeg(280.46061837 + 360.98564736629 * ($jd - 2451545.0) + 0.000387933 * $T * $T);
        $lst = deg2rad($this->normDeg($gmst + $lng));
        $eps = deg2rad(23.439291 - 0.0130042 * $T);
        $latRad = deg2rad($lat);

        $ascRad = atan2(cos($lst), -(sin($lst) * cos($eps) + tan($latRad) * sin($eps)));

        return $this->normDeg(rad2deg($ascRad));
    }

    private function computeAspectsBetween(array $setA, array $setB, bool $sameSet, ?float $maxOrbOverride = null): array
    {
        $aspectDefs = $this->knowledge->aspects();
        $found = [];
        $keysA = array_keys($setA);
        $keysB = array_keys($setB);

        foreach ($keysA as $i => $bodyA) {
            foreach ($keysB as $j => $bodyB) {
                if ($sameSet && $j <= $i) {
                    continue;
                }
                $diff = abs($setA[$bodyA] - $setB[$bodyB]);
                $sep = min($diff, 360.0 - $diff);

                foreach ($aspectDefs as $asp) {
                    $orbLimit = $maxOrbOverride !== null ? min($asp['orb'], $maxOrbOverride) : $asp['orb'];
                    $orb = abs($sep - $asp['angle']);
                    if ($orb <= $orbLimit) {
                        $found[] = [
                            'body_a' => $bodyA,
                            'body_b' => $bodyB,
                            'aspect_code' => $asp['code'],
                            'aspect_angle' => $asp['angle'],
                            'exact_separation' => round($sep, 2),
                            'orb' => round($orb, 2),
                            'nature' => $asp['nature'],
                        ];
                        break;
                    }
                }
            }
        }

        usort($found, fn ($a, $b) => $a['orb'] <=> $b['orb']);

        return $found;
    }

    private function formatLongitude(float $lon): array
    {
        $norm = $this->normDeg($lon);
        $signIndex = (int) floor($norm / 30.0) % 12;
        $degInSign = $norm - ($signIndex * 30.0);
        $wholeDeg = (int) floor($degInSign);
        $minutes = (int) floor(($degInSign - $wholeDeg) * 60);
        $signs = $this->knowledge->signs();

        return [
            'longitude' => round($norm, 4),
            'sign_index' => $signIndex,
            'sign' => $signs[$signIndex],
            'degree_in_sign' => round($degInSign, 2),
            'formatted' => sprintf("%02d°%02d' %s", $wholeDeg, $minutes, $signs[$signIndex]),
        ];
    }

    private function normDeg(float $deg): float
    {
        $res = fmod($deg, 360.0);

        return $res < 0 ? $res + 360.0 : $res;
    }
}
