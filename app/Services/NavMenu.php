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
    private const EMPTY = ['places' => [], 'countries' => [], 'popular' => [], 'things' => [], 'totals' => ['countries' => 0, 'destinations' => 0, 'things' => 0], 'all' => [], 'built' => 0];

    /** @return array{places: array<int, array>, countries: array<int, array>, built: int} */
    public static function data(): array
    {
        static $memo = null;
        if ($memo !== null) {
            return $memo;
        }
        $file = BASE_PATH . '/storage/cache/nav-menu-v6.json';
        $raw = is_file($file) ? @file_get_contents($file) : false;
        $data = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($data) && (int) ($data['built'] ?? 0) > time() - self::TTL) {
            return $memo = $data;
        }
        try {
            $data = self::build();
        } catch (\Throwable $e) {
            // keep showing the last good copy if the database is busy
            return $memo = is_array($data) ? $data + self::EMPTY : self::EMPTY;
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
        @unlink(BASE_PATH . '/storage/cache/nav-menu-v6.json');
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
                'desc' => $r['description'] ? mb_strimwidth(ucfirst((string) $r['description']), 0, 44, '…') : null,
                'url' => '/destinations/' . $k . '/' . $r['slug'],
                'img' => '/media/d/' . (int) $r['id'],
            ];
            if (count($places) >= 16) {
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
        // the best known sights with a credited photo, at most one per destination
        $things = [];
        $seen = [];
        foreach (DB::run(
            'SELECT a.id, a.name, a.slug, a.category, a.heritage, a.destination_id, d.name AS dest_name, c.name AS country, c.slug AS country_slug
               FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
              WHERE a.image_file IS NOT NULL AND a.image_license IS NOT NULL
                AND a.image_file NOT REGEXP \'map|locator|location|flag|marble|satellite|orthographic|globe|[.]svg$\'
              ORDER BY a.heritage DESC, a.sitelinks DESC, a.id LIMIT 80'
        )->fetchAll() as $t) {
            $k = (int) ($t['destination_id'] ?: -$t['id']);
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $things[] = [
                'name' => $t['name'],
                'where' => trim(($t['dest_name'] ? $t['dest_name'] . ', ' : '') . $t['country'], ', '),
                'url' => '/things-to-do/' . $t['country_slug'] . '/' . $t['slug'],
                'img' => '/media/a/' . (int) $t['id'],
                'heritage' => (int) $t['heritage'] === 1,
                'cat' => \App\Repos\Things::CATEGORIES[$t['category']] ?? '',
            ];
            if (count($things) >= 13) {
                break;
            }
        }
        $tot = DB::run('SELECT (SELECT COUNT(*) FROM countries WHERE dest_count > 0) AS countries, (SELECT COUNT(*) FROM destinations) AS destinations, (SELECT COUNT(*) FROM attractions) AS things')->fetch() ?: [];
        $totals = ['countries' => (int) ($tot['countries'] ?? 0), 'destinations' => (int) ($tot['destinations'] ?? 0), 'things' => (int) ($tot['things'] ?? 0)];
        // every country, for the country picker at the bottom of the page
        $all = [];
        foreach (DB::run("SELECT iso2, name FROM countries WHERE iso2 REGEXP '^[A-Z]{2}$' ORDER BY name")->fetchAll() as $c) {
            $all[$c['iso2']] = $c['name'];
        }
        return ['places' => $places, 'countries' => $countries, 'popular' => $popular, 'things' => $things, 'totals' => $totals, 'all' => $all, 'built' => time()];
    }
}
