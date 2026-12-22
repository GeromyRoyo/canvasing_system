<?php

namespace App\Support;

class ProductModelName
{
    /**
     * Generate a readable, deterministic model/SKU code for a supplier
     * product from its brand, size/specification, and item name.
     * Used so every catalog item in every category has a model value.
     *
     * Examples: CAN-A4-APA, WIL-500ML-BW, PS-A4-BP, PHI-9W-LB
     */
    public static function generate(string $name, ?string $category, ?string $brand, ?string $specifications = null): string
    {
        $brandCode = self::brandCode($brand, $category);
        $sizeCode = self::sizeCode($name, $specifications, $category);
        $itemCode = self::itemCode($name);

        return $brandCode.'-'.$sizeCode.'-'.$itemCode;
    }

    private static function brandCode(?string $brand, ?string $category): string
    {
        $words = self::words((string) $brand);

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        }

        if (count($words) === 1) {
            $compact = preg_replace('/[^A-Za-z0-9]/', '', $words[0]) ?? $words[0];

            return strtoupper(substr($compact, 0, 3));
        }

        $categoryWords = self::words((string) $category);

        if ($categoryWords !== []) {
            $code = '';

            foreach (array_slice($categoryWords, 0, 2) as $word) {
                $code .= substr($word, 0, 1);
            }

            return strtoupper($code);
        }

        return 'GEN';
    }

    private static function sizeCode(string $name, ?string $specifications, ?string $category): string
    {
        $text = trim($name.' '.(string) $specifications);

        if (preg_match('/\b(A4|A3|A5|A6|LEGAL|LONG|SHORT)\b/i', $text, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('/(\d+(?:\.\d+)?)\s*(ml|kg|gsm|gb|tb|dpi|hz|mah|oz|mm|cm|inch|ft|in|g|l|w|m|v)\b/i', $text, $m)) {
            return strtoupper(preg_replace('/\s+/', '', $m[1].$m[2]) ?? $m[1].$m[2]);
        }

        if (preg_match('/(\d+)s\b/i', $name, $m)) {
            return $m[1].'S';
        }

        if (preg_match('/\b(\d+)\b/', $text, $m)) {
            return $m[1];
        }

        $categoryWords = self::words((string) $category);

        return $categoryWords !== []
            ? strtoupper(substr($categoryWords[0], 0, 2))
            : 'STD';
    }

    private static function itemCode(string $name): string
    {
        $stopWords = ['with', 'and', 'for', 'the', 'of'];

        $words = collect(self::words($name))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && preg_match('/^[A-Za-z]+$/', $word) && ! in_array(mb_strtolower($word), $stopWords, true))
            ->take(3)
            ->values();

        if ($words->isEmpty()) {
            return 'GEN';
        }

        return strtoupper($words->map(fn (string $word) => substr($word, 0, 1))->implode(''));
    }

    /**
     * @return array<int, string>
     */
    private static function words(string $value): array
    {
        return collect(preg_split('/[^A-Za-z0-9]+/', $value) ?: [])
            ->map(fn ($word) => trim((string) $word))
            ->filter(fn (string $word) => mb_strlen($word) >= 2)
            ->values()
            ->all();
    }
}
