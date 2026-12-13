<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;

/** GET /search?q= : countries, destinations and things to do by name */
final class SearchController
{
    public function index(): void
    {
        $q = trim(preg_replace('/\s+/', ' ', mb_substr((string) ($_GET['q'] ?? ''), 0, 80)));
        $countries = $places = $things = [];
        if (mb_strlen($q) >= 2 && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            \App\Services\Stats::event('search', mb_strtolower($q), '/search');
        }
        if (mb_strlen($q) >= 2) {
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $starts = $like . '%';
            $word = '% ' . $like . '%';
            $countries = DB::run('SELECT name, slug, dest_count, attr_count FROM countries WHERE name LIKE ? OR name LIKE ? ORDER BY (name LIKE ?) DESC, dest_count DESC LIMIT 4',
                [$starts, $word, $starts])->fetchAll();
            $places = DB::run("SELECT d.*, IF(d.image_license IS NULL, NULL, d.image_file) AS image_file, c.slug AS country_slug, c.name AS country_name
                               FROM destinations d JOIN countries c ON c.id = d.country_id
                               WHERE d.name LIKE ? OR d.name LIKE ?
                               ORDER BY (d.name = ?) DESC, (d.name LIKE ?) DESC, d.sitelinks DESC LIMIT 12", [$starts, $word, $q, $starts])->fetchAll();
            $things = DB::run("SELECT a.*, IF(a.image_license IS NULL, NULL, a.image_file) AS image_file, c.slug AS country_slug, d.name AS dest_name
                               FROM attractions a JOIN countries c ON c.id = a.country_id LEFT JOIN destinations d ON d.id = a.destination_id
                               WHERE a.name LIKE ? OR a.name LIKE ? OR d.name = ?
                               ORDER BY (a.name LIKE ?) DESC, (a.name LIKE ? OR a.name LIKE ?) DESC, a.sitelinks * (5 + a.heritage) DESC LIMIT 24",
                [$starts, $word, $q, $starts, $starts, $word])->fetchAll();
        }
        header('X-Robots-Tag: noindex');
        View::render('search', [
            'title' => ($q !== '' ? "{$q}: search" : 'Search') . ' | inoutin',
            'description' => 'Search destinations and things to do on inoutin.',
            'robots' => 'noindex',
            'q' => $q,
            'countries' => $countries,
            'places' => $places,
            'things' => $things,
        ]);
    }
}
