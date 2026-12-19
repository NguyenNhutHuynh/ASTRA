<?php

namespace App\Modules\Divination\TuVi\Engines;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Pure deterministic Eastern Tử Vi (Nam Phái, Vietnam UTC+7) Calculation Engine.
 * Computes Lunar Date, Can Chi, Bản Mệnh Nạp Âm, Ngũ Hành Cục, 12 Palaces,
 * 14 Main Stars, Core Auxiliary Stars, Tứ Hóa, Đại Hạn, Tiểu Hạn & Lưu Niên.
 */
class TuViCalculationEngine
{
    private const CAN = ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'];

    private const CHI = ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'];

    private const CUC_NAMES = [
        2 => 'Thủy Nhị Cục',
        3 => 'Mộc Tam Cục',
        4 => 'Kim Tứ Cục',
        5 => 'Thổ Ngũ Cục',
        6 => 'Hỏa Lục Cục',
    ];

    private const NAP_AM_ELEMENTS = [
        0 => 'Kim', 1 => 'Thủy', 2 => 'Hỏa', 3 => 'Thổ', 4 => 'Mộc',
    ];

    private ?array $kb = null;

    public function computeChart(
        string $birthDate,
        ?string $birthTime,
        bool $birthTimeUnknown,
        string $gender = 'female',
        ?int $targetYear = null,
    ): array {
        $kb = $this->kb();
        $solar = CarbonImmutable::parse($birthDate);
        $lunar = VietnameseLunarCalendar::solarToLunar($solar->day, $solar->month, $solar->year);
        $targetYear = $targetYear ?? (int) CarbonImmutable::now('Asia/Ho_Chi_Minh')->year;

        $yearStem = ($lunar['year'] + 6) % 10;
        $yearBranch = ($lunar['year'] + 8) % 12;
        $yearCanChi = self::CAN[$yearStem].' '.self::CHI[$yearBranch];
        $banMenhElement = $this->computeElementFromCanChi($yearStem, $yearBranch);
        $isYangYear = ($yearStem % 2) === 0;
        $isMale = strtolower($gender) === 'male';
        $amDuong = ($isYangYear ? 'Dương' : 'Âm').' '.($isMale ? 'Nam' : 'Nữ');

        // BR-03: If birth time is unknown, do NOT fabricate 12-Palace chart
        if ($birthTimeUnknown || ! $birthTime) {
            return [
                'school' => $kb['school'],
                'data_version' => $kb['version'],
                'birth_time_unknown' => true,
                'solar_date' => $solar->format('Y-m-d'),
                'lunar_date' => $lunar,
                'year_can_chi' => $yearCanChi,
                'am_duong' => $amDuong,
                'ban_menh_element' => $banMenhElement,
                'cuc' => null,
                'palaces' => [],
                'dai_han' => [],
                'tieu_han' => null,
                'luu_nien' => null,
            ];
        }

        // Convert 24h time to Địa Chi hour index (0=Tý [23:00-00:59], 1=Sửu [01:00-02:59], ...)
        $hour = (int) substr($birthTime, 0, 2);
        $hourBranch = intdiv(($hour + 1) % 24, 2);
        $hourCanChi = self::CHI[$hourBranch];

        // 1. An Cung Mệnh & Cung Thân (khởi Dần = index 2)
        $menhBranch = (2 + ($lunar['month'] - 1) - $hourBranch + 24) % 12;
        $thanBranch = (2 + ($lunar['month'] - 1) + $hourBranch) % 12;

        // 2. Ngũ Hổ Độn -> Can cung Dần -> Can cung Mệnh -> Ngũ Hành Cục
        $danStem = (($yearStem % 5) * 2 + 2) % 10;
        $menhStem = ($danStem + (($menhBranch - 2 + 12) % 12)) % 10;
        $cucElement = $this->computeElementFromCanChi($menhStem, $menhBranch);
        $cucNumber = match ($cucElement) {
            'Thủy' => 2,
            'Mộc' => 3,
            'Kim' => 4,
            'Thổ' => 5,
            default => 6,
        };

        // 3. Khởi 12 Cung chức năng (thuận chiều từ Mệnh -> Phụ Mẫu -> Phúc Đức ...)
        $palaceDefs = $kb['palaces'];
        $palacesByBranch = [];
        for ($i = 0; $i < 12; $i++) {
            $branch = ($menhBranch + $i) % 12;
            $palacesByBranch[$branch] = [
                'branch_index' => $branch,
                'branch_name' => self::CHI[$branch],
                'palace_code' => $palaceDefs[$i]['code'],
                'palace_name' => $palaceDefs[$i]['name_i18n']['vi'],
                'is_than' => $branch === $thanBranch,
                'main_stars' => [],
                'aux_stars' => [],
                'tu_hoa' => [],
                'dai_han_range' => null,
            ];
        }

        // 4. An 14 Chính Tinh (Chuẩn Nam Phái)
        $tuViBranch = $this->computeTuViBranch($lunar['day'], $cucNumber);
        $thienPhuBranch = (4 - $tuViBranch + 12) % 12; // Đối xứng qua trục Dần(2) - Thân(8)

        $tuViRing = [
            'Tử Vi' => 0,
            'Thiên Cơ' => -1,
            'Thái Dương' => -3,
            'Vũ Khúc' => -4,
            'Thiên Đồng' => -5,
            'Liêm Trinh' => -8,
        ];
        foreach ($tuViRing as $star => $offset) {
            $b = ($tuViBranch + $offset + 24) % 12;
            $palacesByBranch[$b]['main_stars'][] = $star;
        }

        $thienPhuRing = [
            'Thiên Phủ' => 0,
            'Thái Âm' => 1,
            'Tham Lang' => 2,
            'Cự Môn' => 3,
            'Thiên Tướng' => 4,
            'Thiên Lương' => 5,
            'Thất Sát' => 6,
            'Phá Quân' => 10,
        ];
        foreach ($thienPhuRing as $star => $offset) {
            $b = ($thienPhuBranch + $offset) % 12;
            $palacesByBranch[$b]['main_stars'][] = $star;
        }

        // 5. An Phụ Tinh cốt lõi (Tả Phù, Hữu Bật, Văn Xương, Văn Khúc, Lộc Tồn, Thiên Mã)
        $taPhu = (4 + $lunar['month'] - 1) % 12; // Thìn(4) thuận tháng
        $huuBat = (10 - ($lunar['month'] - 1) + 24) % 12; // Tuất(10) nghịch tháng
        $vanXuong = (10 - $hourBranch + 24) % 12; // Tuất(10) nghịch giờ
        $vanKhuc = (4 + $hourBranch) % 12; // Thìn(4) thuận giờ
        $locTonMap = [2, 3, 5, 6, 5, 6, 8, 9, 11, 0]; // Giáp->Dần .. Quý->Tý
        $thienMaMap = [2, 11, 8, 5]; // Thân-Tý-Thìn(0)->Dần(2), Tỵ-Dậu-Sửu(1)->Hợi(11), Dần-Ngọ-Tuất(2)->Thân(8), Hợi-Mão-Mùi(3)->Tỵ(5)

        $palacesByBranch[$taPhu]['aux_stars'][] = 'Tả Phù';
        $palacesByBranch[$huuBat]['aux_stars'][] = 'Hữu Bật';
        $palacesByBranch[$vanXuong]['aux_stars'][] = 'Văn Xương';
        $palacesByBranch[$vanKhuc]['aux_stars'][] = 'Văn Khúc';
        $palacesByBranch[$locTonMap[$yearStem]]['aux_stars'][] = 'Lộc Tồn';
        $palacesByBranch[$thienMaMap[$yearBranch % 4]]['aux_stars'][] = 'Thiên Mã';

        // 6. An Tứ Hóa theo Thiên Can năm sinh
        $tuHoaStars = $kb['tu_hoa_by_stem'][(string) $yearStem];
        $tuHoaNames = ['Hóa Lộc', 'Hóa Quyền', 'Hóa Khoa', 'Hóa Kỵ'];
        foreach ($tuHoaStars as $idx => $starName) {
            foreach ($palacesByBranch as $b => $palace) {
                if (in_array($starName, $palace['main_stars'], true) || in_array($starName, $palace['aux_stars'], true)) {
                    $palacesByBranch[$b]['tu_hoa'][] = "{$tuHoaNames[$idx]} ({$starName})";
                    break;
                }
            }
        }

        // 7. Đại Hạn 10 năm (Thuận cho Dương Nam / Âm Nữ; Nghịch cho Âm Nam / Dương Nữ)
        $isClockwise = ($isYangYear && $isMale) || (! $isYangYear && ! $isMale);
        $age = max(1, $targetYear - $lunar['year'] + 1); // Tuổi mụ
        $daiHanList = [];
        $currentDaiHan = null;

        for ($step = 0; $step < 12; $step++) {
            $b = $isClockwise ? ($menhBranch + $step) % 12 : ($menhBranch - $step + 24) % 12;
            $fromAge = $cucNumber + ($step * 10);
            $toAge = $fromAge + 9;
            $palacesByBranch[$b]['dai_han_range'] = "{$fromAge}-{$toAge}";

            $entry = [
                'from_age' => $fromAge,
                'to_age' => $toAge,
                'branch_name' => self::CHI[$b],
                'palace_code' => $palacesByBranch[$b]['palace_code'],
                'palace_name' => $palacesByBranch[$b]['palace_name'],
                'main_stars' => $palacesByBranch[$b]['main_stars'],
            ];
            $daiHanList[] = $entry;
            if ($age >= $fromAge && $age <= $toAge) {
                $currentDaiHan = $entry;
            }
        }

        // 8. Tiểu Hạn & Lưu Niên cho targetYear
        $tieuHanStartMap = [10, 7, 4, 1]; // Thân-Tý-Thìn(0)->Tuất(10), Tỵ-Dậu-Sửu(1)->Mùi(7), Dần-Ngọ-Tuất(2)->Thìn(4), Hợi-Mão-Mùi(3)->Sửu(1)
        $tieuHanStart = $tieuHanStartMap[$yearBranch % 4];
        $targetBranch = ($targetYear + 8) % 12;
        $targetCanChi = self::CAN[($targetYear + 6) % 10].' '.self::CHI[$targetBranch];
        $yearDelta = ($targetBranch - $yearBranch + 12) % 12;
        $tieuHanBranch = $isMale ? ($tieuHanStart + $yearDelta) % 12 : ($tieuHanStart - $yearDelta + 24) % 12;

        ksort($palacesByBranch);

        return [
            'school' => $kb['school'],
            'data_version' => $kb['version'],
            'birth_time_unknown' => false,
            'solar_date' => $solar->format('Y-m-d'),
            'birth_time' => $birthTime,
            'hour_branch' => $hourCanChi,
            'lunar_date' => $lunar,
            'year_can_chi' => $yearCanChi,
            'am_duong' => $amDuong,
            'ban_menh_element' => $banMenhElement,
            'cuc' => [
                'number' => $cucNumber,
                'name' => self::CUC_NAMES[$cucNumber],
            ],
            'menh_branch' => self::CHI[$menhBranch],
            'than_branch' => self::CHI[$thanBranch],
            'palaces' => array_values($palacesByBranch),
            'dai_han' => [
                'direction' => $isClockwise ? 'CLOCKWISE' : 'COUNTER_CLOCKWISE',
                'current_age_lunar' => $age,
                'current' => $currentDaiHan,
                'all' => $daiHanList,
            ],
            'tieu_han' => [
                'target_year' => $targetYear,
                'target_can_chi' => $targetCanChi,
                'branch_name' => self::CHI[$tieuHanBranch],
                'palace_code' => $palacesByBranch[$tieuHanBranch]['palace_code'],
                'palace_name' => $palacesByBranch[$tieuHanBranch]['palace_name'],
                'main_stars' => $palacesByBranch[$tieuHanBranch]['main_stars'],
            ],
            'luu_nien' => [
                'target_year' => $targetYear,
                'target_can_chi' => $targetCanChi,
                'branch_name' => self::CHI[$targetBranch],
                'palace_code' => $palacesByBranch[$targetBranch]['palace_code'],
                'palace_name' => $palacesByBranch[$targetBranch]['palace_name'],
                'main_stars' => $palacesByBranch[$targetBranch]['main_stars'],
            ],
        ];
    }

    /**
     * Standard Nam Phái Tử Vi placement from Lunar Day (1..30) and Cục (2..6).
     */
    public function computeTuViBranch(int $lunarDay, int $cucNumber): int
    {
        $remainder = $lunarDay % $cucNumber;
        if ($remainder === 0) {
            $q = intdiv($lunarDay, $cucNumber);

            return (2 + $q - 1) % 12; // Khởi Dần(2)
        }

        $add = $cucNumber - $remainder;
        $q = intdiv($lunarDay + $add, $cucNumber);
        $base = (2 + $q - 1) % 12;

        // Cộng số lẻ -> nghịch lùi; Cộng số chẵn -> thuận tiến
        return ($add % 2 === 1)
            ? ($base - $add + 24) % 12
            : ($base + $add) % 12;
    }

    private function computeElementFromCanChi(int $stem, int $branch): string
    {
        $canVal = intdiv($stem, 2) + 1; // Giáp/Ất=1, Bính/Đinh=2, Mậu/Kỷ=3, Canh/Tân=4, Nhâm/Quý=5
        $chiVal = match ($branch) {
            0, 1, 6, 7 => 0,   // Tý, Sửu, Ngọ, Mùi = 0
            2, 3, 8, 9 => 1,   // Dần, Mão, Thân, Dậu = 1
            default => 2,      // Thìn, Tỵ, Tuất, Hợi = 2
        };

        $sum = ($canVal + $chiVal - 1) % 5;

        return self::NAP_AM_ELEMENTS[$sum];
    }

    public function kb(): array
    {
        if ($this->kb !== null) {
            return $this->kb;
        }
        $path = database_path('data/divination/tuvi_namphai_v1.json');
        if (! is_file($path)) {
            throw new RuntimeException("Tử Vi Knowledge Base file not found: {$path}");
        }
        $this->kb = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $this->kb;
    }
}
