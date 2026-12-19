<?php

namespace App\Modules\AIOrchestrator\Contracts;

interface LLMProviderPort
{
    /**
     * Generate a grounded reflective response from structured prompt payload.
     *
     * @param  array{system_prompt:string, user_prompt:string, fallback_text:string, temperature?:float}  $payload
     */
    public function generate(array $payload): LLMResult;
}
