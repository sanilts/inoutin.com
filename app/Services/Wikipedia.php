<?php
declare(strict_types=1);

namespace App\Services;

/** Lead paragraph of an English Wikipedia article (CC BY-SA, shown with attribution) */
final class Wikipedia
{
    /** @return string|null|false  text, null if there is none, false if the site could not be reached (try again later) */
    public static function summary(string $title): string|null|false
    {
        $url = 'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode(str_replace(' ', '_', $title));
        [$code, $body] = Http::get($url, ['Accept: application/json'], 4);
        if ($code !== 200) {
            return $code === 404 ? null : false;
        }
        $data = json_decode($body, true);
        if (($data['type'] ?? '') === 'disambiguation') {
            return null;
        }
        $text = trim((string) ($data['extract'] ?? ''));
        return $text === '' ? null : mb_substr($text, 0, 1400);
    }

    public static function pageUrl(string $title): string
    {
        return 'https://en.wikipedia.org/wiki/' . rawurlencode(str_replace(' ', '_', $title));
    }
}
