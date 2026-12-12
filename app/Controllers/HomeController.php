<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;

final class HomeController
{
    public function index(): void
    {
        $base = \App\Services\Seo::base();
        try {
            $reviews = \App\Repos\Reviews::latest(3);
        } catch (\Throwable $e) {
            $reviews = [];
        }
        // places in the visitor's own country first, like TripAdvisor
        $local = null;
        $cc = \App\Services\Locale::country();
        $country = null;
        try {
            if ($cc !== null) {
                $country = DB::run('SELECT id, name, slug, dest_count FROM countries WHERE iso2 = ? AND dest_count > 0 LIMIT 1', [$cc])->fetch() ?: null;
            }
            if ($country) {
                $rows = array_values(array_filter(\App\Repos\Places::destinations((int) $country['id']), static fn($d) => $d['image_file']));
                $local = ['country' => $country, 'places' => array_slice($rows, 0, 10)];
            }
            // things to do by type and a top 10: the visitor's country, else the country with the most to do
            $tc = $country ?: (DB::run('SELECT c.id, c.name, c.slug, c.dest_count FROM countries c JOIN attractions a ON a.country_id = c.id GROUP BY c.id ORDER BY COUNT(*) DESC LIMIT 1')->fetch() ?: null);
            $thingsCountry = $tc ? [
                'country' => $tc,
                'counts' => \App\Repos\Things::categoryCounts('country', (int) $tc['id']),
                // best known sights first (World Heritage, then the most Wikipedia languages), those with a photo ahead
                'top' => DB::run(
                    "SELECT a.id, a.name, a.slug, a.category, a.heritage, IF(a.image_license IS NULL, NULL, a.image_file) AS image_file, d.name AS dest_name
                       FROM attractions a LEFT JOIN destinations d ON d.id = a.destination_id
                      WHERE a.country_id = ?
                      ORDER BY (a.image_file IS NOT NULL AND a.image_license IS NOT NULL) DESC, a.heritage DESC, a.sitelinks DESC, a.id
                      LIMIT 10",
                    [(int) $tc['id']]
                )->fetchAll(),
            ] : null;
            // tours for the best known place there that Viator covers
            $tourDest = $tc && \App\Services\Viator::visible()
                ? (DB::run('SELECT id, name FROM destinations WHERE country_id = ? AND viator_id IS NOT NULL ORDER BY rank_in_country, sitelinks DESC LIMIT 1', [(int) $tc['id']])->fetch() ?: null)
                : null;
        } catch (\Throwable $e) {
            error_log('home: ' . $e->getMessage());
            $thingsCountry = null;
            $tourDest = null;
        }
        View::render('home', [
            'local'       => $local,
            'thingsCountry' => $thingsCountry,
            'tourDest'    => $tourDest,
            'title'       => 'inoutin: plan trips that fit your time, budget and mood',
            'description' => 'Free AI trip planner for day outings and longer holidays: destinations, things to do, real travel times, tours and traveller reviews.',
            'robots'      => \App\Services\Seo::robots(),
            'menu'        => \App\Services\NavMenu::data(),
            'reviews'     => $reviews,
            'jsonld'      => [[
                '@type' => 'WebSite', '@id' => $base . '/#website', 'name' => 'inoutin', 'url' => $base . '/',
                'potentialAction' => ['@type' => 'SearchAction', 'target' => $base . '/search?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
            ]],
        ]);
    }

    /** Uptime / deploy check: GET /health */
    public function health(): void
    {
        $db = 'down';
        try {
            DB::pdo()->query('SELECT 1');
            $db = 'up';
        } catch (\Throwable $e) {
            error_log('health: ' . $e->getMessage());
        }
        $rev = trim((string) @file_get_contents(BASE_PATH . '/REVISION')) ?: 'dev';
        View::json(['app' => 'inoutin', 'status' => $db === 'up' ? 'ok' : 'degraded', 'db' => $db, 'revision' => $rev], $db === 'up' ? 200 : 503);
    }
}
