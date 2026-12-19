<?php

namespace App\Modules\Divination\Numerology\Engines;

use App\Modules\Divination\Numerology\Knowledge\NumerologyKnowledgeRepository;
use App\Modules\Divination\Shared\Services\ReadingRecorder;

class NumerologyInterpretationEngine
{
    private const NUMBER_DEEP_VI = [
        1 => ['careers' => 'Lãnh đạo, khởi nghiệp, quản lý sản phẩm, kiến trúc giải pháp, kinh doanh độc lập', 'advice' => 'Phát huy bản lĩnh tiên phong nhưng nhớ lắng nghe đồng đội và tránh ôm đồm một mình.'],
        2 => ['careers' => 'Tư vấn, nhân sự, ngoại giao, tâm lý, thiết kế trải nghiệm, điều phối đối tác', 'advice' => 'Tin vào trực giác tinh tế của bạn và đặt ranh giới rõ ràng để không bị quá tải cảm xúc.'],
        3 => ['careers' => 'Truyền thông, sáng tạo nội dung, nghệ thuật, giảng dạy, marketing, diễn giả', 'advice' => 'Biến nguồn cảm hứng dồi dào thành sản phẩm hoàn chỉnh bằng kỷ luật tập trung từng việc một.'],
        4 => ['careers' => 'Kỹ thuật, tài chính, kiểm toán, kiến trúc, quản trị vận hành, phân tích hệ thống', 'advice' => 'Giữ sự vững chắc vốn có nhưng cho phép mình linh hoạt đón nhận phương pháp mới hiệu quả hơn.'],
        5 => ['careers' => 'Kinh doanh mở rộng, du lịch, báo chí, công nghệ đổi mới, bán hàng, sự kiện', 'advice' => 'Tự do bền vững nhất luôn đi kèm kỷ luật tài chính và cam kết hoàn tất mục tiêu cốt lõi.'],
        6 => ['careers' => 'Giáo dục, y tế, chăm sóc sức khỏe, thiết kế nội thất, quản trị cộng đồng, tư vấn gia đình', 'advice' => 'Yêu thương người khác bắt đầu từ việc chăm sóc năng lượng của chính bạn mà không cầu toàn quá mức.'],
        7 => ['careers' => 'Nghiên cứu, khoa học dữ liệu, triết học, chiến lược, công nghệ chuyên sâu, cố vấn', 'advice' => 'Chia sẻ tri thức sâu sắc của bạn ra thế giới thay vì giữ tất cả phân tích trong im lặng.'],
        8 => ['careers' => 'Quản trị điều hành, đầu tư, tài chính, bất động sản, pháp chế, thương mại quy mô lớn', 'advice' => 'Kết hợp tư duy hiệu quả với sự nhân văn và minh bạch để tạo nên thành tựu lâu dài.'],
        9 => ['careers' => 'Hoạt động xã hội, nghệ thuật nhân văn, giáo dục, lãnh đạo cộng đồng, chữa lành', 'advice' => 'Học cách buông nhẹ quá khứ và cân bằng giữa lý tưởng cống hiến với nhu cầu thực tế.'],
        11 => ['careers' => 'Cố vấn tinh thần, sáng tạo nghệ thuật, nhà giáo truyền cảm hứng, lãnh đạo tầm nhìn', 'advice' => 'Neo giữ trực giác sắc bén của số bậc thầy 11 bằng thói quen sinh hoạt đều đặn và thực tế.'],
        22 => ['careers' => 'Kiến trúc sư hệ thống, lãnh đạo doanh nghiệp xã hội, quy hoạch chiến lược, công nghệ lõi', 'advice' => 'Chia tầm nhìn lớn của số bậc thầy 22 thành từng cột mốc nhỏ khả thi để triển khai bền bỉ.'],
        33 => ['careers' => 'Giáo dục khai phóng, trị liệu, nghệ thuật chữa lành, dẫn dắt tổ chức nhân đạo', 'advice' => 'Lan tỏa lòng trắc ẩn một cách tỉnh thức, tránh gánh thay trách nhiệm của người khác.'],
    ];

    private const STRENGTH_ARROWS_VI = [
        '1-2-3' => ['name' => 'Mũi tên Kế Hoạch (1-2-3)', 'desc' => 'Bạn có tư duy sắp xếp mạch lạc, thích lên lộ trình rõ ràng trước khi hành động.'],
        '4-5-6' => ['name' => 'Mũi tên Ý Chí (4-5-6)', 'desc' => 'Nội lực kiên cường, dám theo đuổi mục tiêu đến cùng bất chấp trở ngại.'],
        '7-8-9' => ['name' => 'Mũi tên Hoạt Động (7-8-9)', 'desc' => 'Giàu năng lượng thực thi, thích trải nghiệm thực tế và luôn hướng về phía trước.'],
        '1-4-7' => ['name' => 'Mũi tên Thực Tế (1-4-7)', 'desc' => 'Chân chạm đất, giỏi kỹ năng tay nghề, thực dụng lành mạnh và đáng tin cậy.'],
        '2-5-8' => ['name' => 'Mũi tên Cân Bằng Cảm Xúc (2-5-8)', 'desc' => 'Thấu hiểu cảm xúc sâu sắc, biết điều tiết nội tâm và tạo cảm giác bình an cho người xung quanh.'],
        '3-6-9' => ['name' => 'Mũi tên Trí Tuệ (3-6-9)', 'desc' => 'Trí nhớ tốt, tư duy phân tích nhạy bén và khả năng học hỏi vượt trội.'],
        '1-5-9' => ['name' => 'Mũi tên Quyết Tâm (1-5-9)', 'desc' => 'Bền bỉ, có lập trường vững và sẵn sàng vượt qua thử thách dài hơi.'],
        '3-5-7' => ['name' => 'Mũi tên Tâm Linh / Trải Nghiệm (3-5-7)', 'desc' => 'Trực giác mạnh, trưởng thành sâu sắc qua chiêm nghiệm và bài học thực tế.'],
    ];

    private const EMPTY_ARROWS_VI = [
        '1-2-3' => ['name' => 'Trống trục 1-2-3', 'desc' => 'Cần rèn thói quen ghi chép kế hoạch cụ thể từng bước để tránh làm việc theo cảm hứng.'],
        '4-5-6' => ['name' => 'Trống trục 4-5-6 (Dễ nản chí)', 'desc' => 'Khi kỳ vọng chưa thành, hãy chia mục tiêu thành bước nhỏ để giữ vững động lực mỗi ngày.'],
        '7-8-9' => ['name' => 'Trống trục 7-8-9 (Trì hoãn)', 'desc' => 'Dễ suy nghĩ nhiều trước khi bắt đầu; nguyên tắc 5 phút hành động ngay sẽ giúp bạn bứt phá.'],
        '1-4-7' => ['name' => 'Trống trục 1-4-7 (Thiếu trật tự)', 'desc' => 'Nên xây dựng lịch trình gọn gàng và môi trường làm việc ngăn nắp để tăng hiệu suất.'],
        '2-5-8' => ['name' => 'Trống trục 2-5-8 (Nhạy cảm)', 'desc' => 'Tâm hồn nhạy cảm, dễ bị ảnh hưởng bởi lời nhận xét; hãy nuôi dưỡng sự tự tin từ bên trong.'],
        '3-6-9' => ['name' => 'Trống trục 3-6-9 (Quên chi tiết)', 'desc' => 'Rất nên dùng công cụ ghi chú, danh sách kiểm tra và rèn luyện tập trung sâu.'],
        '1-5-9' => ['name' => 'Trống trục 1-5-9 (Do dự)', 'desc' => 'Tập thói quen chốt quyết định đúng hạn và tin vào lựa chọn của bản thân.'],
        '3-5-7' => ['name' => 'Trống trục 3-5-7 (Hoài nghi)', 'desc' => 'Bạn cần bằng chứng rõ ràng mới tin; sự tò mò khoa học là điểm mạnh nếu đi kèm lòng cởi mở.'],
    ];

    private const PERSONAL_YEAR_CYCLE_VI = [
        1 => 'Năm Cá Nhân số 1 (Khởi Đầu Chu Kỳ 9 Năm Mới): Thời điểm vàng để gieo hạt giống mới, khởi động dự án cá nhân, thay đổi định hướng và mạnh dạn bước ra khỏi lối mòn cũ.',
        2 => 'Năm Cá Nhân số 2 (Kết Nối & Kiên Nhẫn): Nhịp độ chậm lại để lắng nghe, xây dựng đối tác, nuôi dưỡng tình cảm và tinh chỉnh nền móng cho hạt giống đã gieo ở năm số 1.',
        3 => 'Năm Cá Nhân số 3 (Sáng Tạo & Lan Tỏa): Năng lượng giao tiếp, học hỏi, mở rộng mối quan hệ xã hội và biểu đạt ý tưởng thăng hoa mạnh mẽ.',
        4 => 'Năm Cá Nhân số 4 (Xây Nền & Kỷ Luật): Năm của sự thực tế, thiết lập quy trình, tích lũy tài chính, rèn sức khỏe và tạo cấu trúc bền vững cho tương lai.',
        5 => 'Năm Cá Nhân số 5 (Chuyển Động & Bứt Phá): Năm mang nhiều thay đổi bất ngờ, cơ hội di chuyển, thử nghiệm mô hình mới và giải phóng bản thân khỏi giới hạn cũ.',
        6 => 'Năm Cá Nhân số 6 (Gia Đình & Trách Nhiệm): Trọng tâm hướng về mái ấm, người thân, chất lượng cuộc sống và những cam kết sâu sắc trong tình yêu – công việc.',
        7 => 'Năm Cá Nhân số 7 (Chiêm Nghiệm & Đào Sâu): Năm rất đẹp để học tập nâng cao chuyên môn, nghiên cứu chiều sâu, nghỉ ngơi tái tạo tinh thần và đánh giá lại chiến lược đường dài.',
        8 => 'Năm Cá Nhân số 8 (Thu Hoạch & Thành Tựu): Chu kỳ gặt hái thành quả vật chất, khẳng định vị thế sự nghiệp, mở rộng tài chính và quản trị quy mô lớn hơn.',
        9 => 'Năm Cá Nhân số 9 (Hoàn Tất & Chuyển Giao): Giai đoạn khép lại chu kỳ 9 năm cũ, buông bỏ những gì không còn phù hợp, đóng gói bài học và chuẩn bị không gian cho khởi đầu mới.',
    ];

    private const DIGIT_INTENSITY_VI = [
        1 => ['name' => 'Số 1 (Cái tôi & Biểu đạt)', 'one' => 'Có 1 số 1: Đôi khi ngại bày tỏ cảm xúc thật; học cách diễn đạt thẳng thắn sẽ giúp bạn tự tin hơn.', 'two' => 'Có 2 số 1: Tỷ lệ cân bằng lý tưởng — diễn đạt mạch lạc, khách quan và thấu hiểu cả hai phía.', 'many' => 'Có từ 3 số 1 trở lên: Nội tâm rất sâu và nhiều suy nghĩ; viết nhật ký hoặc nói chuyện cởi mở giúp giải phóng năng lượng.'],
        2 => ['name' => 'Số 2 (Trực giác & Nhạy cảm)', 'one' => 'Có 1 số 2: Trực giác tự nhiên cân bằng, biết lắng nghe mà vẫn giữ được lý trí tỉnh táo.', 'two' => 'Có 2 số 2: Trực giác rất nhạy bén, thấu cảm sâu sắc và dễ nắm bắt tâm lý người đối diện.', 'many' => 'Có từ 3 số 2 trở lên: Cực kỳ nhạy cảm với bầu không khí xung quanh; cần rèn ranh giới cảm xúc vững vàng.'],
        3 => ['name' => 'Số 3 (Trí nhớ & Sáng tạo)', 'one' => 'Có 1 số 3: Trí nhớ tốt, đầu óc linh hoạt và có khả năng trình bày ý tưởng rõ ràng.', 'two' => 'Có 2 số 3: Trí tưởng tượng phong phú, giàu óc sáng tạo và viết lách/diễn đạt rất cuốn hút.', 'many' => 'Có từ 3 số 3 trở lên: Tư duy bay bổng mạnh; cần neo ý tưởng bằng kế hoạch thực thi cụ thể.'],
        4 => ['name' => 'Số 4 (Thực tế & Tổ chức)', 'one' => 'Có 1 số 4: Khéo léo, thực tế, biết sắp xếp công việc gọn gàng và đáng tin cậy.', 'two' => 'Có 2 số 4: Tư duy tổ chức và kỷ luật rất cao; đôi khi cần linh hoạt hơn trước thay đổi bất ngờ.', 'many' => 'Có từ 3 số 4 trở lên: Sức làm việc bền bỉ phi thường; nhớ dành thời gian nghỉ ngơi tái tạo năng lượng.'],
        5 => ['name' => 'Số 5 (Cảm xúc & Tự do)', 'one' => 'Có 1 số 5: Trung tâm cân bằng cảm xúc rất đẹp, linh hoạt thích nghi và biết khích lệ người khác.', 'two' => 'Có 2 số 5: Ý chí và khát vọng tự do mạnh mẽ; cần kênh giải tỏa lành mạnh như thể thao hoặc sáng tạo.', 'many' => 'Có từ 3 số 5 trở lên: Năng lượng sống bùng nổ; rèn sự kiên định giúp biến nhiệt huyết thành thành tựu lớn.'],
        6 => ['name' => 'Số 6 (Sáng tạo & Gia đình)', 'one' => 'Có 1 số 6: Giàu tình yêu thương với gia đình, có khiếu thẩm mỹ và tinh thần trách nhiệm cao.', 'two' => 'Có 2 số 6: Rất tận tâm với người thân và sáng tạo; chú ý tránh lo lắng thái quá cho người khác.', 'many' => 'Có từ 3 số 6 trở lên: Trái tim bao dung lớn; cần cân bằng giữa chăm lo tập thể và chăm sóc bản thân.'],
        7 => ['name' => 'Số 7 (Trải nghiệm & Chiêm nghiệm)', 'one' => 'Có 1 số 7: Học hỏi sâu sắc qua trải nghiệm thực tế và luôn rút ra bài học trưởng thành quý giá.', 'two' => 'Có 2 số 7: Chiều sâu tư duy và trực giác phân tích cao, rất hợp nghiên cứu và cố vấn.', 'many' => 'Có từ 3 số 7 trở lên: Sống nội tâm sâu sắc; chia sẻ tri thức với cộng đồng giúp mở rộng hạnh phúc.'],
        8 => ['name' => 'Số 8 (Trí tuệ thực thi & Tài chính)', 'one' => 'Có 1 số 8: Có năng lực quản lý công việc, tư duy độc lập và nhạy bén với giá trị thực tế.', 'two' => 'Có 2 số 8: Khả năng phân tích chi tiết và tổ chức tài chính sắc bén, đáng tin cậy.', 'many' => 'Có từ 3 số 8 trở lên: Tham vọng lớn và năng lượng thực thi mạnh; giữ sự bình an nội tâm là chìa khóa.'],
        9 => ['name' => 'Số 9 (Hoài bão & Nhân văn)', 'one' => 'Có 1 số 9: Có lý tưởng sống đẹp, giàu trách nhiệm và mong muốn đóng góp giá trị tích cực.', 'two' => 'Có 2 số 9: Lý tưởng cao và tư duy sắc sảo; cần chọn mục tiêu thực tế để biến hoài bão thành hành động.', 'many' => 'Có từ 3 số 9 trở lên: Tâm huyết rất lớn với cộng đồng; học cách kiên nhẫn từng bước sẽ đạt kết quả rực rỡ.'],
    ];

    public function __construct(
        private readonly NumerologyKnowledgeRepository $knowledge,
    ) {}

    public function interpret(array $computed, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $meta = $this->knowledge->metadata();
        $sections = [];
        $citations = [];

        $labels = [
            'life_path' => ['vi' => 'Đường Đời (Life Path)', 'en' => 'Life Path Number'],
            'birthday' => ['vi' => 'Ngày Sinh (Birthday)', 'en' => 'Birthday Number'],
            'soul_urge' => ['vi' => 'Linh Hồn (Soul Urge)', 'en' => 'Soul Urge Number'],
            'expression' => ['vi' => 'Biểu Đạt (Expression)', 'en' => 'Expression Number'],
            'destiny' => ['vi' => 'Sứ Mệnh (Destiny)', 'en' => 'Destiny Number'],
            'personal_year' => ['vi' => 'Năm Cá Nhân (Personal Year)', 'en' => 'Personal Year'],
            'personal_month' => ['vi' => 'Tháng Cá Nhân (Personal Month)', 'en' => 'Personal Month'],
        ];

        foreach ($computed['indicators'] as $key => $info) {
            $val = (int) $info['value'];
            $meaning = $this->knowledge->numberMeaning($val ?: 9);
            $deep = self::NUMBER_DEEP_VI[$val] ?? self::NUMBER_DEEP_VI[9];

            $extraMeaning = $meaning['meaning_i18n'][$lang];
            if ($key === 'personal_year' && isset(self::PERSONAL_YEAR_CYCLE_VI[$val])) {
                $extraMeaning = self::PERSONAL_YEAR_CYCLE_VI[$val].' '.$extraMeaning;
            }

            $sections[$key] = [
                'label' => $labels[$key][$lang],
                'value' => $val,
                'formula' => $info['formula'],
                'archetype' => $meaning['archetype_i18n'][$lang],
                'keywords' => $meaning['keywords_i18n'][$lang],
                'meaning' => $extraMeaning,
                'careers' => $deep['careers'],
                'advice' => $deep['advice'],
            ];

            $citations[] = [
                'system_type' => 'NUMEROLOGY',
                'canonical_code' => 'NUM_PYTH_'.strtoupper($key).'_'.$val,
                'source_reference' => $meta['references'][0],
                'data_version' => $meta['version'],
            ];
        }

        // Birth chart arrows interpretation
        $strengthArrows = [];
        foreach ($computed['birth_chart']['strength_arrows'] ?? [] as $code) {
            if (isset(self::STRENGTH_ARROWS_VI[$code])) {
                $strengthArrows[] = array_merge(['code' => $code], self::STRENGTH_ARROWS_VI[$code]);
            }
        }
        $emptyArrows = [];
        foreach ($computed['birth_chart']['empty_arrows'] ?? [] as $code) {
            if (isset(self::EMPTY_ARROWS_VI[$code])) {
                $emptyArrows[] = array_merge(['code' => $code], self::EMPTY_ARROWS_VI[$code]);
            }
        }

        // 4 Pinnacles interpretation
        $pinnaclesDetailed = [];
        foreach ($computed['pinnacles'] ?? [] as $pin) {
            $val = (int) $pin['value'];
            $m = $this->knowledge->numberMeaning($val ?: 9);
            $deep = self::NUMBER_DEEP_VI[$val] ?? self::NUMBER_DEEP_VI[9];
            $pinnaclesDetailed[] = array_merge($pin, [
                'archetype' => $m['archetype_i18n'][$lang],
                'meaning' => $m['meaning_i18n'][$lang],
                'advice' => $deep['advice'],
            ]);
        }

        // Birth chart digit-by-digit intensity analysis (David A. Phillips method)
        $digitNotes = [];
        $counts = $computed['birth_chart']['counts'] ?? [];
        foreach (self::DIGIT_INTENSITY_VI as $digit => $dMeta) {
            $cnt = (int) ($counts[$digit] ?? 0);
            if ($cnt === 0) {
                continue;
            }
            $digitNotes[] = [
                'digit' => $digit,
                'count' => $cnt,
                'label' => $dMeta['name'],
                'note' => $cnt === 1 ? $dMeta['one'] : ($cnt === 2 ? $dMeta['two'] : $dMeta['many']),
            ];
        }

        return [
            'interpretation' => [
                'normalized_name' => $computed['normalized_name'],
                'sections' => $sections,
                'digit_notes' => $digitNotes,
                'arrows' => [
                    'strengths' => $strengthArrows,
                    'empty' => $emptyArrows,
                ],
                'pinnacles' => $pinnaclesDetailed,
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => $citations,
        ];
    }
}
