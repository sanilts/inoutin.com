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
        if ($cc !== null) {
            try {
                $c = DB::run('SELECT id, name, slug, dest_count FROM countries WHERE iso2 = ? AND dest_count > 0 LIMIT 1', [$cc])->fetch();
                if ($c) {
                    $rows = array_values(array_filter(\App\Repos\Places::destinations((int) $c['id']), static fn($d) => $d['image_file']));
                    $local = ['country' => $c, 'places' => array_slice($rows, 0, 8)];
                }
            } catch (\Throwable $e) {
                $local = null;
            }
        }
        View::render('home', [
            'local'       => $local,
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
