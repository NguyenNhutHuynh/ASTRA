<?php

namespace App\Modules\Divination\Astrology\Knowledge;

use RuntimeException;

class AstrologyKnowledgeRepository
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

    public function signs(): array
    {
        return $this->load()['signs'];
    }

    public function planets(): array
    {
        return $this->load()['planets'];
    }

    public function houses(): array
    {
        return $this->load()['houses'];
    }

    public function aspects(): array
    {
        return $this->load()['aspects'];
    }

    private function load(): array
    {
        if ($this->dataset !== null) {
            return $this->dataset;
        }

        $path = database_path('data/divination/astrology_v1.json');
        if (! is_file($path)) {
            throw new RuntimeException("Astrology Knowledge Base file not found: {$path}");
        }

        $this->dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $this->dataset;
    }
}
