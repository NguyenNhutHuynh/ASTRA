<?php

namespace App\Modules\Divination\Tarot\Knowledge;

use RuntimeException;

class TarotKnowledgeRepository
{
    private ?array $dataset = null;

    public function metadata(): array
    {
        $data = $this->load();

        return [
            'system' => $data['system'],
            'school' => $data['school'],
            'version' => $data['version'],
            'references' => $data['references'],
            'card_count' => count($data['cards']),
            'spreads' => $data['spreads'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allCards(): array
    {
        return $this->load()['cards'];
    }

    public function findCard(string $canonicalCode): ?array
    {
        foreach ($this->allCards() as $card) {
            if ($card['canonical_code'] === $canonicalCode) {
                return $card;
            }
        }

        return null;
    }

    public function findSpread(string $spreadCode): ?array
    {
        return $this->load()['spreads'][$spreadCode] ?? null;
    }

    private function load(): array
    {
        if ($this->dataset !== null) {
            return $this->dataset;
        }

        $path = database_path('data/divination/tarot_rws_v1.json');
        if (! is_file($path)) {
            throw new RuntimeException("Tarot Knowledge Base file not found: {$path}");
        }

        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $this->dataset = $decoded;

        return $this->dataset;
    }
}
