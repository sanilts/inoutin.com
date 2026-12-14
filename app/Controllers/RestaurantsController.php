<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repos\Places;
use App\Repos\Restaurants;
use App\Repos\Reviews;
use App\Repos\Things;
use App\Services\Commons;
use App\Services\Seo;

final class RestaurantsController
{
    /** GET /destinations/{country}/{place}/restaurants */
    public function place(string $country, string $place): void
    {
        $c = Places::country($country);
        $d = $c ? Places::destination((int) $c['id'], $place) : null;
        if (!$d) {
            $this->notFound();
            return;
        }
        $cuisines = Restaurants::cuisines((int) $d['id'], 14);
        $diets = Restaurants::diets((int) $d['id']);
        $f = [
            'cuisine' => isset($cuisines[$_GET['cuisine'] ?? '']) ? (string) $_GET['cuisine'] : null,
            'diet'    => isset($diets[$_GET['diet'] ?? '']) ? (string) $_GET['diet'] : null,
            'kind'    => in_array($_GET['kind'] ?? '', ['restaurant', 'cafe'], true) ? (string) $_GET['kind'] : null,
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total, $around] = Restaurants::forDest($d, $f, $page);
        $base = "/destinations/{$c['slug']}/{$d['slug']}/restaurants";
        $filtered = array_filter($f) !== [];
        View::render('restaurants/list', [
            'title'       => ($around ? 'Restaurants around ' : 'Restaurants in ') . "{$d['name']}, {$c['name']} | inoutin",
            'description' => "Where to eat " . ($around ? 'around ' : 'in ') . "{$d['name']}: " . ($total ?: 'the best') . ' restaurants and cafes with cuisine, opening hours, map and traveller reviews.',
            'around'      => $around,
            // filtered views are useful to visitors but are not separate pages for search engines
            'robots'      => $filtered ? 'noindex, follow' : Seo::robots(),
            'jsonld'      => Seo::listing(
                [['Destinations', '/destinations'], [$c['name'], "/destinations/{$c['slug']}"], [$d['name'], "/destinations/{$c['slug']}/{$d['slug']}"], ['Restaurants', null]],
                array_map(static fn($r) => [$r['name'], "/restaurants/{$c['slug']}/{$r['slug']}"], $rows)
            ),
            'ogImage'     => ($first = array_values(array_filter($rows, static fn($r) => $r['image_file']))[0] ?? null) ? '/media/r/' . (int) $first['id'] : ($d['image_file'] ? '/media/d/' . (int) $d['id'] : null),
            'country'     => $c,
            'place'       => $d,
            'base'        => $base,
            'f'           => $f,
            'cuisines'    => $cuisines,
            'diets'       => $diets,
            'rows'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'pages'       => (int) max(1, ceil($total / Restaurants::PER_PAGE)),
        ]);
    }

    /** GET /restaurants/{country}/{slug} */
    public function show(string $country, string $slug): void
    {
        $c = Places::country($country);
        $r = $c ? Restaurants::find((int) $c['id'], $slug) : null;
        if (!$r) {
            $this->notFound();
            return;
        }
        $where = $r['dest_name'] ? "{$r['dest_name']}, {$c['name']}" : $c['name'];
        $cuisine = Restaurants::cuisineLabel($r['cuisine']);
        $sort = isset(Reviews::SORTS[$_GET['sort'] ?? '']) ? (string) $_GET['sort'] : 'newest';
        $rpage = max(1, (int) ($_GET['rpage'] ?? 1));
        [$reviews, $rtotal] = Reviews::forSubject('restaurant', (int) $r['id'], $sort, $rpage, Auth::id());
        $what = $r['kind'] === 'cafe' ? 'Cafe' : 'Restaurant';
        View::render('restaurants/show', [
            'title'       => "{$r['name']}, {$where} | inoutin",
            'description' => trim(($cuisine ? "{$cuisine} " . strtolower($what) : $what) . " in {$where}. "
                . ($r['opening_hours'] ? 'Opening hours, ' : '') . 'address, map' . ((int) $r['rating_count'] ? ' and ' . (int) $r['rating_count'] . ' traveller reviews.' : ' and traveller reviews.')),
            'robots'      => Seo::robots(),
            'jsonld'      => Seo::restaurant($c, $r),
            'ogImage'     => $r['image_file'] ? '/media/r/' . (int) $r['id'] : ($r['dest_id'] ? '/media/d/' . (int) $r['dest_id'] : null),
            'country'     => $c,
            'r'           => $r,
            'bookers'     => Restaurants::bookers((int) $r['id']),
            'nearbyFood'  => Restaurants::nearby($r),
            'nearbyThings' => Things::nearby(['lat' => $r['lat'], 'lon' => $r['lon'], 'country_id' => $r['country_id'], 'id' => 0], 4, 3),
            'reviews'     => $reviews,
            'rtotal'      => $rtotal,
            'rpage'       => $rpage,
            'sort'        => $sort,
            'dist'        => Reviews::distribution('restaurant', (int) $r['id']),
            'mine'        => Auth::id() ? Reviews::mine((int) Auth::id(), 'restaurant', (int) $r['id']) : null,
        ]);
    }

    /** GET /media/r/{id} : restaurant photo, cached on our server */
    public function media(string $id): void
    {
        $r = ctype_digit($id) ? Restaurants::byId((int) $id) : null;
        if (!$r || !$r['image_file']) {
            http_response_code(404);
            header('Cache-Control: public, max-age=3600');
            return;
        }
        Commons::serve((int) $r['id'], (string) $r['image_file'], 'r');
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
