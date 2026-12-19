<?php

namespace App\Modules\Divination\Tarot\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Divination\Shared\Services\ReadingRecorder;
use App\Modules\Divination\Tarot\Engines\TarotDrawEngine;
use App\Modules\Divination\Tarot\Engines\TarotInterpretationEngine;
use App\Modules\Divination\Tarot\Knowledge\TarotKnowledgeRepository;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TarotApiController extends Controller
{
    public function __construct(
        private readonly TarotKnowledgeRepository $knowledge,
        private readonly TarotDrawEngine $drawEngine,
        private readonly TarotInterpretationEngine $interpretationEngine,
        private readonly ReadingRecorder $recorder,
    ) {}

    public function deck(): JsonResponse
    {
        $payload = Cache::remember('astra:tarot:deck:v1', now()->addHours(24), fn () => [
            'metadata' => $this->knowledge->metadata(),
            'cards' => $this->knowledge->allCards(),
        ]);

        return ApiResponse::success($payload);
    }

    public function draw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['sometimes', 'string', 'in:spread,question,topic'],
            'topic' => ['nullable', 'string', 'in:love,finance,health,career,general'],
            'spread_code' => ['sometimes', 'string', 'in:single,three_card_time,three_card_action,five_card_clarity'],
            'selected_cards' => ['nullable', 'array', 'min:3', 'max:7'],
            'selected_cards.*' => ['string', 'max:40'],
            'allow_reversed' => ['sometimes', 'boolean'],
            'question' => ['nullable', 'string', 'max:400'],
        ]);

        $mode = $validated['mode'] ?? (! empty($validated['selected_cards']) ? 'question' : 'spread');
        $topic = $validated['topic'] ?? null;
        $allowReversed = (bool) ($validated['allow_reversed'] ?? true);
        $question = isset($validated['question']) ? trim($validated['question']) : null;
        $locale = app()->getLocale();

        if (! empty($validated['selected_cards'])) {
            $computed = $this->drawEngine->resolveSelection(
                selectedCodes: $validated['selected_cards'],
                allowReversed: $allowReversed,
                mode: $mode,
                topic: $topic,
            );
        } else {
            $spreadCode = $validated['spread_code'] ?? 'three_card_action';
            $computed = $this->drawEngine->draw($spreadCode, $allowReversed);
        }

        $interpreted = $this->interpretationEngine->interpret($computed, $question, $locale);

        $reading = $this->recorder->record(
            user: $request->user(),
            readingType: 'TAROT',
            school: $computed['school'],
            dataVersion: $computed['data_version'],
            locale: $locale,
            inputSnapshot: [
                'mode' => $mode,
                'topic' => $topic,
                'spread_code' => $computed['spread_code'],
                'selected_cards' => $validated['selected_cards'] ?? null,
                'allow_reversed' => $allowReversed,
                'question' => $question,
            ],
            computedFacts: $computed,
            interpretation: $interpreted['interpretation'],
            citations: $interpreted['citations'],
            request: $request,
        );

        return ApiResponse::success([
            'reading_id' => $reading->id,
            'school' => $reading->school,
            'data_version' => $reading->data_version,
            'computed' => $computed,
            'interpretation' => $interpreted['interpretation'],
            'citations' => $interpreted['citations'],
        ], 201);
    }

    public function history(Request $request): JsonResponse
    {
        $readings = Reading::where('user_id', $request->user()->id)
            ->where('reading_type', 'TAROT')
            ->with('citations')
            ->orderByDesc('created_at')
            ->paginate(15);

        return ApiResponse::success([
            'items' => $readings->items(),
            'pagination' => [
                'current_page' => $readings->currentPage(),
                'last_page' => $readings->lastPage(),
                'total' => $readings->total(),
            ],
        ]);
    }
}
