<?php

namespace App\Modules\AIOrchestrator\Contracts;

final readonly class LLMResult
{
    public function __construct(
        public string $text,
        public string $provider,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $latencyMs,
        public string $status = 'COMPLETED', // COMPLETED | FALLBACK
    ) {}
}
