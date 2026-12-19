<?php

namespace App\Modules\AIOrchestrator\Services;

use App\Modules\Admin\Models\KbEntryVersion;
use App\Modules\Divination\Horoscope\Knowledge\ZodiacKnowledgeRepository;
use App\Modules\Divination\Numerology\Knowledge\NumerologyKnowledgeRepository;
use App\Modules\Divination\Tarot\Knowledge\TarotKnowledgeRepository;

/**
 * Grounded Knowledge Retriever (RAG) pulling strictly from PUBLISHED DB KB records
 * and versioned Stage 6 JSON Knowledge Bases.
 */
class KnowledgeRetriever
{
    public function __construct(
        private readonly TarotKnowledgeRepository $tarotKb,
        private readonly ZodiacKnowledgeRepository $zodiacKb,
        private readonly NumerologyKnowledgeRepository $numerologyKb,
    ) {}

    /**
     * Retrieve top-K relevant grounded snippets for a user query + locale.
     *
     * @return list<array{canonical_code:string, system_type:string, title:string, snippet:string, source_reference:string, data_version:string}>
     */
    public function retrieve(string $query, string $locale = 'vi', int $limit = 4): array
    {
        $lang = $locale === 'en' ? 'en' : 'vi';
        $tokens = array_values(array_filter(
            preg_split('/[\s,.;:?!]+/u', mb_strtolower($query)) ?: [],
            fn (string $t) => mb_strlen($t) >= 2
        ));

        $candidates = [];

        // 1. Query PUBLISHED KB entries from PostgreSQL/SQLite (SME Approved only!)
        $dbVersions = KbEntryVersion::with('entry')
            ->where('status', 'PUBLISHED')
            ->get();

        foreach ($dbVersions as $v) {
            $title = $v->title_i18n[$lang] ?? ($v->title_i18n['vi'] ?? '');
            $summary = $v->summary_i18n[$lang] ?? ($v->summary_i18n['vi'] ?? '');
            $score = $this->scoreText("{$title} {$summary} {$v->entry->canonical_code}", $tokens);

            $candidates[] = [
                'score' => $score + 1, // Slight boost for SME-approved DB records
                'canonical_code' => $v->entry->canonical_code,
                'system_type' => $v->entry->system_type,
                'title' => $title,
                'snippet' => $summary,
                'source_reference' => "ASTRA SME Knowledge Base ({$v->entry->school})",
                'data_version' => "db-v{$v->version_number}",
            ];
        }

        // 2. Scan Tarot & Zodiac versioned JSON KBs for keyword matches
        foreach ($this->tarotKb->allCards() as $card) {
            $title = $card['name_i18n'][$lang];
            $snippet = $card['meaning_upright'][$lang];
            $score = $this->scoreText("{$title} {$card['keywords_upright'][$lang]} {$snippet}", $tokens);
            if ($score > 0) {
                $candidates[] = [
                    'score' => $score,
                    'canonical_code' => $card['canonical_code'],
                    'system_type' => 'TAROT',
                    'title' => $title,
                    'snippet' => $snippet,
                    'source_reference' => $this->tarotKb->metadata()['references'][0],
                    'data_version' => $this->tarotKb->metadata()['version'],
                ];
            }
        }

        foreach ($this->zodiacKb->allSigns() as $sign) {
            $title = $sign['name_i18n'][$lang];
            $snippet = $sign['traits_i18n'][$lang];
            $score = $this->scoreText("{$title} {$sign['code']} {$snippet}", $tokens);
            if ($score > 0) {
                $candidates[] = [
                    'score' => $score,
                    'canonical_code' => 'ZODIAC_'.strtoupper($sign['code']),
                    'system_type' => 'HOROSCOPE',
                    'title' => $title,
                    'snippet' => $snippet,
                    'source_reference' => $this->zodiacKb->metadata()['references'][0],
                    'data_version' => $this->zodiacKb->metadata()['version'],
                ];
            }
        }

        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_map(function ($c) {
            unset($c['score']);

            return $c;
        }, array_slice($candidates, 0, $limit));
    }

    private function scoreText(string $haystack, array $tokens): int
    {
        if (count($tokens) === 0) {
            return 0;
        }
        $lower = mb_strtolower($haystack);
        $score = 0;
        foreach ($tokens as $tok) {
            if (str_contains($lower, $tok)) {
                $score++;
            }
        }

        return $score;
    }
}
