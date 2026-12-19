<?php

namespace App\Modules\Shared\Support;

use Normalizer;

final class VietnameseNameNormalizer
{
    /**
     * Normalize Vietnamese full name to uppercase ASCII A-Z (space-separated)
     * for deterministic Pythagoras Numerology & profile consistency.
     */
    public static function normalize(string $rawName): string
    {
        $trimmed = trim($rawName);
        if ($trimmed === '') {
            return '';
        }

        // Replace Vietnamese D-stroke before NFD decomposition
        $replaced = str_replace(['Đ', 'đ'], ['D', 'd'], $trimmed);

        if (class_exists(Normalizer::class)) {
            $decomposed = Normalizer::normalize($replaced, Normalizer::FORM_D);
            if ($decomposed !== false) {
                $replaced = preg_replace('/\p{Mn}/u', '', $decomposed) ?? $replaced;
            }
        }

        $asciiOnly = preg_replace('/[^A-Za-z\s]/', '', $replaced) ?? '';
        $collapsed = preg_replace('/\s+/', ' ', trim($asciiOnly)) ?? '';

        return strtoupper($collapsed);
    }
}
