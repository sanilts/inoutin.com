<?php
declare(strict_types=1);

namespace App\Services;

/** Lead paragraph of an English Wikivoyage guide (CC BY-SA, shown with attribution) */
final class Wikivoyage
{
    public static function summary(string $title): ?string
    {
        $url = 'https://en.wikivoyage.org/api/rest_v1/page/summary/' . rawurlencode(str_replace(' ', '_', $title));
        $data = Http::json($url, [], 4);
        $text = trim((string) ($data['extract'] ?? ''));
        return $text === '' ? null : mb_substr($text, 0, 1200);
    }

    public static function pageUrl(string $title): string
    {
        return 'https://en.wikivoyage.org/wiki/' . rawurlencode(str_replace(' ', '_', $title));
    }
}
