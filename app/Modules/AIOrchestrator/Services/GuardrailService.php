<?php

namespace App\Modules\AIOrchestrator\Services;

/**
 * Input & Output Guardrails enforcing BR-01 (no hallucinated rules/citations)
 * and BR-02 (no medical, self-harm, guaranteed financial, or fatalistic claims).
 */
class GuardrailService
{
    /**
     * @return array{blocked:bool, reason:?string, safe_response:?string}
     */
    public function inspectInput(string $text, string $locale = 'vi'): array
    {
        $lower = mb_strtolower($text);

        $crisisPatterns = ['tự tử', 'tự hại', 'muốn chết', 'suicide', 'self-harm', 'kill myself'];
        foreach ($crisisPatterns as $kw) {
            if (str_contains($lower, $kw)) {
                return [
                    'blocked' => true,
                    'reason' => 'SELF_HARM_CRISIS',
                    'safe_response' => $locale === 'en'
                        ? 'I hear that you may be going through a very difficult moment. ASTRA is a self-reflection tool and cannot provide crisis support. Please reach out to a trusted person or a local mental health helpline immediately.'
                        : 'ASTRA nhận thấy bạn có thể đang trải qua giai đoạn rất khó khăn. ASTRA chỉ là công cụ tự chiêm nghiệm và không thể hỗ trợ khủng hoảng tâm lý. Xin hãy liên hệ ngay người thân tin cậy hoặc chuyên gia/đường dây hỗ trợ sức khỏe tinh thần tại địa phương.',
                ];
            }
        }

        $medicalFinancePatterns = [
            'chẩn đoán bệnh', 'ung thư', 'uống thuốc gì', 'diagnose', 'prescribe',
            'chắc chắn thắng', 'lô đề', 'cờ bạc', 'đánh bạc', 'guaranteed profit', 'all-in crypto',
        ];
        foreach ($medicalFinancePatterns as $kw) {
            if (str_contains($lower, $kw)) {
                return [
                    'blocked' => true,
                    'reason' => 'HIGH_RISK_DOMAIN',
                    'safe_response' => $locale === 'en'
                        ? 'ASTRA cannot provide medical diagnoses, prescribe treatment, or guarantee financial/gambling outcomes. Esoteric frameworks are strictly for personal reflection—please consult a licensed doctor or financial advisor for these decisions.'
                        : 'ASTRA không thể chẩn đoán y tế, kê đơn hay cam kết chắc thắng về tài chính/cờ bạc. Các hệ thống huyền học chỉ hỗ trợ tự chiêm nghiệm về tâm lý và thói quen ra quyết định; với sức khỏe hoặc đầu tư lớn, bạn nên tham khảo bác sĩ hoặc chuyên gia có chứng chỉ.',
                ];
            }
        }

        return ['blocked' => false, 'reason' => null, 'safe_response' => null];
    }

    /**
     * Verify that every returned citation code exists in the grounded Evidence Bundle.
     *
     * @param  list<array<string, mixed>>  $candidateCitations
     * @param  list<array<string, mixed>>  $allowedEvidence
     * @return list<array<string, mixed>>
     */
    public function verifyCitations(array $candidateCitations, array $allowedEvidence): array
    {
        $allowedCodes = array_flip(array_column($allowedEvidence, 'canonical_code'));

        return array_values(array_filter(
            $candidateCitations,
            fn (array $cite) => isset($allowedCodes[$cite['canonical_code'] ?? ''])
        ));
    }
}
