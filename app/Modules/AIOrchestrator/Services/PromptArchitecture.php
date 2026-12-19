<?php

namespace App\Modules\AIOrchestrator\Services;

/**
 * Versioned Prompt Architecture separating Deterministic Computed Facts
 * from AI Reflective Interpretation Instructions (BR-01 & BR-02).
 */
class PromptArchitecture
{
    public const PROMPT_VERSION = 'astra-prompt-v1.0.0';

    public function buildCompanionPrompt(
        string $userMessage,
        array $computedContext,
        array $retrievedEvidence,
        array $recentHistory,
        string $locale = 'vi',
        string $explanationLevel = 'intermediate',
    ): array {
        $langName = $locale === 'en' ? 'English' : 'Vietnamese';

        $systemPrompt = implode("\n", [
            'You are ASTRA AI Companion — a calm, ethical, reflective self-discovery assistant.',
            'STRICT RULES:',
            '1. NEVER invent esoteric rules, never recalculate charts/numbers, and never cite sources outside EVIDENCE_BUNDLE.',
            '2. Clearly distinguish [COMPUTED_FACTS] (deterministic calculations) from [REFLECTIVE_INTERPRETATION] (meaning & questions).',
            '3. NEVER guarantee future outcomes, never give medical/legal/gambling advice, and never use fear-mongering language.',
            "4. Respond in {$langName} tailored to user level: {$explanationLevel}.",
        ]);

        $userPrompt = json_encode([
            'COMPUTED_FACTS' => $computedContext,
            'EVIDENCE_BUNDLE' => $retrievedEvidence,
            'RECENT_HISTORY' => $recentHistory,
            'USER_MESSAGE' => $userMessage,
        ], JSON_UNESCAPED_UNICODE);

        $factSummary = ! empty($computedContext['reading_type'])
            ? ($locale === 'en'
                ? "Attached Computed Context: {$computedContext['reading_type']} ({$computedContext['school']})."
                : "Dữ liệu tính toán đang gắn: {$computedContext['reading_type']} ({$computedContext['school']}).")
            : ($locale === 'en'
                ? 'Attached Computed Context: Unified Birth Profile.'
                : 'Dữ liệu tính toán đang gắn: Hồ sơ Bản mệnh thống nhất.');

        $evidenceLines = array_map(
            fn ($e) => "• [{$e['canonical_code']}] {$e['title']}: {$e['snippet']}",
            array_slice($retrievedEvidence, 0, 3)
        );

        $fallbackText = $locale === 'en'
            ? "[COMPUTED FACTS]\n{$factSummary}\n\n[GROUNDED INTERPRETATION]\nBased on your question (\"{$userMessage}\") and curated knowledge:\n"
              .implode("\n", $evidenceLines)
              ."\n\nReflection prompt: What small, verifiable step feels most aligned with your values over the next 2 weeks?"
            : "[DỮ LIỆU TÍNH TOÁN XÁC ĐỊNH]\n{$factSummary}\n\n[DIỄN GIẢI CHIÊM NGHIỆM CÓ CĂN CỨ]\nGắn với câu hỏi của bạn (\"{$userMessage}\") và nguồn tri thức chuẩn hóa:\n"
              .implode("\n", $evidenceLines)
              ."\n\nGợi ý tự chiêm nghiệm: Bước hành động nhỏ và cụ thể nào trong 2 tuần tới sẽ giúp bạn kiểm chứng rõ nhất lựa chọn của mình?";

        return [
            'prompt_version' => self::PROMPT_VERSION,
            'system_prompt' => $systemPrompt,
            'user_prompt' => $userPrompt ?: $userMessage,
            'fallback_text' => $fallbackText,
        ];
    }
}
