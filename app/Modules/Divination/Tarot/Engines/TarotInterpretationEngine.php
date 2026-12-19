<?php

namespace App\Modules\Divination\Tarot\Engines;

use App\Modules\AIOrchestrator\Contracts\LLMProviderPort;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Divination\Tarot\Knowledge\TarotKnowledgeRepository;

/**
 * Deep, Direct, Scenario-Based Tarot Interpretation Engine.
 * Answers the user's exact question in plain Vietnamese/English AND breaks down
 * concrete real-life scenarios (e.g., Single vs. Talking/Crush vs. In a Relationship vs. Ex;
 * Employed vs. Job-hunting vs. Business/Freelance; etc.) for both the overall reading and each card.
 */
class TarotInterpretationEngine
{
    public function __construct(
        private readonly TarotKnowledgeRepository $knowledge,
        private readonly ?LLMProviderPort $llm = null,
    ) {}

    public function interpret(array $computedDraw, ?string $question = null, string $locale = 'vi'): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $meta = $this->knowledge->metadata();
        $topic = $computedDraw['topic'] ?? null;
        $mode = $computedDraw['mode'] ?? 'spread';

        $topicLabels = [
            'love' => ['vi' => 'Tình cảm', 'en' => 'Love & Relationships'],
            'finance' => ['vi' => 'Tài chính', 'en' => 'Finance & Resources'],
            'health' => ['vi' => 'Sức khỏe & Tinh thần', 'en' => 'Health & Energy'],
            'career' => ['vi' => 'Sự nghiệp', 'en' => 'Career & Vocation'],
            'general' => ['vi' => 'Tổng quan', 'en' => 'General Overview'],
        ];
        $topicLabel = $topic && isset($topicLabels[$topic]) ? $topicLabels[$topic][$lang] : null;
        $intent = $this->detectIntent($question, $topic);

        $positionsReading = [];
        $citations = [];
        $elementCounts = [];
        $uprightCount = 0;
        $reversedCount = 0;

        foreach ($computedDraw['cards'] as $drawn) {
            $card = $this->knowledge->findCard($drawn['canonical_code']);
            if ($card === null) {
                continue;
            }

            $isRev = $drawn['orientation'] === 'REVERSED';
            if ($isRev) {
                $reversedCount++;
            } else {
                $uprightCount++;
            }

            $keywords = $isRev ? $card['keywords_reversed'][$lang] : $card['keywords_upright'][$lang];
            $meaning = $isRev ? $card['meaning_reversed'][$lang] : $card['meaning_upright'][$lang];
            $posName = $drawn['position_name_i18n'][$lang] ?? ($drawn['position_code'] ?? 'Ý nghĩa');
            $cardName = $card['name_i18n'][$lang];
            $shortEnName = $card['name_i18n']['en'];
            $element = $card['element'];
            $elementCounts[$element] = ($elementCounts[$element] ?? 0) + 1;

            [$narrative, $advice, $cardScenarios] = $this->buildDirectCardReading(
                shortName: $shortEnName,
                isRev: $isRev,
                keywords: $keywords,
                meaning: $meaning,
                posName: $posName,
                intent: $intent,
                lang: $lang,
            );

            $positionsReading[] = [
                'position_index' => $drawn['position_index'],
                'position_label' => $posName,
                'canonical_code' => $card['canonical_code'],
                'card_name' => $cardName,
                'short_name' => $shortEnName,
                'image_url' => $card['image_url'] ?? null,
                'fallback_image_url' => $card['fallback_image_url'] ?? null,
                'local_image_url' => $card['local_image_url'] ?? "/images/tarot/{$card['canonical_code']}.svg",
                'orientation' => $drawn['orientation'],
                'element' => $element,
                'keywords' => $keywords,
                'meaning' => $meaning,
                'contextual_guidance' => $narrative,
                'scenarios' => $cardScenarios,
                'action_tip' => $advice,
                'reflection_prompt' => $card['reflection_prompt'][$lang],
            ];

            $citations[] = [
                'system_type' => 'TAROT',
                'canonical_code' => $card['canonical_code'],
                'source_reference' => $meta['references'][0],
                'data_version' => $meta['version'],
            ];
        }

        arsort($elementCounts);
        $dominantElement = array_key_first($elementCounts) ?? 'Balanced';
        $focusHeadline = $question ?: ($topicLabel ? ($lang === 'en' ? "Topic: {$topicLabel}" : "Chủ đề: {$topicLabel}") : ($lang === 'en' ? 'Your Tarot Reading' : 'Kết quả trải bài của bạn'));

        $fallbackUniverseMsg = $this->buildDirectAnswerSummary(
            positions: $positionsReading,
            uprightCount: $uprightCount,
            reversedCount: $reversedCount,
            intent: $intent,
            question: $question,
            topicLabel: $topicLabel,
            lang: $lang,
        );

        $overallScenarios = $this->buildOverallScenarios(
            positions: $positionsReading,
            uprightCount: $uprightCount,
            reversedCount: $reversedCount,
            intent: $intent,
            lang: $lang,
        );

        $universeMessage = $fallbackUniverseMsg;

        if ($this->llm !== null) {
            $llmRes = $this->llm->generate([
                'system_prompt' => 'Bạn là người giải bài Tarot thực tế, nói chuyện dễ hiểu, đi thẳng vào đúng câu hỏi người dùng đặt ra (không nói vòng vo chung chung). Chỉ dùng đúng các lá bài đã bốc (xuôi/ngược). Trả lời rõ ràng trong 4-6 câu: câu đầu nêu thẳng xu hướng trả lời cho câu hỏi, các câu sau giải thích vì sao dựa trên từng lá bài và chốt 1 hành động cụ thể. Không cam kết tương lai 100%, không chẩn đoán y tế.',
                'user_prompt' => json_encode([
                    'locale' => $lang,
                    'question_or_topic' => $focusHeadline,
                    'cards' => array_map(fn ($p) => [
                        'position' => $p['position_label'],
                        'name' => $p['short_name'],
                        'orientation' => $p['orientation'],
                        'keywords' => $p['keywords'],
                        'meaning' => $p['meaning'],
                    ], $positionsReading),
                ], JSON_UNESCAPED_UNICODE),
                'fallback_text' => $fallbackUniverseMsg,
                'temperature' => 0.55,
            ]);
            if (trim($llmRes->text) !== '') {
                $universeMessage = trim($llmRes->text);
            }
        }

        return [
            'interpretation' => [
                'mode' => $mode,
                'topic' => $topic,
                'topic_label' => $topicLabel,
                'question' => $question,
                'headline' => $focusHeadline,
                'spread_label' => $computedDraw['spread_name_i18n'][$lang] ?? $computedDraw['spread_code'],
                'dominant_element' => $dominantElement,
                'universe_message' => $universeMessage,
                'overall_summary' => $universeMessage,
                'scenario_breakdown' => $overallScenarios,
                'positions' => $positionsReading,
                'personal_energy_contact' => [
                    'name' => 'Nguyễn Nhựt Huỳnh',
                    'zalo' => '0382583013',
                    'zalo_url' => 'https://zalo.me/0382583013',
                    'message' => $lang === 'en'
                        ? 'If you would like a deeper reading tuned more accurately to your personal energy, please contact Nguyễn Nhựt Huỳnh via Zalo: 0382583013.'
                        : 'Nếu bạn muốn xem chính xác hơn năng lượng thực tế của bản thân, vui lòng liên hệ Nguyễn Nhựt Huỳnh — Zalo: 0382583013.',
                ],
                'disclaimer' => ReadingRecorder::disclaimer($lang),
            ],
            'citations' => $citations,
        ];
    }

    /**
     * @return array{domain: string, is_yes_no: bool}
     */
    private function detectIntent(?string $question, ?string $topic): array
    {
        $q = mb_strtolower(trim((string) $question));
        $isYesNo = $q !== '' && (bool) preg_match('/(có nên|nên không|được không|ổn không|thành công không|quay lại|thích tôi|thích mình|yêu tôi|yêu mình|đậu không|trúng không|hay không|có thành|có tốt|có hợp|should i|will |can i)/u', $q);

        if ($q !== '') {
            if (preg_match('/(người cũ|người yêu cũ|nyc|quay lại|chia tay|hàn gắn|ex )/u', $q)) {
                return ['domain' => 'love_ex', 'is_yes_no' => true];
            }
            if (preg_match('/(crush|thích tôi|thích mình|tỏ tình|tán|nhắn tin|người ấy|đối phương|tình cảm|tình yêu|người yêu|hôn nhân|cưới|vợ|chồng|love|partner)/u', $q)) {
                return ['domain' => 'love', 'is_yes_no' => $isYesNo];
            }
            if (preg_match('/(nghỉ việc|chuyển việc|đổi việc|nhảy việc|phỏng vấn|xin việc|offer|job)/u', $q)) {
                return ['domain' => 'career_change', 'is_yes_no' => true];
            }
            if (preg_match('/(công việc|sự nghiệp|làm ăn|kinh doanh|khởi nghiệp|sếp|đồng nghiệp|thăng chức|dự án|career|work|business)/u', $q)) {
                return ['domain' => 'career', 'is_yes_no' => $isYesNo];
            }
            if (preg_match('/(tiền|tài chính|đầu tư|chứng khoán|mua nhà|mua đất|nợ|lương|lãi|kinh tế|finance|money)/u', $q)) {
                return ['domain' => 'finance', 'is_yes_no' => $isYesNo];
            }
            if (preg_match('/(thi cử|thi đậu|học tập|học hành|du học|bằng cấp|exam|study)/u', $q)) {
                return ['domain' => 'study', 'is_yes_no' => $isYesNo];
            }
            if (preg_match('/(sức khỏe|bệnh|mệt|stress|ngủ|tinh thần|health)/u', $q)) {
                return ['domain' => 'health', 'is_yes_no' => $isYesNo];
            }
        }

        return [
            'domain' => $topic ?: 'general',
            'is_yes_no' => $isYesNo,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<array{case: string, detail: string}>}
     */
    private function buildDirectCardReading(
        string $shortName,
        bool $isRev,
        string $keywords,
        string $meaning,
        string $posName,
        array $intent,
        string $lang,
    ): array {
        if ($lang === 'en') {
            $dir = $isRev ? 'reversed (blocked or delayed energy)' : 'upright (clear, supportive energy)';
            $narrative = "In \"{$posName}\", {$shortName} appears {$dir} around {$keywords}. {$meaning}";
            $advice = $isRev
                ? "Slow down and clear the block around {$keywords} before committing."
                : "Lean into {$keywords} and take one clear, practical step forward.";
            $scenarios = [
                ['case' => 'If you are deciding now', 'detail' => $isRev ? "Pause and double-check details related to {$keywords}." : "Green light to move forward steadily with {$keywords}."],
                ['case' => 'If you are waiting on someone else', 'detail' => $isRev ? 'Expect slight delays; communicate clearly instead of guessing.' : 'Positive response or opening is likely when you initiate calmly.'],
            ];

            return [$narrative, $advice, $scenarios];
        }

        $kwLower = mb_strtolower($keywords);

        $domainExplain = match ($intent['domain']) {
            'love_ex' => $isRev
                ? "Trong chuyện người cũ, lá {$shortName} ngược cho thấy cả hai vẫn còn vướng mắc chưa gỡ hết liên quan đến {$kwLower}, cảm xúc còn dè chừng nên khó quay lại êm đẹp ngay lúc này."
                : "Trong chuyện người cũ, lá {$shortName} xuôi cho thấy vẫn còn sợi dây kết nối hoặc cơ hội nói chuyện rõ ràng hơn xoay quanh {$kwLower}.",
            'love' => $isRev
                ? "Ở chuyện tình cảm, lá {$shortName} ngược chỉ ra đang có sự thiếu đồng nhịp, giấu cảm xúc hoặc ngập ngừng liên quan đến {$kwLower}."
                : "Ở chuyện tình cảm, lá {$shortName} xuôi là tín hiệu rõ ràng và tích cực về {$kwLower}, cho thấy cảm xúc có điểm tựa thật.",
            'career_change' => $isRev
                ? "Với chuyện đổi việc/rẽ hướng, lá {$shortName} ngược báo hiệu lúc này còn yếu tố chưa chắc chắn xoay quanh {$kwLower}, bạn chưa nên vội nghỉ khi chưa có bến đỗ an toàn."
                : "Với chuyện đổi việc/rẽ hướng, lá {$shortName} xuôi ủng hộ việc chủ động mở cánh cửa mới, tận dụng đúng thế mạnh {$kwLower}.",
            'career' => $isRev
                ? "Trong công việc hiện tại, lá {$shortName} ngược chỉ ra điểm nghẽn nằm ở {$kwLower} khiến tiến độ bị chậm hoặc bạn thấy hơi mệt mỏi."
                : "Trong công việc hiện tại, lá {$shortName} xuôi cho thấy hướng đi đúng và cơ hội ghi điểm rõ ràng nhờ {$kwLower}.",
            'finance' => $isRev
                ? "Về tiền bạc, lá {$shortName} ngược nhắc bạn cần cẩn thận với {$kwLower}, tránh chi tiêu theo cảm xúc hoặc xuống tiền khi chưa kiểm tra kỹ."
                : "Về tiền bạc, lá {$shortName} xuôi mang tín hiệu tích cực xoay quanh {$kwLower}, thuận lợi để quản lý và tăng thu nhập bền vững.",
            'study' => $isRev
                ? "Trong học tập/thi cử, lá {$shortName} ngược nhắc bạn đang hơi phân tâm hoặc còn hổng phần nền liên quan đến {$kwLower}."
                : "Trong học tập/thi cử, lá {$shortName} xuôi là dấu hiệu khả quan: giữ vững {$kwLower} sẽ giúp bạn đạt kết quả tốt.",
            'health' => $isRev
                ? "Về sức khỏe và tinh thần, lá {$shortName} ngược cho thấy bạn đang hơi quá tải hoặc thiếu ngủ do {$kwLower}."
                : "Về sức khỏe và tinh thần, lá {$shortName} xuôi cho thấy thể trạng và tinh thần hồi phục tốt khi bạn duy trì {$kwLower}.",
            default => $isRev
                ? "Ở vị trí \"{$posName}\", lá {$shortName} ngược chỉ thẳng vào điểm đang làm bạn chững lại: {$kwLower}."
                : "Ở vị trí \"{$posName}\", lá {$shortName} xuôi làm nổi bật điểm thuận lợi rõ nhất của bạn lúc này: {$kwLower}.",
        };

        $narrative = "{$domainExplain} Nghĩa cốt lõi của lá bài: {$meaning}";

        // Detailed real-life scenario breakdown per card!
        $scenarios = match ($intent['domain']) {
            'love', 'love_ex' => [
                [
                    'case' => 'Nếu bạn đang độc thân',
                    'detail' => $isRev
                        ? "Bạn vẫn còn hơi phòng vệ hoặc mang theo dư âm chuyện cũ liên quan đến {$kwLower}, nên dù có người để ý bạn cũng dễ lùi lại. Hãy ưu tiên làm mới năng lượng cá nhân trước khi vội bước vào mối quan hệ mới."
                        : "Rất dễ có tín hiệu gặp gỡ mới hoặc ai đó chủ động bắt chuyện với bạn thông qua {$kwLower}. Cứ cởi mở tự nhiên, đừng đóng khung tiêu chuẩn quá cứng.",
                ],
                [
                    'case' => 'Nếu bạn đang tìm hiểu / mập mờ (Crush)',
                    'detail' => $isRev
                        ? "Đối phương đang còn do dự hoặc chưa dám nói rõ lòng mình xoay quanh {$kwLower}. Bạn đừng vội đoán già đoán non hay dồn ép câu trả lời, hãy quan sát hành động thực tế của họ thêm một nhịp."
                        : "Độ thiện cảm đang khá rõ ràng nhờ {$kwLower}. Nếu bạn chủ động bật đèn xanh nhẹ hoặc rủ đi chơi/trò chuyện sâu hơn, khả năng tiến thêm một bước rất cao.",
                ],
                [
                    'case' => 'Nếu bạn đang trong mối quan hệ / đã kết hôn',
                    'detail' => $isRev
                        ? "Hai bạn dễ phát sinh hiểu lầm nhỏ hoặc cảm giác thiếu được lắng nghe xoay quanh {$kwLower}. Thay vì im lặng chịu đựng, hãy chọn lúc bình tĩnh nói rõ mong muốn của nhau."
                        : "Mối quan hệ có nền tảng ấm áp và dễ tìm được tiếng nói chung nhờ {$kwLower}. Đây là lúc đẹp để cùng lên kế hoạch chung hoặc hâm nóng cảm xúc.",
                ],
            ],
            'career', 'career_change' => [
                [
                    'case' => 'Nếu bạn đang đi làm (nhân viên / quản lý)',
                    'detail' => $isRev
                        ? "Bạn dễ gặp tình trạng quá tải, thiếu rõ ràng về đầu việc hoặc bị chậm tiến độ ở khâu {$kwLower}. Nên trao đổi lại phạm vi công việc với sếp/nhóm ngay thay vì tự ôm hết."
                        : "Bạn có cơ hội thể hiện rõ năng lực và được ghi nhận nhờ {$kwLower}. Hãy chủ động nhận phần việc thế mạnh và báo cáo kết quả mạch lạc.",
                ],
                [
                    'case' => 'Nếu bạn đang tìm việc / muốn chuyển việc',
                    'detail' => $isRev
                        ? "Thị trường hoặc vị trí bạn nhắm tới vẫn còn điểm chưa khớp về {$kwLower}. Đừng vội nghỉ việc cũ trước khi cầm chắc offer mới; hãy chỉnh lại CV và phỏng vấn thử thêm."
                        : "Tín hiệu mở cánh cửa mới khá sáng nhờ {$kwLower}. Mạnh dạn nộp hồ sơ, kết nối người quen giới thiệu và tự tin thương lượng đãi ngộ xứng đáng.",
                ],
                [
                    'case' => 'Nếu bạn đang kinh doanh / làm tự do',
                    'detail' => $isRev
                        ? "Cần rà lại quy trình chăm sóc khách hàng và dòng tiền liên quan đến {$kwLower}, tránh ôm quá nhiều hướng mới cùng lúc làm loãng nguồn lực."
                        : "Rất thuận lợi để chốt khách hàng mới, ra mắt gói dịch vụ hoặc hợp tác đối tác xoay quanh thế mạnh {$kwLower}.",
                ],
            ],
            'finance' => [
                [
                    'case' => 'Nếu bạn sống bằng lương / đang tích lũy',
                    'detail' => $isRev
                        ? "Dễ phát sinh khoản chi ngoài dự tính hoặc mua sắm theo tâm trạng liên quan đến {$kwLower}. Hãy khóa riêng khoản tiết kiệm ngay khi nhận lương."
                        : "Dòng tiền lương thưởng và tích lũy giữ nhịp khá tốt nhờ {$kwLower}; có thể cân nhắc học thêm kỹ năng để mở thêm nguồn thu phụ.",
                ],
                [
                    'case' => 'Nếu bạn đang đầu tư / kinh doanh',
                    'detail' => $isRev
                        ? "Chưa phải lúc tất tay hay vay mượn để mở rộng khi tín hiệu {$kwLower} còn bất ổn. Ưu tiên giữ tiền mặt và kiểm tra kỹ pháp lý/hợp đồng."
                        : "Có cơ hội sinh lời hợp lý nếu đi theo hướng bạn đã hiểu rõ và có kỷ luật quản trị rủi ro xoay quanh {$kwLower}.",
                ],
            ],
            'health' => [
                [
                    'case' => 'Về thể chất & sinh hoạt hàng ngày',
                    'detail' => $isRev
                        ? "Cơ thể đang báo hiệu cần nghỉ ngơi và điều chỉnh lại nhịp ăn ngủ thay vì cố chạy theo {$kwLower}."
                        : "Thể lực có xu hướng ổn định và tích cực lên khi bạn duy trì vận động đều và kỷ luật xoay quanh {$kwLower}.",
                ],
                [
                    'case' => 'Về tinh thần & cảm xúc',
                    'detail' => $isRev
                        ? "Đầu óc hơi căng và dễ suy nghĩ lặp đi lặp lại về {$kwLower}. Hãy tạm tách khỏi áp lực một buổi để nạp lại năng lượng."
                        : "Tâm trạng sáng rõ, nhẹ nhõm hơn; tinh thần tích cực giúp bạn xử lý công việc hiệu quả hơn hẳn.",
                ],
            ],
            default => [
                [
                    'case' => 'Trong công việc & tiền bạc',
                    'detail' => $isRev
                        ? "Cần làm chậm lại để xử lý kỹ khâu {$kwLower}, tránh vội vàng chốt kèo hoặc quyết định khi chưa đủ thông tin."
                        : "Thuận lợi để chủ động triển khai kế hoạch, tận dụng {$kwLower} nhằm tạo bước tiến rõ rệt trong 2–4 tuần tới.",
                ],
                [
                    'case' => 'Trong tình cảm & mối quan hệ',
                    'detail' => $isRev
                        ? "Dễ có sự ngại nói thẳng hoặc giữ khoảng cách liên quan đến {$kwLower}; một cuộc trò chuyện chân thành sẽ gỡ nút thắt rất nhanh."
                        : "Mối quan hệ xung quanh (người thương, gia đình, bạn bè) có xu hướng cởi mở, dễ đồng cảm và hỗ trợ nhau hơn.",
                ],
            ],
        };

        $advice = match ($intent['domain']) {
            'love_ex', 'love' => $isRev
                ? "Đừng tự đoán ý đối phương hay nhắn tin lúc đang nóng/buồn. Hãy nói rõ nhẹ nhàng điều bạn cần liên quan đến {$kwLower}, hoặc cho nhau vài ngày lắng lại rồi mới chốt."
                : "Hãy chủ động thể hiện sự chân thành và rõ ràng thay vì giữ trong lòng. Khi bạn mở lời đúng lúc xoay quanh {$kwLower}, đối phương sẽ dễ đón nhận hơn nhiều.",
            'career_change', 'career' => $isRev
                ? "Khoan vội chốt quyết định lớn ngay tuần này. Gỡ điểm nghẽn liên quan đến {$kwLower} và chuẩn bị sẵn phương án dự phòng trước khi bước tiếp."
                : "Nắm bắt ngay đà thuận lợi này: đề xuất ý tưởng, nộp hồ sơ hoặc chốt mục tiêu rõ ràng dựa trên {$kwLower} trong 1–2 tuần tới.",
            'finance' => $isRev
                ? "Giữ chặt tiền mặt, cắt bớt khoản chi chưa cần thiết và tuyệt đối không xuống tiền theo lời rủ rê vội vàng khi yếu tố {$kwLower} chưa rõ ràng."
                : "Có thể triển khai kế hoạch tài chính đã tính kỹ, nhưng vẫn nên chia nhỏ vốn và để riêng một quỹ dự phòng cố định.",
            'study' => $isRev
                ? "Chia nhỏ bài học theo từng ngày, tập trung vá đúng lỗ hổng kiến thức thay vì học dồn vào phút chót."
                : "Giữ vững nhịp ôn tập hiện tại và luyện đề thực tế để tăng độ tự tin trước kỳ thi.",
            'health' => $isRev
                ? "Ngủ sớm hơn 30–60 phút, giảm lướt điện thoại khuya và thả lỏng đầu óc (nếu có triệu chứng thể chất kéo dài, hãy đi khám bác sĩ)."
                : "Tiếp tục duy trì thói quen sinh hoạt lành mạnh, uống đủ nước và vận động nhẹ mỗi ngày.",
            default => $isRev
                ? "Đừng cố ép mọi thứ phải xong ngay lập tức. Gỡ từng nút thắt nhỏ liên quan đến {$kwLower} trước, mọi việc sẽ thông dần."
                : "Mạnh dạn làm bước đầu tiên ngay trong tuần này theo hướng {$kwLower} — càng hành động rõ ràng, kết quả càng đến nhanh.",
        };

        return [$narrative, $advice, $scenarios];
    }

    /**
     * Builds overall scenario-by-scenario breakdown across the entire spread.
     *
     * @return list<array{case: string, summary: string}>
     */
    private function buildOverallScenarios(
        array $positions,
        int $uprightCount,
        int $reversedCount,
        array $intent,
        string $lang,
    ): array {
        if ($lang === 'en') {
            return [];
        }

        $first = $positions[0] ?? null;
        $last = $positions[count($positions) - 1] ?? null;
        $fName = $first ? "{$first['short_name']} (".($first['orientation'] === 'REVERSED' ? 'ngược' : 'xuôi').')' : '';
        $lName = $last ? "{$last['short_name']} (".($last['orientation'] === 'REVERSED' ? 'ngược' : 'xuôi').')' : '';
        $isPositive = $uprightCount >= $reversedCount;

        return match ($intent['domain']) {
            'love', 'love_ex' => [
                [
                    'case' => '♥ Nếu bạn đang độc thân',
                    'summary' => $isPositive
                        ? "Trải bài mở đầu bằng {$fName} và khép lại bằng {$lName} cho thấy vận đào hoa sắp tới khá sáng. Bạn dễ gặp người nói chuyện hợp gu qua công việc, bạn bè hoặc một dịp tình cờ — chỉ cần giữ tâm thế thoải mái, không đặt áp lực phải có người yêu ngay."
                        : "Với {$fName} và {$lName}, giai đoạn này thiên về việc bạn tự chữa lành và định hình lại tiêu chuẩn tình cảm hơn là vội yêu ngay. Nếu chưa gặp người thật sự phù hợp, đừng hạ tiêu chuẩn vì cô đơn — khi tâm bạn vững lại, đúng người sẽ đến nhẹ nhàng hơn.",
                ],
                [
                    'case' => '💌 Nếu bạn đang tìm hiểu / mập mờ (Crush)',
                    'summary' => $isPositive
                        ? "Cảm xúc hai phía đang có xu hướng rõ dần từ {$fName} sang {$lName}. Bạn có thể chủ động gợi mở một buổi gặp trực tiếp hoặc cuộc trò chuyện chân thành để xác định rõ mức độ nghiêm túc của đối phương."
                        : "Hiện tại mối quan hệ mập mờ đang hơi thiếu sự rõ ràng ({$reversedCount} lá ngược). Nếu chỉ có một mình bạn cố gắng nhắn tin và đoán ý, hãy tạm lùi lại 1 bước để xem đối phương có thật sự chủ động bước tới không.",
                ],
                [
                    'case' => '💍 Nếu bạn đang trong mối quan hệ / đã kết hôn',
                    'summary' => $isPositive
                        ? "Cả hai đang có nền tảng tốt để cùng vượt qua giai đoạn hiện tại và gắn kết sâu hơn (chốt ở {$lName}). Hãy dành thêm thời gian chất lượng bên nhau và nói lời ghi nhận đối phương nhiều hơn."
                        : "Giữa hai người đang có một vài điều chưa nói hết hoặc mệt mỏi do áp lực bên ngoài. Đừng để chiến tranh lạnh kéo dài — một buổi ngồi xuống nói chuyện thẳng thắn, không đổ lỗi sẽ giúp cả hai hiểu nhau hơn rất nhiều.",
                ],
                [
                    'case' => '🕊 Nếu bạn đang hỏi về người cũ / mới chia tay',
                    'summary' => $isPositive
                        ? "Vẫn còn khả năng liên lạc lại hoặc hóa giải hiểu lầm cũ, nhưng chỉ nên quay lại nếu cả hai cùng nhìn nhận rõ lý do đổ vỡ trước đây và thật sự sẵn sàng thay đổi."
                        : "Trải bài khuyên bạn chưa nên chờ đợi hay cố níu kéo lúc này. Năng lượng của {$lName} nhắc rằng việc buông nhẹ quá khứ và tập trung chăm sóc bản thân sẽ mở ra chương mới tốt đẹp hơn cho bạn.",
                ],
            ],
            'career', 'career_change' => [
                [
                    'case' => '💼 Nếu bạn đang đi làm ổn định',
                    'summary' => $isPositive
                        ? "Đà công việc đang lên từ {$fName} đến {$lName}: bạn có cơ hội ghi điểm với cấp trên, hoàn thành tốt dự án hoặc mở ra lộ trình tăng thu nhập/vai trò mới."
                        : "Công việc hiện tại đang tạo cảm giác hơi chững hoặc áp lực ngầm. Trước khi nản chí, hãy tách rõ đâu là việc chính tạo giá trị và trao đổi thẳng về khối lượng công việc để giảm quá tải.",
                ],
                [
                    'case' => '🚀 Nếu bạn đang muốn nhảy việc / tìm việc mới',
                    'summary' => $isPositive
                        ? "Thời điểm khá thuận lợi để rải CV, phỏng vấn và đón nhận môi trường mới phù hợp hơn với năng lực của bạn (chốt ở {$lName})."
                        : "Chưa nên nộp đơn nghỉ việc ngay khi chưa có bến đỗ chắc chắn. Hãy dành 2–4 tuần tới nâng cấp hồ sơ, dò hỏi thị trường và chỉ chuyển khi đãi ngộ + môi trường thật sự rõ ràng.",
                ],
                [
                    'case' => '🏪 Nếu bạn đang kinh doanh / làm tự do',
                    'summary' => $isPositive
                        ? "Khá thuận để chốt khách mới, mở rộng kênh bán hoặc hợp tác với người có chung tầm nhìn."
                        : "Ưu tiên giữ chắc tệp khách cũ, tối ưu chi phí vận hành và kiểm tra kỹ dòng tiền trước khi mở rộng thêm mặt hàng hay dự án mới.",
                ],
            ],
            'finance' => [
                [
                    'case' => '💳 Nếu bạn đang quản lý lương & chi tiêu hàng ngày',
                    'summary' => $isPositive
                        ? "Thu chi tương đối dễ thở và có dư để tích lũy nếu bạn giữ kỷ luật phân bổ ngân sách rõ ràng."
                        : "Cẩn thận các khoản chi phát sinh nhỏ nhưng cộng dồn lớn; nên tạm hoãn mua sắm đồ không thật sự cần thiết trong tháng này.",
                ],
                [
                    'case' => '📈 Nếu bạn đang đầu tư / hùn hạp làm ăn',
                    'summary' => $isPositive
                        ? "Có tín hiệu sinh lời khả quan ở những kênh bạn am hiểu rõ, nhưng vẫn nên chia nhỏ vốn thay vì dồn hết vào một cửa."
                        : "Chưa phải lúc mạo hiểm hay tin vào lời hứa lợi nhuận cao nhanh chóng. Giữ tiền mặt an toàn và kiểm chứng kỹ giấy tờ/đối tác là ưu tiên số 1.",
                ],
            ],
            'health' => [
                [
                    'case' => '🛌 Về giấc ngủ & thể chất',
                    'summary' => $isPositive
                        ? "Năng lượng thể chất đang có chiều hướng tốt lên; duy trì giờ ngủ đều và vận động nhẹ sẽ thấy rõ sự khác biệt."
                        : "Cơ thể đang thiếu thời gian phục hồi thật sự. Hãy giảm thức khuya, uống đủ nước và lắng nghe các dấu hiệu mệt mỏi sớm.",
                ],
                [
                    'case' => '🧠 Về tâm lý & áp lực',
                    'summary' => $isPositive
                        ? "Tinh thần dần sáng rõ và bớt nặng nề hơn, giúp bạn lấy lại cân bằng nhanh."
                        : "Bạn đang ôm quá nhiều suy nghĩ trong đầu cùng lúc. Chia sẻ với người tin cậy hoặc viết ra giấy từng việc cần làm sẽ giúp nhẹ lòng ngay.",
                ],
            ],
            default => [
                [
                    'case' => '💼 Xét về Công việc & Tiền bạc',
                    'summary' => $isPositive
                        ? "Xu hướng chung khá sáng từ {$fName} sang {$lName}: chỉ cần tập trung vào 1 mục tiêu quan trọng nhất, bạn sẽ thấy kết quả rõ trong thời gian gần."
                        : "Đang có vài điểm chậm lại để bạn rà soát kế hoạch và tài chính; đi chắc từng bước nhỏ sẽ an toàn hơn là làm vội.",
                ],
                [
                    'case' => '♥ Xét về Tình cảm & Mối quan hệ',
                    'summary' => $isPositive
                        ? "Các mối quan hệ quanh bạn có tín hiệu ấm áp, dễ nhận được sự lắng nghe và hỗ trợ khi bạn chủ động chia sẻ."
                        : "Nên giữ bình tĩnh trong giao tiếp, tránh suy diễn ý người khác — nói thẳng nhẹ nhàng sẽ giải quyết phần lớn hiểu lầm.",
                ],
                [
                    'case' => '🎯 Bước đi ưu tiên trong 30 ngày tới',
                    'summary' => "Tập trung vào bài học của lá chốt {$lName}: làm rõ điều bạn thật sự muốn, cắt bớt việc gây phân tâm và hành động đều đặn từng ngày.",
                ],
            ],
        };
    }

    private function buildDirectAnswerSummary(
        array $positions,
        int $uprightCount,
        int $reversedCount,
        array $intent,
        ?string $question,
        ?string $topicLabel,
        string $lang,
    ): string {
        $total = max(1, count($positions));
        $first = $positions[0] ?? null;
        $last = $positions[$total - 1] ?? null;

        if ($lang === 'en') {
            $trend = $uprightCount > $reversedCount
                ? "Leaning YES / Favorable ({$uprightCount} upright vs {$reversedCount} reversed)"
                : ($reversedCount > $uprightCount
                    ? "Leaning NOT YET / Caution ({$reversedCount} reversed vs {$uprightCount} upright)"
                    : "Balanced / Depends on your next move ({$uprightCount} upright, {$reversedCount} reversed)");

            return "Direct answer: {$trend}. Opening with {$first['short_name']} ({$first['keywords']}) and concluding with {$last['short_name']} ({$last['keywords']}), the spread points to clear, practical adjustments rather than guesswork.";
        }

        if ($uprightCount >= $reversedCount + 2 || ($total === 3 && $uprightCount === 3)) {
            $verdict = match ($intent['domain']) {
                'love_ex' => 'Khả năng kết nối lại hoặc nói chuyện hòa giải khá cao',
                'love' => 'Tín hiệu rất tích cực và khả quan',
                'career_change' => 'Xu hướng nghiêng mạnh về NÊN nắm bắt cơ hội mới',
                'career' => 'Công việc đang trên đà thuận lợi, có cơ hội tiến bước rõ',
                'finance' => 'Tình hình tài chính có dấu hiệu khởi sắc và ổn định hơn',
                'study' => 'Kết quả nghiêng về khả quan nếu giữ đúng nhịp hiện tại',
                default => $intent['is_yes_no'] ? 'Xu hướng nghiêng mạnh về CÓ / NÊN làm' : 'Xu hướng chung đang rất thuận lợi',
            };
        } elseif ($reversedCount >= $uprightCount + 2 || ($total === 3 && $reversedCount === 3)) {
            $verdict = match ($intent['domain']) {
                'love_ex' => 'Hiện tại CHƯA NÊN kỳ vọng quay lại ngay — vẫn còn rào cản khá lớn',
                'love' => 'Mối quan hệ đang gặp trục trặc hoặc chưa thật sự rõ ràng, cần chậm lại',
                'career_change' => 'Hiện tại CHƯA NÊN nghỉ hoặc đổi việc vội — nên chuẩn bị thêm',
                'career' => 'Công việc đang có điểm nghẽn cần gỡ trước khi mở rộng thêm',
                'finance' => 'Tài chính đang cần thắt chặt và thận trọng, chưa nên mạo hiểm',
                'study' => 'Đang có dấu hiệu mất tập trung hoặc hổng kiến thức, cần chấn chỉnh sớm',
                default => $intent['is_yes_no'] ? 'Xu hướng nghiêng về CHƯA NÊN / KHÔNG nên làm vội' : 'Đang có vài trở ngại cần xử lý trước',
            };
        } else {
            $verdict = match ($intent['domain']) {
                'love_ex' => 'Cơ hội đang ở mức 50/50 — còn tình cảm nhưng vẫn vướng chuyện cũ',
                'love' => 'Tình cảm có cả điểm tốt lẫn điều còn ngập ngừng, phụ thuộc vào cách hai bạn nói chuyện',
                'career_change' => 'Có cơ hội nhưng đi kèm rủi ro — chỉ nên chuyển khi đã có phương án chắc chắn',
                'career' => 'Công việc vừa có cơ hội vừa có áp lực, cần ưu tiên 1 việc quan trọng nhất',
                'finance' => 'Tài chính ở mức cân bằng, đủ xoay xở nhưng chưa phù hợp để mạo hiểm lớn',
                default => $intent['is_yes_no'] ? 'Đang ở thế 50/50 — được hay không phụ thuộc vào bước đi tiếp theo của bạn' : 'Bức tranh đang có cả thuận lợi lẫn thử thách đan xen',
            };
        }

        $qPrefix = $question
            ? "Trả lời thẳng cho câu hỏi \"{$question}\": {$verdict} ({$uprightCount} lá xuôi · {$reversedCount} lá ngược)."
            : "Kết luận nhanh cho chủ đề {$topicLabel}: {$verdict} ({$uprightCount} lá xuôi · {$reversedCount} lá ngược).";

        $firstText = $first
            ? " Tình hình hiện tại nổi bật nhất ở lá {$first['short_name']} (".($first['orientation'] === 'REVERSED' ? 'ngược' : 'xuôi').") với trọng tâm là ".mb_strtolower($first['keywords']).'.'
            : '';

        $lastText = $last && $last !== $first
            ? " Hướng diễn biến tiếp theo được chốt lại bằng lá {$last['short_name']} (".($last['orientation'] === 'REVERSED' ? 'ngược' : 'xuôi')."), cho thấy kết quả sẽ xoay quanh ".mb_strtolower($last['keywords']).'.'
            : '';

        $healthNote = $intent['domain'] === 'health'
            ? ' (Lưu ý: Tarot chỉ mang tính tham khảo tinh thần, không thay thế bác sĩ.)'
            : '';

        return "{$qPrefix}{$firstText}{$lastText} Bên dưới là phần chia chi tiết theo từng trường hợp cụ thể để bạn đối chiếu đúng với hoàn cảnh của mình.{$healthNote}";
    }
}
