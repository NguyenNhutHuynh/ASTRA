<?php

namespace App\Modules\Divination\Astrology\Engines;

use App\Modules\Divination\Astrology\Knowledge\AstrologyKnowledgeRepository;
use App\Modules\Divination\Shared\Services\ReadingRecorder;

class AstrologyInterpretationEngine
{
    private const SIGN_META = [
        'Aries' => ['vi' => 'Bạch Dương', 'symbol' => '♈', 'element' => 'Fire', 'modality' => 'Cardinal', 'tone' => 'chủ động, tiên phong và giàu năng lượng hành động'],
        'Taurus' => ['vi' => 'Kim Ngưu', 'symbol' => '♉', 'element' => 'Earth', 'modality' => 'Fixed', 'tone' => 'bền bỉ, thực tế và trân trọng giá trị ổn định'],
        'Gemini' => ['vi' => 'Song Tử', 'symbol' => '♊', 'element' => 'Air', 'modality' => 'Mutable', 'tone' => 'linh hoạt, tò mò trí tuệ và giao tiếp đa chiều'],
        'Cancer' => ['vi' => 'Cự Giải', 'symbol' => '♋', 'element' => 'Water', 'modality' => 'Cardinal', 'tone' => 'sâu sắc về cảm xúc, trực giác nhạy và giàu lòng che chở'],
        'Leo' => ['vi' => 'Sư Tử', 'symbol' => '♌', 'element' => 'Fire', 'modality' => 'Fixed', 'tone' => 'ấm áp, sáng tạo, tự tin và có khí chất dẫn dắt'],
        'Virgo' => ['vi' => 'Xử Nữ', 'symbol' => '♍', 'element' => 'Earth', 'modality' => 'Mutable', 'tone' => 'tỉ mỉ, phân tích sắc bén và hướng tới sự hoàn thiện'],
        'Libra' => ['vi' => 'Thiên Bình', 'symbol' => '♎', 'element' => 'Air', 'modality' => 'Cardinal', 'tone' => 'cân bằng, tinh tế trong thẩm mỹ và giỏi đối thoại'],
        'Scorpio' => ['vi' => 'Bọ Cạp', 'symbol' => '♏', 'element' => 'Water', 'modality' => 'Fixed', 'tone' => 'sâu thẳm, bản lĩnh, quan sát tinh tường và chuyển hóa mạnh'],
        'Sagittarius' => ['vi' => 'Nhân Mã', 'symbol' => '♐', 'element' => 'Fire', 'modality' => 'Mutable', 'tone' => 'phóng khoáng, ham học hỏi và hướng tới tầm nhìn rộng mở'],
        'Capricorn' => ['vi' => 'Ma Kết', 'symbol' => '♑', 'element' => 'Earth', 'modality' => 'Cardinal', 'tone' => 'kỷ luật, chiến lược và kiên trì xây dựng thành tựu bền vững'],
        'Aquarius' => ['vi' => 'Bảo Bình', 'symbol' => '♒', 'element' => 'Air', 'modality' => 'Fixed', 'tone' => 'độc lập, tư duy hệ thống, sáng tạo và khác biệt'],
        'Pisces' => ['vi' => 'Song Ngư', 'symbol' => '♓', 'element' => 'Water', 'modality' => 'Mutable', 'tone' => 'nhạy cảm, giàu trí tưởng tượng, bao dung và trực giác cao'],
    ];

    private const ASPECT_META = [
        'CONJUNCTION' => ['vi' => 'Trùng tụ (0°)', 'tone' => 'fusion', 'desc_vi' => 'Hai năng lượng hòa quyện thành một điểm nhấn rất mạnh, khuếch đại chủ đề chung của cả hai hành tinh.'],
        'SEXTILE' => ['vi' => 'Lục hợp (60°)', 'tone' => 'harmonic', 'desc_vi' => 'Góc chiếu hỗ trợ tích cực, mang lại cơ hội thuận lợi nếu bạn chủ động kích hoạt bằng hành động cụ thể.'],
        'SQUARE' => ['vi' => 'Vuông góc (90°)', 'tone' => 'dynamic', 'desc_vi' => 'Góc căng thẳng tạo động lực bứt phá; đòi hỏi sự cân bằng giữa hai nhu cầu khác nhau để trưởng thành vượt bậc.'],
        'TRINE' => ['vi' => 'Tam hợp (120°)', 'tone' => 'harmonic', 'desc_vi' => 'Dòng chảy hài hòa tự nhiên, thể hiện tài năng bẩm sinh và sự thuận lợi ít gặp lực cản.'],
        'OPPOSITION' => ['vi' => 'Đối xung (180°)', 'tone' => 'dynamic', 'desc_vi' => 'Góc kéo căng hai cực đối lập, thường phản chiếu qua các mối quan hệ để bạn học cách dung hòa cả hai phía.'],
    ];

    private const PLANET_ROLE_VI = [
        'Sun' => 'Mặt Trời đại diện cho ý thức, cái tôi cốt lõi, mục tiêu sống và cách bạn tỏa sáng.',
        'Moon' => 'Mặt Trăng phản ánh thế giới cảm xúc, bản năng phòng vệ, nhu cầu an toàn và ký ức sâu kín.',
        'Mercury' => 'Sao Thủy chủ quản tư duy logic, cách tiếp thu thông tin, ngôn ngữ giao tiếp và ra quyết định.',
        'Venus' => 'Sao Kim thể hiện cách bạn yêu thương, gu thẩm mỹ, giá trị tài chính cá nhân và sức hút tự nhiên.',
        'Mars' => 'Sao Hỏa là nguồn năng lượng hành động, lòng dũng cảm, cách bạn theo đuổi mục tiêu và xử lý xung đột.',
        'Jupiter' => 'Sao Mộc mở ra vùng phát triển thuận lợi, niềm tin, triết lý sống và cơ hội mở rộng tầm nhìn.',
        'Saturn' => 'Sao Thổ là người thầy nghiêm khắc chỉ ra bài học kỷ luật, trách nhiệm và nơi bạn gặt hái thành tựu bền vững nhất sau tuổi 29–30.',
        'Uranus' => 'Sao Thiên Vương khơi gợi tính độc lập, tư duy đột phá và khát vọng đổi mới khác biệt.',
        'Neptune' => 'Sao Hải Vương kết nối với trực giác, lý tưởng nghệ thuật, lòng trắc ẩn và trí tưởng tượng.',
        'Pluto' => 'Sao Diêm Vương chủ về sức mạnh nội tâm, sự chuyển hóa sâu sắc và khả năng tái sinh sau thử thách.',
    ];

    public function __construct(
        private readonly AstrologyKnowledgeRepository $knowledge,
    ) {}

    public function interpretNatalChart(array $computed, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $meta = $this->knowledge->metadata();
        $planetDefs = $this->knowledge->planets();
        $houseDefs = $this->knowledge->houses();
        $citations = [];

        $elements = ['Fire' => 0, 'Earth' => 0, 'Air' => 0, 'Water' => 0];
        $modalities = ['Cardinal' => 0, 'Fixed' => 0, 'Mutable' => 0];

        $placements = [];
        foreach ($computed['planets'] as $p) {
            $pDef = $planetDefs[$p['planet']] ?? null;
            $sMeta = self::SIGN_META[$p['sign']] ?? ['vi' => $p['sign'], 'symbol' => '', 'element' => 'Fire', 'modality' => 'Cardinal', 'tone' => ''];
            $elements[$sMeta['element']]++;
            $modalities[$sMeta['modality']]++;

            $houseText = $p['house'] ? ($houseDefs[(string) $p['house']][$lang] ?? null) : null;
            $signLabel = $lang === 'en' ? $p['sign'] : "{$sMeta['vi']} ({$p['sign']})";
            $roleNote = self::PLANET_ROLE_VI[$p['planet']] ?? '';
            $placements[] = [
                'planet' => $p['planet'],
                'label' => $pDef ? $pDef['name_i18n'][$lang] : $p['planet'],
                'sign' => $p['sign'],
                'sign_vi' => $sMeta['vi'],
                'symbol' => $sMeta['symbol'],
                'element' => $sMeta['element'],
                'position' => $p['formatted'],
                'house' => $p['house'],
                'house_label' => $houseText,
                'domain' => $pDef ? $pDef['domain_i18n'][$lang] : '',
                'summary' => $lang === 'en'
                    ? "{$p['planet']} in {$p['sign']}".($houseText ? " ({$houseText})" : '').' colors how you express '.strtolower($pDef['domain_i18n']['en'] ?? '').'.'
                    : "{$roleNote} Khi tọa tại {$signLabel}".($houseText ? " thuộc {$houseText}" : '').", năng lượng này mang sắc thái {$sMeta['tone']} — tạo nên dấu ấn riêng trong lĩnh vực ".mb_strtolower($pDef['domain_i18n']['vi'] ?? '').'.',
            ];

            $citations[] = [
                'system_type' => 'ASTROLOGY',
                'canonical_code' => 'ASTRO_'.strtoupper($p['planet']).'_'.strtoupper($p['sign']),
                'source_reference' => $meta['references'][0],
                'data_version' => $meta['version'],
            ];
        }

        $totalPlanets = max(1, count($computed['planets']));
        arsort($elements);
        $domElement = array_key_first($elements);
        $elLabels = ['Fire' => 'Lửa', 'Earth' => 'Đất', 'Air' => 'Khí', 'Water' => 'Nước'];
        $elInsights = [
            'Fire' => 'Năng lượng Lửa nổi trội: bạn giàu nhiệt huyết, chủ động khởi xướng và truyền cảm hứng mạnh mẽ.',
            'Earth' => 'Năng lượng Đất nổi trội: bạn thực tế, bền bỉ, đáng tin cậy và giỏi biến ý tưởng thành kết quả hữu hình.',
            'Air' => 'Năng lượng Khí nổi trội: bạn sắc bén về tư duy, yêu học hỏi, giao tiếp linh hoạt và nhìn vấn đề khách quan.',
            'Water' => 'Năng lượng Nước nổi trội: bạn giàu trực giác, thấu cảm sâu sắc và có đời sống nội tâm phong phú.',
        ];
        $elementBalance = [
            'counts' => $elements,
            'percentages' => array_map(fn ($c) => (int) round(($c / $totalPlanets) * 100), $elements),
            'dominant' => $domElement,
            'dominant_vi' => $elLabels[$domElement] ?? $domElement,
            'insight' => $elInsights[$domElement] ?? '',
        ];

        arsort($modalities);
        $domModality = array_key_first($modalities);
        $modLabels = ['Cardinal' => 'Thống lĩnh', 'Fixed' => 'Kiên định', 'Mutable' => 'Linh hoạt'];
        $modInsights = [
            'Cardinal' => 'Phẩm chất Thống lĩnh chiếm ưu thế: bạn giỏi mở đường, khởi động dự án và tạo bước ngoặt.',
            'Fixed' => 'Phẩm chất Kiên định chiếm ưu thế: bạn có sức bền cao, trung thành với mục tiêu và khó bị lung lay.',
            'Mutable' => 'Phẩm chất Linh hoạt chiếm ưu thế: bạn thích nghi nhanh, đa nhiệm tốt và uyển chuyển trước thay đổi.',
        ];
        $modalityBalance = [
            'counts' => $modalities,
            'percentages' => array_map(fn ($c) => (int) round(($c / $totalPlanets) * 100), $modalities),
            'dominant' => $domModality,
            'dominant_vi' => $modLabels[$domModality] ?? $domModality,
            'insight' => $modInsights[$domModality] ?? '',
        ];

        $sunMeta = self::SIGN_META[$computed['big_three']['sun']['sign']] ?? null;
        $moonMeta = self::SIGN_META[$computed['big_three']['moon']['sign']] ?? null;
        $risingMeta = ! empty($computed['big_three']['rising']) ? (self::SIGN_META[$computed['big_three']['rising']['sign']] ?? null) : null;

        $bigThreeDetails = [
            'sun' => [
                'sign_vi' => $sunMeta['vi'] ?? $computed['big_three']['sun']['sign'],
                'symbol' => $sunMeta['symbol'] ?? '☉',
                'position' => $computed['big_three']['sun']['formatted'],
                'meaning' => 'Mặt Trời đại diện cho bản sắc cốt lõi và lý tưởng sống: bạn tỏa sáng nhất khi thể hiện nét '.($sunMeta['tone'] ?? '').'.',
            ],
            'moon' => [
                'sign_vi' => $moonMeta['vi'] ?? $computed['big_three']['moon']['sign'],
                'symbol' => $moonMeta['symbol'] ?? '☽',
                'position' => $computed['big_three']['moon']['formatted'],
                'meaning' => 'Mặt Trăng phản ánh thế giới cảm xúc và nhu cầu an toàn nội tâm: bạn tìm thấy bình yên qua sự '.($moonMeta['tone'] ?? '').'.',
            ],
            'rising' => $computed['birth_time_unknown'] || ! $risingMeta
                ? [
                    'sign_vi' => 'Chưa xác định (BR-03)',
                    'symbol' => '↑',
                    'position' => 'Cần giờ sinh chính xác',
                    'meaning' => 'Nhập giờ sinh chính xác để mở khóa Cung Mọc (ấn tượng đầu tiên & cách bạn bước ra thế giới) cùng hệ thống 12 Nhà.',
                ]
                : [
                    'sign_vi' => $risingMeta['vi'],
                    'symbol' => $risingMeta['symbol'],
                    'position' => $computed['big_three']['rising']['formatted'],
                    'meaning' => 'Cung Mọc là khí chất bề ngoài và cách bạn tiếp cận cuộc sống: người khác thường ấn tượng ở bạn nét '.$risingMeta['tone'].'.',
                ],
        ];

        $aspectInterpretations = [];
        foreach (array_slice($computed['aspects'], 0, 12) as $a) {
            $aMeta = self::ASPECT_META[$a['aspect_code']] ?? ['vi' => $a['aspect_code'], 'tone' => 'neutral', 'desc_vi' => 'Góc chiếu tương tác giữa hai hành tinh.'];
            $pA = $planetDefs[$a['body_a']]['name_i18n'][$lang] ?? $a['body_a'];
            $pB = $planetDefs[$a['body_b']]['name_i18n'][$lang] ?? $a['body_b'];
            $aspectInterpretations[] = [
                'body_a' => $a['body_a'],
                'body_b' => $a['body_b'],
                'label' => "{$pA} {$aMeta['vi']} {$pB}",
                'aspect_code' => $a['aspect_code'],
                'tone' => $aMeta['tone'],
                'orb' => $a['orb'],
                'meaning' => $aMeta['desc_vi'],
            ];
        }

        $risingNote = $computed['birth_time_unknown']
            ? ($lang === 'en'
                ? 'Birth time is unknown: Ascendant (Rising) and 12 Houses are intentionally hidden to prevent inaccurate chart readings (BR-03).'
                : 'Chưa rõ giờ sinh: Cung Mọc (Ascendant) và 12 Nhà được ẩn có chủ đích để không tính sai bản đồ sao (BR-03).')
            : ($lang === 'en'
                ? "Ascendant (Rising) at {$computed['big_three']['rising']['formatted']} anchors your Whole Sign House framework."
                : "Cung Mọc (Ascendant) tại {$bigThreeDetails['rising']['sign_vi']} ({$computed['big_three']['rising']['formatted']}) là điểm khởi đầu cho hệ thống 12 Nhà Whole Sign.");

        $byPlanet = [];
        foreach ($placements as $pl) {
            $byPlanet[$pl['planet']] = $pl;
        }
        $deepChapters = [
            [
                'title' => '01 · Trục Nội Tâm & Khí Chất (Big Three: Mặt Trời · Mặt Trăng · Cung Mọc)',
                'content' => "{$bigThreeDetails['sun']['meaning']}\n\n{$bigThreeDetails['moon']['meaning']}\n\n{$bigThreeDetails['rising']['meaning']}",
            ],
            [
                'title' => '02 · Tư Duy, Giao Tiếp & Phong Cách Yêu (Sao Thủy · Sao Kim · Sao Hỏa)',
                'content' => ($byPlanet['Mercury']['summary'] ?? '')."\n\n".($byPlanet['Venus']['summary'] ?? '')."\n\n".($byPlanet['Mars']['summary'] ?? ''),
            ],
            [
                'title' => '03 · Điểm Mở Rộng May Mắn & Bài Học Trưởng Thành (Sao Mộc · Sao Thổ)',
                'content' => ($byPlanet['Jupiter']['summary'] ?? '')."\n\n".($byPlanet['Saturn']['summary'] ?? '')."\n\n• Cân bằng Nguyên tố & Phẩm chất: {$elementBalance['insight']} {$modalityBalance['insight']}",
            ],
        ];

        return [
            'interpretation' => [
                'big_three_summary' => $lang === 'en'
                    ? "Sun in {$computed['big_three']['sun']['sign']}, Moon in {$computed['big_three']['moon']['sign']}. {$risingNote}"
                    : "Mặt Trời tại {$bigThreeDetails['sun']['sign_vi']}, Mặt Trăng tại {$bigThreeDetails['moon']['sign_vi']}. {$risingNote}",
                'big_three_details' => $bigThreeDetails,
                'deep_chapters' => $deepChapters,
                'element_balance' => $elementBalance,
                'modality_balance' => $modalityBalance,
                'placements' => $placements,
                'major_aspects_count' => count($computed['aspects']),
                'top_aspects' => array_slice($computed['aspects'], 0, 5),
                'aspect_interpretations' => $aspectInterpretations,
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => $citations,
        ];
    }
}
