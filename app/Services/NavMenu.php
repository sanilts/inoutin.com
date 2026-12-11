<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Photo picks for the site header menu and the footer.
 * Built from the database at most once every few hours and kept in a small
 * JSON file, so normal page views do not pay for the queries.
 */
final class NavMenu
{
    private const TTL = 21600; // 6 hours

    /** @return array{places: array<int, array>, countries: array<int, array>, built: int} */
    public static function data(): array
    {
        static $memo = null;
        if ($memo !== null) {
            return $memo;
        }
        $file = BASE_PATH . '/storage/cache/nav-menu-v3.json';
        $raw = is_file($file) ? @file_get_contents($file) : false;
        $data = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($data) && (int) ($data['built'] ?? 0) > time() - self::TTL) {
            return $memo = $data;
        }
        try {
            $data = self::build();
        } catch (\Throwable $e) {
            // keep showing the last good copy if the database is busy
            return $memo = is_array($data) ? $data : ['places' => [], 'countries' => [], 'built' => 0];
        }
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false) {
            @rename($tmp, $file);
        }
        return $memo = $data;
    }

    /** Drop the cached copy (after an import or a photo change). */
    public static function forget(): void
    {
        @unlink(BASE_PATH . '/storage/cache/nav-menu-v3.json');
    }

    private static function build(): array
    {
        // the best known places that have a credited photo, at most two per country
        // (skipping maps, flags and satellite pictures: they look wrong as a travel photo)
        $rows = DB::run(
            'SELECT d.id, d.name, d.slug, d.description, c.name AS country, c.slug AS country_slug
               FROM destinations d JOIN countries c ON c.id = d.country_id
              WHERE d.image_file IS NOT NULL AND d.image_license IS NOT NULL
                AND d.image_file NOT REGEXP \'map|locator|location|flag|marble|satellite|orthographic|globe|[.]svg$\'
              ORDER BY d.sitelinks DESC, d.id LIMIT 160'
        )->fetchAll();
        $places = [];
        $per = [];
        foreach ($rows as $r) {
            $k = $r['country_slug'];
            if (($per[$k] ?? 0) >= 2) {
                continue;
            }
            $per[$k] = ($per[$k] ?? 0) + 1;
            $places[] = [
                'name' => $r['name'],
                'country' => $r['country'],
                'url' => '/destinations/' . $k . '/' . $r['slug'],
                'img' => '/media/d/' . (int) $r['id'],
            ];
            if (count($places) >= 12) {
                break;
            }
        }
        // countries with the most places, each with the photo of its top place
        $countries = [];
        foreach (DB::run(
            'SELECT c.name, c.slug, c.dest_count,
               (SELECT d.id FROM destinations d WHERE d.country_id = c.id AND d.image_file IS NOT NULL AND d.image_license IS NOT NULL
                 ORDER BY d.rank_in_country LIMIT 1) AS cover_id
               FROM countries c WHERE c.dest_count > 0 ORDER BY c.dest_count DESC, c.name LIMIT 10'
        )->fetchAll() as $c) {
            $countries[] = [
                'name' => $c['name'],
                'url' => '/destinations/' . $c['slug'],
                'count' => (int) $c['dest_count'],
                'img' => $c['cover_id'] ? '/media/d/' . (int) $c['cover_id'] : null,
            ];
        }
        // the best known countries (most Wikipedia languages), for the footer
        $popular = [];
        foreach (DB::run(
            'SELECT c.name, c.slug,
               (SELECT d.id FROM destinations d WHERE d.country_id = c.id AND d.image_file IS NOT NULL AND d.image_license IS NOT NULL
                  AND d.image_file NOT REGEXP \'map|locator|location|flag|marble|satellite|orthographic|globe|[.]svg$\'
                 ORDER BY d.rank_in_country LIMIT 1) AS cover_id
               FROM countries c WHERE c.dest_count > 0 ORDER BY c.sitelinks DESC, c.name LIMIT 8'
        )->fetchAll() as $c) {
            $popular[] = ['name' => $c['name'], 'url' => '/destinations/' . $c['slug'], 'img' => $c['cover_id'] ? '/media/d/' . (int) $c['cover_id'] : null];
        }
        return ['places' => $places, 'countries' => $countries, 'popular' => $popular, 'built' => time()];
    }
}
