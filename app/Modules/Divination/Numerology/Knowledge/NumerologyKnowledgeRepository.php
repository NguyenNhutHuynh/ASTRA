<?php

namespace App\Modules\Divination\Numerology\Knowledge;

use RuntimeException;

class NumerologyKnowledgeRepository
{
    private ?array $dataset = null;

    public function metadata(): array
    {
        $d = $this->load();

        return [
            'system' => $d['system'],
            'school' => $d['school'],
            'version' => $d['version'],
            'references' => $d['references'],
        ];
    }

    public function letterMap(): array
    {
        return $this->load()['letter_map'];
    }

    public function numberMeaning(int $number): array
    {
        $numbers = $this->load()['numbers'];

        return $numbers[(string) $number] ?? $numbers[(string) ($number % 9 ?: 9)];
    }

    private function load(): array
    {
        if ($this->dataset !== null) {
            return $this->dataset;
        }

        $path = database_path('data/divination/numerology_pythagoras_v1.json');
        if (! is_file($path)) {
            throw new RuntimeException("Numerology Knowledge Base file not found: {$path}");
        }

        $this->dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $this->dataset;
    }
}
