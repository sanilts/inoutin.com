<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;
use App\Repos\Places;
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
            'robots'      => 'noindex',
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
        View::render('destinations/country', [
            'title'       => "Top places to visit in {$c['name']} | inoutin",
            'description' => "The most popular tourist destinations in {$c['name']}: cities, nature, beaches and sights, with photos and travel guides.",
            'robots'      => 'noindex',
            'country'     => $c,
            'type'        => $type,
            'counts'      => Places::categoryCounts((int) $c['id']),
            'places'      => Places::destinations((int) $c['id'], $type),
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
            $d['summary'] = Wikivoyage::summary($d['wikivoyage_title']);
            DB::run('UPDATE destinations SET summary = ?, summary_fetched_at = UTC_TIMESTAMP() WHERE id = ?', [$d['summary'], $d['id']]);
        }
        View::render('destinations/show', [
            'title'       => "{$d['name']}, {$c['name']} | inoutin",
            'description' => $d['description'] ? ucfirst($d['description']) . '. Plan a trip to ' . $d['name'] . ' with inoutin.' : "Plan a trip to {$d['name']}, {$c['name']}.",
            'robots'      => 'noindex',
            'country'     => $c,
            'place'       => $d,
            'nearby'      => Places::nearby($d),
        ]);
    }

    /** GET /media/d/{id} : destination photo, cached on our server */
    public function media(string $id): void
    {
        $d = ctype_digit($id) ? Places::byId((int) $id) : null;
        $path = ($d && $d['image_file']) ? Commons::cachedThumb((int) $d['id'], $d['image_file']) : null;
        if (!$path) {
            http_response_code(404);
            header('Cache-Control: public, max-age=3600');
            return;
        }
        $etag = '"' . dechex((int) filemtime($path)) . '-' . dechex((int) filesize($path)) . '"';
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=2592000');
        header('ETag: ' . $etag);
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
