<?php

namespace App\Modules\Divination\Horoscope\Knowledge;

use RuntimeException;

class ZodiacKnowledgeRepository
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
            'sign_count' => count($data['signs']),
        ];
    }

    public function allSigns(): array
    {
        return $this->load()['signs'];
    }

    public function findSign(string $code): ?array
    {
        $needle = strtolower(trim($code));
        foreach ($this->allSigns() as $sign) {
            if ($sign['code'] === $needle) {
                return $sign;
            }
        }

        return null;
    }

    public function reflectionThemes(): array
    {
        return $this->load()['reflection_themes'];
    }

    private function load(): array
    {
        if ($this->dataset !== null) {
            return $this->dataset;
        }

        $path = database_path('data/divination/zodiac_v1.json');
        if (! is_file($path)) {
            throw new RuntimeException("Zodiac Knowledge Base file not found: {$path}");
        }

        $this->dataset = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return $this->dataset;
    }
}
