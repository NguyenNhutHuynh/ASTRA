<?php

namespace App\Modules\UnifiedReading\Services;

use App\Models\User;
use App\Modules\AIOrchestrator\Contracts\LLMProviderPort;
use App\Modules\AIOrchestrator\Models\AiUsageLog;
use App\Modules\AIOrchestrator\Services\GuardrailService;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use Illuminate\Http\Request;

/**
 * Core Differentiator: Synthesizes 2..5 Divination Systems transparently.
 * Explicitly surfaces BOTH Convergences (shared signals) AND Divergences/Contrasts
 * without ever forcing systems into artificial agreement.
 */
class UnifiedSynthesisEngine
{
    public function __construct(
        private readonly UnifiedNormalizer $normalizer,
        private readonly LLMProviderPort $llm,
        private readonly GuardrailService $guardrail,
        private readonly ReadingRecorder $recorder,
    ) {}

    /**
     * @param  list<string>  $systems
     */
    public function generate(
        User $user,
        array $systems,
        string $theme,
        ?string $question,
        string $locale = 'vi',
        ?Request $request = null,
        ?int $tarotSeed = null,
    ): array {
        $lang = $locale === 'en' ? 'en' : 'vi';

        if ($question) {
            $check = $this->guardrail->inspectInput($question, $lang);
            if ($check['blocked']) {
                return [
                    'blocked' => true,
                    'guardrail_reason' => $check['reason'],
                    'message' => $check['safe_response'],
                ];
            }
        }

        $bundle = $this->normalizer->collectAndNormalize(
            systems: $systems,
            profile: $user->birthProfile,
            question: $question,
            locale: $lang,
            tarotSeed: $tarotSeed,
        );

        $signals = $bundle['signals'];

        // 1. Analyze Convergences (themes/tempos shared by >= 2 systems)
        $byTheme = [];
        $expansiveSystems = [];
        $consolidatingSystems = [];

        foreach ($signals as $sig) {
            $byTheme[$sig['primary_theme']][] = $sig;
            if ($sig['tempo'] === 'EXPANSIVE') {
                $expansiveSystems[] = $sig;
            } else {
                $consolidatingSystems[] = $sig;
            }
        }

        $convergences = [];
        foreach ($byTheme as $themeCode => $group) {
            if (count($group) >= 2) {
                $sysNames = array_column($group, 'system');
                $codes = array_column($group, 'canonical_code');
                $convergences[] = [
                    'axis' => $themeCode,
                    'systems' => $sysNames,
                    'canonical_codes' => $codes,
                    'statement' => $lang === 'en'
                        ? implode(' + ', $sysNames)." converge around {$themeCode}: ".implode(' | ', array_column($group, 'headline'))
                        : implode(' + ', $sysNames)." đồng thuận trên trục {$themeCode}: ".implode(' | ', array_column($group, 'headline')),
                ];
            }
        }

        // 2. Analyze Divergences & Contrasts transparently (NEVER force agreement!)
        $divergences = [];
        if (count($expansiveSystems) > 0 && count($consolidatingSystems) > 0) {
            $expLabels = array_map(fn ($s) => "{$s['system']} ({$s['headline']})", $expansiveSystems);
            $conLabels = array_map(fn ($s) => "{$s['system']} ({$s['headline']})", $consolidatingSystems);

            $divergences[] = [
                'contrast_type' => 'TEMPO_TENSION',
                'expansive_side' => array_column($expansiveSystems, 'system'),
                'consolidating_side' => array_column($consolidatingSystems, 'system'),
                'statement' => $lang === 'en'
                    ? 'Transparent contrast: '.implode(', ', $expLabels).' encourage outward initiative, whereas '.implode(', ', $conLabels).' favor steady consolidation and reflection. Rather than forcing one verdict, consider sequencing: clarify foundations before expanding.'
                    : 'Điểm khác biệt minh bạch: '.implode(', ', $expLabels).' khuyến khích sự chủ động mở rộng, trong khi '.implode(', ', $conLabels).' nhấn mạnh nhịp chậm lại để củng cố và hoàn tất. Thay vì ép về một kết luận duy nhất, bạn có thể tách thành hai bước: củng cố nền tảng trước rồi mới mở rộng.',
            ];
        } else {
            $divergences[] = [
                'contrast_type' => 'COMPLEMENTARY_ANGLES',
                'statement' => $lang === 'en'
                    ? 'No sharp tempo contradiction appears across the selected systems; each system adds a complementary lens (East–West structural view vs. immediate reflection).'
                    : 'Không có mâu thuẫn gay gắt về nhịp độ giữa các hệ thống đã chọn; mỗi hệ thống bổ sung một tầng góc nhìn khác nhau (cấu trúc dài hạn vs. chiêm nghiệm tức thời).',
            ];
        }

        // 3. Build executive narrative via LLMProviderPort (with grounded deterministic fallback)
        $fallbackNarrative = $lang === 'en'
            ? 'Synthesized '.count($signals)." systems for theme '{$theme}'. "
              .(count($convergences) > 0 ? $convergences[0]['statement'].' ' : '')
              .$divergences[0]['statement']
            : 'Báo cáo tổng hợp '.count($signals)." hệ thống cho chủ đề '{$theme}'. "
              .(count($convergences) > 0 ? $convergences[0]['statement'].' ' : '')
              .$divergences[0]['statement'];

        $llmResult = $this->llm->generate([
            'system_prompt' => 'You synthesize multiple divination signals transparently. Never force agreement; always highlight both convergences and contrasts using only provided facts.',
            'user_prompt' => json_encode(['theme' => $theme, 'question' => $question, 'signals' => $signals, 'convergences' => $convergences, 'divergences' => $divergences], JSON_UNESCAPED_UNICODE),
            'fallback_text' => $fallbackNarrative,
        ]);

        AiUsageLog::create([
            'user_id' => $user->id,
            'feature' => 'UNIFIED',
            'provider' => $llmResult->provider,
            'model_name' => $llmResult->model,
            'input_tokens' => $llmResult->inputTokens,
            'output_tokens' => $llmResult->outputTokens,
            'latency_ms' => $llmResult->latencyMs,
            'status' => $llmResult->status,
            'created_at' => now(),
        ]);

        $report = [
            'theme' => $theme,
            'question' => $question,
            'executive_summary' => $llmResult->text,
            'convergence' => $convergences,
            'divergences_and_nuances' => $divergences,
            'system_signals' => $signals,
            'reflection_questions' => $lang === 'en'
                ? [
                    'Which signal resonates most with your concrete reality right now?',
                    'How can you honor both steady consolidation and purposeful action over the next 30 days?',
                ]
                : [
                    'Tín hiệu nào phản ánh sát nhất bối cảnh thực tế của bạn ngay lúc này?',
                    'Bạn có thể cân bằng giữa việc củng cố nền tảng và bước tiến mới như thế nào trong 30 ngày tới?',
                ],
            'disclaimer' => ReadingRecorder::disclaimer($lang),
        ];

        $reading = $this->recorder->record(
            user: $user,
            readingType: 'UNIFIED',
            school: 'ASTRA Multi-System Synthesis',
            dataVersion: '1.0.0',
            locale: $lang,
            inputSnapshot: [
                'systems' => $systems,
                'theme' => $theme,
                'question' => $question,
            ],
            computedFacts: [
                'included_systems' => array_column($signals, 'system'),
                'normalized_signals' => $signals,
                'raw_by_system' => $bundle['raw_by_system'],
            ],
            interpretation: $report,
            citations: $bundle['citations'],
            request: $request,
        );

        return [
            'blocked' => false,
            'reading' => $reading,
        ];
    }
}
