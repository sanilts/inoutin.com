<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;
use App\Repos\Places;
use App\Repos\Things;
use App\Services\Commons;
use App\Services\Wikivoyage;

final class DestinationsController
{
    /** GET /destinations */
    public function index(): void
    {
        $totals = Places::totals();
        View::render('destinations/index', [
            'title'       => 'Tourist destinations by country | inoutin',
            'description' => 'Browse the most popular tourist destinations in every country, with photos and travel guides.',
            'robots'      => \App\Services\Seo::robots(),
            'groups'      => Places::countriesByContinent(),
            'totals'      => $totals,
        ]);
    }

    /** GET /destinations/{country} */
    public function country(string $country): void
    {
        $c = Places::country($country);
        if (!$c) {
            $this->notFound();
            return;
        }
        $type = isset($_GET['type']) && isset(Places::CATEGORIES[$_GET['type']]) ? (string) $_GET['type'] : null;
        $places = Places::destinations((int) $c['id'], $type);
        $cover = null;
        foreach ($places as $pl) {
            if ($pl['image_file']) {
                $cover = '/media/d/' . (int) $pl['id'];
                break;
            }
        }
        View::render('destinations/country', [
            'jsonld'      => \App\Services\Seo::listing(
                [['Destinations', '/destinations'], [$c['name'], null]],
                array_map(static fn($pl) => [$pl['name'], "/destinations/{$c['slug']}/{$pl['slug']}"], $places)
            ),
            'ogImage'     => $cover,
            'title'       => "Top places to visit in {$c['name']} | inoutin",
            'description' => "The most popular tourist destinations in {$c['name']}: cities, nature, beaches and sights, with photos and travel guides.",
            'robots'      => \App\Services\Seo::robots(),
            'country'     => $c,
            'type'        => $type,
            'counts'      => Places::categoryCounts((int) $c['id']),
            'places'      => $places,
            'things'      => $type === null ? Things::list('country', (int) $c['id'], null, 1, 8)[0] : [],
        ]);
    }

    /** GET /destinations/{country}/{place} */
    public function show(string $country, string $place): void
    {
        $c = Places::country($country);
        $d = $c ? Places::destination((int) $c['id'], $place) : null;
        if (!$d) {
            $this->notFound();
            return;
        }
        if ($d['summary_fetched_at'] === null && $d['wikivoyage_title']) {
            $text = Wikivoyage::summary($d['wikivoyage_title']);
            if ($text !== false) {
                $d['summary'] = $text;
                DB::run('UPDATE destinations SET summary = ?, summary_fetched_at = UTC_TIMESTAMP() WHERE id = ?', [$text, $d['id']]);
            }
        }
        $sort = isset(\App\Repos\Reviews::SORTS[$_GET['sort'] ?? '']) ? (string) $_GET['sort'] : 'newest';
        $rpage = max(1, (int) ($_GET['rpage'] ?? 1));
        [$reviews, $rtotal] = \App\Repos\Reviews::forSubject('destination', (int) $d['id'], $sort, $rpage, \App\Core\Auth::id());
        View::render('destinations/show', [
            'reviews'     => $reviews,
            'rtotal'      => $rtotal,
            'rpage'       => $rpage,
            'sort'        => $sort,
            'dist'        => \App\Repos\Reviews::distribution('destination', (int) $d['id']),
            'mine'        => \App\Core\Auth::id() ? \App\Repos\Reviews::mine((int) \App\Core\Auth::id(), 'destination', (int) $d['id']) : null,
            'title'       => "{$d['name']}, {$c['name']} | inoutin",
            'description' => $d['description'] ? ucfirst($d['description']) . '. Plan a trip to ' . $d['name'] . ' with inoutin.' : "Plan a trip to {$d['name']}, {$c['name']}.",
            'robots'      => \App\Services\Seo::robots(),
            'jsonld'      => \App\Services\Seo::destination($c, $d, (int) $d['rating_count'], $d['rating_avg'] !== null ? (float) $d['rating_avg'] : null),
            'ogImage'     => $d['image_file'] ? '/media/d/' . (int) $d['id'] : null,
            'country'     => $c,
            'place'       => $d,
            'nearby'      => Places::nearby($d),
            'things'      => Things::list('destination', (int) $d['id'], null, 1, 12)[0],
            'blogPosts'   => \App\Repos\Posts::forDestination((int) $d['id'], 3),
            ...(static function () use ($d) {
                [$food, $foodTotal, $foodAround] = \App\Repos\Restaurants::forDest($d, [], 1, 8);
                return ['food' => $food, 'foodTotal' => $foodTotal, 'foodAround' => $foodAround];
            })(),
            'photos'      => Places::photos($d, $c['slug']),
            'counts'      => Things::categoryCounts('destination', (int) $d['id']),
        ]);
    }

    /** GET /media/d/{id} : destination photo, cached on our server */
    public function media(string $id): void
    {
        $d = ctype_digit($id) ? Places::byId((int) $id) : null;
        if (!$d || !$d['image_file']) {
            http_response_code(404);
            header('Cache-Control: public, max-age=3600');
            return;
        }
        Commons::serve((int) $d['id'], (string) $d['image_file'], 'd');
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
