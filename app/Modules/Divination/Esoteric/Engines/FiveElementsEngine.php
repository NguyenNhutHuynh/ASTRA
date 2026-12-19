<?php

namespace App\Modules\Divination\Esoteric\Engines;

use App\Modules\Divination\Shared\Services\ReadingRecorder;
use Carbon\CarbonImmutable;

/**
 * Deterministic Bát Tự (Four Pillars) & Ngũ Hành (Five Elements) Engine.
 */
class FiveElementsEngine
{
    private const STEMS = [
        ['name' => 'Giáp', 'element' => 'Mộc', 'polarity' => 'Dương'],
        ['name' => 'Ất', 'element' => 'Mộc', 'polarity' => 'Âm'],
        ['name' => 'Bính', 'element' => 'Hỏa', 'polarity' => 'Dương'],
        ['name' => 'Đinh', 'element' => 'Hỏa', 'polarity' => 'Âm'],
        ['name' => 'Mậu', 'element' => 'Thổ', 'polarity' => 'Dương'],
        ['name' => 'Kỷ', 'element' => 'Thổ', 'polarity' => 'Âm'],
        ['name' => 'Canh', 'element' => 'Kim', 'polarity' => 'Dương'],
        ['name' => 'Tân', 'element' => 'Kim', 'polarity' => 'Âm'],
        ['name' => 'Nhâm', 'element' => 'Thủy', 'polarity' => 'Dương'],
        ['name' => 'Quý', 'element' => 'Thủy', 'polarity' => 'Âm'],
    ];

    private const BRANCHES = [
        ['name' => 'Tý', 'element' => 'Thủy', 'animal' => 'Chuột'],
        ['name' => 'Sửu', 'element' => 'Thổ', 'animal' => 'Trâu'],
        ['name' => 'Dần', 'element' => 'Mộc', 'animal' => 'Hổ'],
        ['name' => 'Mão', 'element' => 'Mộc', 'animal' => 'Mèo'],
        ['name' => 'Thìn', 'element' => 'Thổ', 'animal' => 'Rồng'],
        ['name' => 'Tỵ', 'element' => 'Hỏa', 'animal' => 'Rắn'],
        ['name' => 'Ngọ', 'element' => 'Hỏa', 'animal' => 'Ngựa'],
        ['name' => 'Mùi', 'element' => 'Thổ', 'animal' => 'Dê'],
        ['name' => 'Thân', 'element' => 'Kim', 'animal' => 'Khỉ'],
        ['name' => 'Dậu', 'element' => 'Kim', 'animal' => 'Gà'],
        ['name' => 'Tuất', 'element' => 'Thổ', 'animal' => 'Chó'],
        ['name' => 'Hợi', 'element' => 'Thủy', 'animal' => 'Lợn'],
    ];

    private const NAP_AM_30 = [
        ['Hải Trung Kim', 'Kim'], ['Lư Trung Hỏa', 'Hỏa'], ['Đại Lâm Mộc', 'Mộc'], ['Lộ Bàng Thổ', 'Thổ'], ['Kiếm Phong Kim', 'Kim'],
        ['Sơn Đầu Hỏa', 'Hỏa'], ['Giản Hạ Thủy', 'Thủy'], ['Thành Đầu Thổ', 'Thổ'], ['Bạch Lạp Kim', 'Kim'], ['Dương Liễu Mộc', 'Mộc'],
        ['Tuyền Trung Thủy', 'Thủy'], ['Ốc Thượng Thổ', 'Thổ'], ['Tích Lịch Hỏa', 'Hỏa'], ['Tùng Bách Mộc', 'Mộc'], ['Trường Lưu Thủy', 'Thủy'],
        ['Sa Trung Kim', 'Kim'], ['Sơn Hạ Hỏa', 'Hỏa'], ['Bình Địa Mộc', 'Mộc'], ['Bích Thượng Thổ', 'Thổ'], ['Kim Bạch Kim', 'Kim'],
        ['Phú Đăng Hỏa', 'Hỏa'], ['Thiên Hà Thủy', 'Thủy'], ['Đại Trạch Thổ', 'Thổ'], ['Thoa Xuyến Kim', 'Kim'], ['Tang Đố Mộc', 'Mộc'],
        ['Đại Khê Thủy', 'Thủy'], ['Sa Trung Thổ', 'Thổ'], ['Thiên Thượng Hỏa', 'Hỏa'], ['Thạch Lựu Mộc', 'Mộc'], ['Đại Hải Thủy', 'Thủy'],
    ];

    private const ELEMENT_GUIDE = [
        'Kim' => [
            'colors' => 'Trắng, Bạc, Xám ghi, Vàng ánh kim',
            'directions' => 'Tây, Tây Bắc',
            'traits' => 'Quyết đoán, sắc bén, nguyên tắc, trọng chữ tín và có tư duy tổ chức tốt.',
            'careers' => 'Tài chính, ngân hàng, cơ khí, kỹ thuật chính xác, luật pháp, quản trị chất lượng',
            'generated_by' => 'Thổ',
            'generates' => 'Thủy',
        ],
        'Mộc' => [
            'colors' => 'Xanh lá cây, Xanh ngọc lục bảo',
            'directions' => 'Đông, Đông Nam',
            'traits' => 'Nhân ái, sáng tạo, giàu sức sống, ham học hỏi và có khả năng vươn lên bền bỉ.',
            'careers' => 'Giáo dục, xuất bản, thiết kế, y dược thảo mộc, nông nghiệp xanh, phát triển con người',
            'generated_by' => 'Thủy',
            'generates' => 'Hỏa',
        ],
        'Thủy' => [
            'colors' => 'Xanh dương, Xanh navy, Đen huyền',
            'directions' => 'Bắc',
            'traits' => 'Linh hoạt, thông tuệ, giao tiếp khéo léo, giàu trực giác và dễ thích nghi.',
            'careers' => 'Logistics, thương mại, truyền thông, du lịch, phân tích dữ liệu, tư vấn chiến lược',
            'generated_by' => 'Kim',
            'generates' => 'Mộc',
        ],
        'Hỏa' => [
            'colors' => 'Đỏ đô, Cam ấm, Hồng, Tím',
            'directions' => 'Nam',
            'traits' => 'Nhiệt huyết, cởi mở, truyền cảm hứng, sáng tạo mạnh mẽ và dám tiên phong.',
            'careers' => 'Công nghệ, năng lượng, nghệ thuật, marketing, ẩm thực, sự kiện, lãnh đạo đổi mới',
            'generated_by' => 'Mộc',
            'generates' => 'Thổ',
        ],
        'Thổ' => [
            'colors' => 'Vàng đất, Nâu trầm, Be ấm',
            'directions' => 'Trung tâm, Đông Bắc, Tây Nam',
            'traits' => 'Điềm tĩnh, trung hậu, đáng tin cậy, bền bỉ và là chỗ dựa vững chắc cho tập thể.',
            'careers' => 'Bất động sản, xây dựng, kiến trúc, quản trị tài sản, hành chính, nông nghiệp',
            'generated_by' => 'Hỏa',
            'generates' => 'Kim',
        ],
    ];

    private const DAY_MASTER_IMAGERY_VI = [
        'Giáp' => 'Giáp Mộc (Cây Cổ Thụ — Dương Mộc): Hình tượng cây đại thụ vươn thẳng lên trời. Bạn chính trực, giàu lòng nhân ái, có tinh thần bảo bọc, lập trường vững và khát vọng vươn cao bền bỉ; cần tránh sự cứng nhắc quá mức khi gặp gió lớn.',
        'Ất' => 'Ất Mộc (Hoa Thảo & Dây Leo — Âm Mộc): Hình tượng cây cỏ mềm mại mà sức sống mãnh liệt. Bạn tinh tế, khéo léo trong giao tiếp, thích nghi cực nhanh và có tài ngoại giao; sức mạnh của bạn nằm ở sự uyển chuyển bền bỉ.',
        'Bính' => 'Bính Hỏa (Mặt Trời Rực Rỡ — Dương Hỏa): Hình tượng vầng thái dương chiếu sáng muôn nơi. Bạn ấm áp, hào phóng, lạc quan, sống hết mình và lan tỏa năng lượng tích cực; cần giữ sự điều độ để không đốt cháy năng lượng quá nhanh.',
        'Đinh' => 'Đinh Hỏa (Ánh Nến & Lửa Lò — Âm Hỏa): Hình tượng ngọn đèn ấm áp trong đêm tối. Bạn sâu sắc, tinh tế, giàu trí tuệ nội tâm, biết truyền cảm hứng thầm lặng và có khả năng tập trung chuyên sâu rất cao.',
        'Mậu' => 'Mậu Thổ (Núi Cao Thành Quách — Dương Thổ): Hình tượng ngọn núi vững chãi giữa đất trời. Bạn trầm ổn, trọng chữ tín, đáng tin cậy và là điểm tựa kiên cố cho gia đình – tập thể; nên giữ sự cởi mở đón nhận đổi mới.',
        'Kỷ' => 'Kỷ Thổ (Đất Ruộng Màu Mỡ — Âm Thổ): Hình tượng mảnh đất phì nhiêu nuôi dưỡng vạn vật. Bạn chu đáo, thực tế, giàu sức sáng tạo thầm lặng, giỏi chăm sóc và kết nối nguồn lực để tạo ra thành quả bền lâu.',
        'Canh' => 'Canh Kim (Gươm Báu & Kim Loại Rèn — Dương Kim): Hình tượng thanh bảo kiếm tôi luyện qua lửa. Bạn quyết đoán, thẳng thắn, trọng nghĩa khí, bản lĩnh trước áp lực và thích giải quyết vấn đề dứt điểm.',
        'Tân' => 'Tân Kim (Châu Ngọc & Trang Sức — Âm Kim): Hình tượng viên ngọc quý sáng trong. Bạn có gu thẩm mỹ tinh tế, trọng danh dự, nhạy cảm với cái đẹp và sở hữu tư duy sắc bén, chỉn chu đến từng chi tiết.',
        'Nhâm' => 'Nhâm Thủy (Sông Lớn & Đại Dương — Dương Thủy): Hình tượng dòng sông lớn cuồn cuộn ra biển. Bạn phóng khoáng, thông minh, tư duy chiến lược rộng mở, thích tự do khám phá và dễ thích ứng với biến động lớn.',
        'Quý' => 'Quý Thủy (Mưa Xuân & Sương Sớm — Âm Thủy): Hình tượng làn mưa dịu mát thấm sâu vào đất. Bạn giàu trực giác, tinh tế, thấu cảm sâu sắc, khéo léo mềm mại và có khả năng ảnh hưởng người khác một cách nhẹ nhàng mà sâu bền.',
    ];

    public function analyze(string $birthDate, ?int $birthHour = null, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $dt = CarbonImmutable::parse($birthDate);
        $y = $dt->year;
        $m = $dt->month;
        $d = $dt->day;

        // 1. Year Pillar (adjust roughly before Lập Xuân Feb 4)
        $solarYear = ($m < 2 || ($m === 2 && $d < 4)) ? $y - 1 : $y;
        $yStemIdx = ($solarYear - 4) % 10;
        if ($yStemIdx < 0) $yStemIdx += 10;
        $yBranchIdx = ($solarYear - 4) % 12;
        if ($yBranchIdx < 0) $yBranchIdx += 12;

        // 2. Month Pillar (Ngũ Hổ Độn based on Solar Month, Dần=2 starts ~Feb 4)
        $solarMonthNum = match (true) {
            ($m === 2 && $d >= 4) || ($m === 3 && $d < 6) => 1,
            ($m === 3 && $d >= 6) || ($m === 4 && $d < 5) => 2,
            ($m === 4 && $d >= 5) || ($m === 5 && $d < 6) => 3,
            ($m === 5 && $d >= 6) || ($m === 6 && $d < 6) => 4,
            ($m === 6 && $d >= 6) || ($m === 7 && $d < 7) => 5,
            ($m === 7 && $d >= 7) || ($m === 8 && $d < 8) => 6,
            ($m === 8 && $d >= 8) || ($m === 9 && $d < 8) => 7,
            ($m === 9 && $d >= 8) || ($m === 10 && $d < 8) => 8,
            ($m === 10 && $d >= 8) || ($m === 11 && $d < 7) => 9,
            ($m === 11 && $d >= 7) || ($m === 12 && $d < 7) => 10,
            ($m === 12 && $d >= 7) || ($m === 1 && $d < 6) => 11,
            default => 12,
        };
        $mBranchIdx = ($solarMonthNum + 1) % 12; // Month 1 -> Dần (2)
        $mStemIdx = (($yStemIdx % 5) * 2 + 2 + ($solarMonthNum - 1)) % 10;

        // 3. Day Pillar (Exact Julian Day Number offset: JDN 2451545 = 2000-01-01 = Mậu Ngọ [4, 6])
        $jdn = gregoriantojd($m, $d, $y);
        $dayCycle = ($jdn + 49) % 60;
        if ($dayCycle < 0) $dayCycle += 60;
        $dStemIdx = $dayCycle % 10;
        $dBranchIdx = $dayCycle % 12;

        // 4. Hour Pillar (Ngũ Thử Độn)
        $hourPillar = null;
        if ($birthHour !== null) {
            $hBranchIdx = (int) floor((($birthHour + 1) % 24) / 2);
            $hStemIdx = (($dStemIdx % 5) * 2 + $hBranchIdx) % 10;
            $hourPillar = $this->makePillar('Trụ Giờ', $hStemIdx, $hBranchIdx);
        }

        $pillars = [
            'year' => $this->makePillar('Trụ Năm', $yStemIdx, $yBranchIdx),
            'month' => $this->makePillar('Trụ Tháng', $mStemIdx, $mBranchIdx),
            'day' => $this->makePillar('Trụ Ngày (Nhật Chủ)', $dStemIdx, $dBranchIdx),
            'hour' => $hourPillar,
        ];

        // Nạp Âm 60 Hoa Giáp of Year Pillar
        $sexagenaryIdx = 0;
        for ($i = 0; $i < 60; $i++) {
            if ($i % 10 === $yStemIdx && $i % 12 === $yBranchIdx) {
                $sexagenaryIdx = $i;
                break;
            }
        }
        $napAm = self::NAP_AM_30[intdiv($sexagenaryIdx, 2)];

        // Count Five Elements across available pillars
        $counts = ['Kim' => 0, 'Mộc' => 0, 'Thủy' => 0, 'Hỏa' => 0, 'Thổ' => 0];
        $totalChars = 0;
        foreach ($pillars as $p) {
            if (! $p) continue;
            $counts[$p['stem_element']]++;
            $counts[$p['branch_element']]++;
            $totalChars += 2;
        }

        $sortedDesc = $counts;
        arsort($sortedDesc);
        $dominant = array_key_first($sortedDesc);

        $sortedAsc = $counts;
        asort($sortedAsc);
        $deficient = array_key_first($sortedAsc);

        $dayMasterEl = $pillars['day']['stem_element'];
        $dayMasterGuide = self::ELEMENT_GUIDE[$dayMasterEl];
        $balanceGuide = self::ELEMENT_GUIDE[$deficient];

        $dayMasterStem = $pillars['day']['stem'];
        $dayMasterImagery = self::DAY_MASTER_IMAGERY_VI[$dayMasterStem] ?? $dayMasterGuide['traits'];
        $pillarStages = [
            "• Trụ Năm ({$pillars['year']['can_chi']} — Tiền vận 0–20 tuổi): Phản ánh gốc rễ gia đình, môi trường trưởng thành và nền tảng phúc đức ban đầu (Nạp Âm {$napAm[0]}).",
            "• Trụ Tháng ({$pillars['month']['can_chi']} — Thanh niên 21–40 tuổi): Đại diện cho sự nghiệp, môi trường làm việc, khả năng phát triển chuyên môn và mối quan hệ cha mẹ/đồng nghiệp.",
            "• Trụ Ngày ({$pillars['day']['can_chi']} — Trung vận 41–60 tuổi): Chính là bản thân bạn (Nhật Chủ {$dayMasterStem} {$dayMasterEl}) và cung phối ngẫu, cho thấy khí chất cốt lõi và đời sống hôn nhân.",
            $hourPillar
                ? "• Trụ Giờ ({$hourPillar['can_chi']} — Hậu vận sau 60 tuổi): Phản ánh hoài bão sâu kín, con cái, thế hệ kế cận và thành quả tích lũy về hậu vận."
                : '• Trụ Giờ (Chưa nhập giờ sinh): Bổ sung giờ sinh (0–23h) để hoàn thiện đủ 8 chữ Bát Tự và luận hậu vận chính xác hơn.',
        ];

        return [
            'computed' => [
                'school' => 'Bát Tự Tứ Trụ & Ngũ Hành Nạp Âm',
                'data_version' => '1.0.0',
                'birth_date' => $dt->format('Y-m-d'),
                'birth_hour' => $birthHour,
                'nap_am' => $napAm[0],
                'nap_am_element' => $napAm[1],
                'day_master' => "{$pillars['day']['stem']} ({$dayMasterEl})",
                'pillars' => $pillars,
                'elements_count' => $counts,
                'elements_percent' => array_map(fn ($c) => (int) round(($c / max(1, $totalChars)) * 100), $counts),
                'dominant_element' => $dominant,
                'deficient_element' => $deficient,
            ],
            'interpretation' => [
                'overview' => "Bản mệnh Nạp Âm {$napAm[0]} (hành {$napAm[1]}), Nhật Chủ là {$pillars['day']['stem']} {$dayMasterEl} ({$pillars['day']['polarity']}). Trong Bát Tự, hành {$dominant} đang vượng nhất ({$counts[$dominant]}/{$totalChars}), trong khi hành {$deficient} ít nhất ({$counts[$deficient]}/{$totalChars}).",
                'day_master_imagery' => $dayMasterImagery,
                'day_master_traits' => $dayMasterGuide['traits'],
                'pillar_stages' => $pillarStages,
                'balance_advice' => "Để cân bằng Ngũ Hành theo nguyên lý Tử Bình, bạn có thể bổ sung năng lượng hành {$deficient} (Dụng thần cân bằng tham khảo): ưu tiên màu sắc {$balanceGuide['colors']}, phương hướng {$balanceGuide['directions']}, hoặc rèn luyện phẩm chất đặc trưng của hành {$deficient}.",
                'guide' => [
                    'colors' => $balanceGuide['colors'],
                    'directions' => $balanceGuide['directions'],
                    'careers' => $dayMasterGuide['careers'],
                    'support_element' => $dayMasterGuide['generated_by'],
                    'expression_element' => $dayMasterGuide['generates'],
                ],
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => [[
                'system_type' => 'ESOTERIC_BAT_TU',
                'canonical_code' => 'BATTU_'.strtoupper($napAm[1]),
                'source_reference' => 'Bát Tự Tứ Trụ & 60 Hoa Giáp Nạp Âm chuẩn hóa ASTRA v1.0.0',
                'data_version' => '1.0.0',
            ]],
        ];
    }

    private function makePillar(string $label, int $stemIdx, int $branchIdx): array
    {
        $stem = self::STEMS[$stemIdx];
        $branch = self::BRANCHES[$branchIdx];

        return [
            'label' => $label,
            'can_chi' => "{$stem['name']} {$branch['name']}",
            'stem' => $stem['name'],
            'stem_element' => $stem['element'],
            'polarity' => $stem['polarity'],
            'branch' => $branch['name'],
            'branch_element' => $branch['element'],
            'animal' => $branch['animal'],
        ];
    }
}
