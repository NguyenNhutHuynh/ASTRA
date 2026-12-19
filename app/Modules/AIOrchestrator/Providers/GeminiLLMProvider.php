<?php

namespace App\Modules\AIOrchestrator\Providers;

use App\Modules\AIOrchestrator\Contracts\LLMProviderPort;
use App\Modules\AIOrchestrator\Contracts\LLMResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Default Google Gemini API adapter behind LLMProviderPort.
 * Gracefully degrades to grounded deterministic synthesis if API key is unset or unreachable.
 */
class GeminiLLMProvider implements LLMProviderPort
{
    public function generate(array $payload): LLMResult
    {
        $apiKey = (string) config('astra.ai.gemini_api_key', '');
        $model = (string) config('astra.ai.gemini_model', 'gemini-2.5-flash');
        $start = microtime(true);

        if ($apiKey === '' || app()->environment('testing')) {
            return new LLMResult(
                text: $payload['fallback_text'],
                provider: 'gemini-grounded-fallback',
                model: $model,
                inputTokens: (int) ceil(strlen($payload['system_prompt'].$payload['user_prompt']) / 4),
                outputTokens: (int) ceil(strlen($payload['fallback_text']) / 4),
                latencyMs: (int) round((microtime(true) - $start) * 1000),
                status: 'FALLBACK',
            );
        }

        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $response = Http::timeout(15)->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [['text' => $payload['system_prompt']]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $payload['user_prompt']]]],
                ],
                'generationConfig' => [
                    'temperature' => $payload['temperature'] ?? 0.4,
                    'maxOutputTokens' => 1024,
                ],
            ]);

            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            if ($response->successful()) {
                $json = $response->json();
                $text = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
                if (trim($text) !== '') {
                    return new LLMResult(
                        text: trim($text),
                        provider: 'gemini',
                        model: $model,
                        inputTokens: (int) ($json['usageMetadata']['promptTokenCount'] ?? 0),
                        outputTokens: (int) ($json['usageMetadata']['candidatesTokenCount'] ?? 0),
                        latencyMs: $latencyMs,
                        status: 'COMPLETED',
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GeminiLLMProvider fallback triggered', ['reason' => $e->getMessage()]);
        }

        return new LLMResult(
            text: $payload['fallback_text'],
            provider: 'gemini-grounded-fallback',
            model: $model,
            inputTokens: (int) ceil(strlen($payload['system_prompt'].$payload['user_prompt']) / 4),
            outputTokens: (int) ceil(strlen($payload['fallback_text']) / 4),
            latencyMs: (int) round((microtime(true) - $start) * 1000),
            status: 'FALLBACK',
        );
    }
}
