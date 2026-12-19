<?php

namespace App\Modules\AIOrchestrator\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AIOrchestrator\Contracts\LLMProviderPort;
use App\Modules\AIOrchestrator\Models\AiConversation;
use App\Modules\AIOrchestrator\Models\AiMessage;
use App\Modules\AIOrchestrator\Models\AiUsageLog;
use App\Modules\AIOrchestrator\Services\GuardrailService;
use App\Modules\AIOrchestrator\Services\KnowledgeRetriever;
use App\Modules\AIOrchestrator\Services\PromptArchitecture;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiCompanionApiController extends Controller
{
    public function __construct(
        private readonly LLMProviderPort $llm,
        private readonly GuardrailService $guardrail,
        private readonly KnowledgeRetriever $retriever,
        private readonly PromptArchitecture $promptArchitecture,
    ) {}

    public function listConversations(Request $request): JsonResponse
    {
        $conversations = AiConversation::where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->paginate(15);

        return ApiResponse::success([
            'items' => $conversations->items(),
            'pagination' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    public function createConversation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'min:2', 'max:160'],
            'reading_id' => ['nullable', 'uuid', 'exists:readings,id'],
        ]);

        if (! empty($validated['reading_id'])) {
            $reading = Reading::find($validated['reading_id']);
            if ($reading && $reading->user_id !== $request->user()->id) {
                return ApiResponse::error('FORBIDDEN', 'Không thể gắn phiên đọc của người dùng khác.', 403);
            }
        }

        $conv = AiConversation::create([
            'user_id' => $request->user()->id,
            'reading_id' => $validated['reading_id'] ?? null,
            'title' => $validated['title'] ?? 'Phiên trò chuyện AI Companion',
            'locale' => app()->getLocale(),
        ]);

        return ApiResponse::success(['conversation' => $conv], 201);
    }

    public function showConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        if ($conversation->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền xem cuộc trò chuyện này.', 403);
        }

        $messages = $conversation->messages->map(fn (AiMessage $m) => [
            'id' => $m->id,
            'sender_role' => $m->sender_role,
            'content' => $m->content_enc,
            'citations' => $m->citations_json ?? [],
            'meta' => $m->meta_json,
            'created_at' => $m->created_at?->toIso8601String(),
        ]);

        return ApiResponse::success([
            'conversation' => $conversation->only(['id', 'title', 'reading_id', 'locale', 'created_at', 'updated_at']),
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, AiConversation $conversation): JsonResponse
    {
        if ($conversation->user_id !== $request->user()->id) {
            return ApiResponse::error('FORBIDDEN', 'Bạn không có quyền gửi tin nhắn vào cuộc trò chuyện này.', 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $user = $request->user();
        $locale = $conversation->locale ?: app()->getLocale();
        $userText = trim($validated['message']);

        // Persist user message (encrypted)
        AiMessage::create([
            'conversation_id' => $conversation->id,
            'sender_role' => 'USER',
            'content_enc' => $userText,
            'created_at' => now(),
        ]);

        // 1. Input Guardrail check
        $check = $this->guardrail->inspectInput($userText, $locale);
        if ($check['blocked']) {
            $guardMsg = AiMessage::create([
                'conversation_id' => $conversation->id,
                'sender_role' => 'GUARDRAIL',
                'content_enc' => $check['safe_response'],
                'meta_json' => ['guardrail_reason' => $check['reason']],
                'created_at' => now(),
            ]);

            AiUsageLog::create([
                'user_id' => $user->id,
                'feature' => 'COMPANION',
                'provider' => 'guardrail',
                'model_name' => 'policy-filter',
                'status' => 'GUARDRAIL_BLOCKED',
                'created_at' => now(),
            ]);

            return ApiResponse::success([
                'reply' => [
                    'id' => $guardMsg->id,
                    'sender_role' => 'GUARDRAIL',
                    'content' => $guardMsg->content_enc,
                    'guardrail_reason' => $check['reason'],
                    'citations' => [],
                    'disclaimer' => ReadingRecorder::disclaimer($locale),
                ],
            ]);
        }

        // 2. Gather deterministic computed context (strictly separated from AI prose)
        $computedContext = [];
        if ($conversation->reading) {
            $computedContext = [
                'reading_type' => $conversation->reading->reading_type,
                'school' => $conversation->reading->school,
                'data_version' => $conversation->reading->data_version,
                'computed_facts' => $conversation->reading->computed_facts_json,
            ];
        } elseif ($user->birthProfile) {
            $computedContext = [
                'profile_normalized_name' => $user->birthProfile->normalized_name,
                'birth_date' => $user->birthProfile->birth_date?->format('Y-m-d'),
                'birth_time_unknown' => $user->birthProfile->birth_time_unknown,
            ];
        }

        // 3. RAG retrieval from PUBLISHED Knowledge Base + versioned KBs
        $evidence = $this->retriever->retrieve($userText, $locale, 4);

        // 4. Sliding window of recent messages (max 6)
        $recentHistory = $conversation->messages()
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn (AiMessage $m) => ['role' => $m->sender_role, 'text' => $m->content_enc])
            ->values()
            ->all();

        $prompt = $this->promptArchitecture->buildCompanionPrompt(
            userMessage: $userText,
            computedContext: $computedContext,
            retrievedEvidence: $evidence,
            recentHistory: $recentHistory,
            locale: $locale,
            explanationLevel: $user->explanation_level ?? 'intermediate',
        );

        // 5. Call LLMProviderPort (Gemini API or Grounded Fallback)
        $llmResult = $this->llm->generate($prompt);

        // 6. Verify citations strictly against Evidence Bundle (anti-hallucination)
        $verifiedCitations = $this->guardrail->verifyCitations($evidence, $evidence);

        $aiMsg = AiMessage::create([
            'conversation_id' => $conversation->id,
            'sender_role' => 'AI',
            'content_enc' => $llmResult->text,
            'citations_json' => $verifiedCitations,
            'meta_json' => [
                'provider' => $llmResult->provider,
                'model' => $llmResult->model,
                'prompt_version' => $prompt['prompt_version'],
                'computed_context_attached' => ! empty($computedContext),
            ],
            'created_at' => now(),
        ]);

        $conversation->touch();

        AiUsageLog::create([
            'user_id' => $user->id,
            'feature' => 'COMPANION',
            'provider' => $llmResult->provider,
            'model_name' => $llmResult->model,
            'input_tokens' => $llmResult->inputTokens,
            'output_tokens' => $llmResult->outputTokens,
            'latency_ms' => $llmResult->latencyMs,
            'status' => $llmResult->status,
            'created_at' => now(),
        ]);

        return ApiResponse::success([
            'reply' => [
                'id' => $aiMsg->id,
                'sender_role' => 'AI',
                'content' => $aiMsg->content_enc,
                'computed_context' => $computedContext,
                'citations' => $verifiedCitations,
                'provider' => $llmResult->provider,
                'prompt_version' => $prompt['prompt_version'],
                'disclaimer' => ReadingRecorder::disclaimer($locale),
            ],
        ]);
    }
}
