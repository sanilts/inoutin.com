<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;
use App\Core\Auth;
use App\Repos\Places;
use App\Repos\Reviews;
use App\Repos\Things;
use App\Services\Commons;
use App\Services\Wikipedia;

final class ThingsController
{
    /** GET /destinations/{country}/things-to-do */
    public function country(string $country): void
    {
        $c = Places::country($country);
        if (!$c) {
            $this->notFound();
            return;
        }
        $this->renderList($c, null);
    }

    /** GET /destinations/{country}/{place}/things-to-do */
    public function place(string $country, string $place): void
    {
        $c = Places::country($country);
        $d = $c ? Places::destination((int) $c['id'], $place) : null;
        if (!$d) {
            $this->notFound();
            return;
        }
        $this->renderList($c, $d);
    }

    /** GET /things-to-do/{country}/{slug} */
    public function show(string $country, string $slug): void
    {
        $c = Places::country($country);
        $a = $c ? Things::find((int) $c['id'], $slug) : null;
        if (!$a) {
            $this->notFound();
            return;
        }
        if ($a['summary_fetched_at'] === null && $a['wikipedia_title']) {
            $text = Wikipedia::summary($a['wikipedia_title']);
            if ($text !== false) {
                $a['summary'] = $text;
                DB::run('UPDATE attractions SET summary = ?, summary_fetched_at = UTC_TIMESTAMP() WHERE id = ?', [$text, $a['id']]);
            }
        }
        $where = $a['dest_name'] ? "{$a['dest_name']}, {$c['name']}" : $c['name'];
        $sort = isset(Reviews::SORTS[$_GET['sort'] ?? '']) ? (string) $_GET['sort'] : 'newest';
        $rpage = max(1, (int) ($_GET['rpage'] ?? 1));
        [$reviews, $rtotal] = Reviews::forSubject('attraction', (int) $a['id'], $sort, $rpage, Auth::id());
        View::render('things/show', [
            'title'       => "{$a['name']}, {$where} | inoutin",
            'description' => ($a['description'] ? ucfirst($a['description']) . '. ' : '') . "Photos, map and nearby things to do in {$where}.",
            'robots'      => \App\Services\Seo::robots(),
            'jsonld'      => \App\Services\Seo::attraction($c, $a, (int) ($a['rating_count'] ?? 0), isset($a['rating_avg']) && $a['rating_avg'] !== null ? (float) $a['rating_avg'] : null),
            'ogImage'     => $a['image_file'] ? '/media/a/' . (int) $a['id'] : null,
            'country'     => $c,
            'thing'       => $a,
            'nearby'      => Things::nearby($a),
            'reviews'     => $reviews,
            'rtotal'      => $rtotal,
            'rpage'       => $rpage,
            'sort'        => $sort,
            'dist'        => Reviews::distribution('attraction', (int) $a['id']),
            'mine'        => Auth::id() ? Reviews::mine((int) Auth::id(), 'attraction', (int) $a['id']) : null,
        ]);
    }

    /** GET /media/a/{id} : attraction photo, cached on our server */
    public function media(string $id): void
    {
        $a = ctype_digit($id) ? Things::byId((int) $id) : null;
        $large = ($_GET['s'] ?? '') === 'l';
        $path = ($a && $a['image_file']) ? (($large ? Commons::cachedThumb((int) $a['id'], $a['image_file'], 'a', true) : null)
            ?? Commons::cachedThumb((int) $a['id'], $a['image_file'], 'a')) : null;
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

    private function renderList(array $c, ?array $d): void
    {
        $scope = $d ? 'destination' : 'country';
        $id = (int) ($d['id'] ?? $c['id']);
        $type = isset($_GET['type']) && isset(Things::CATEGORIES[$_GET['type']]) ? (string) $_GET['type'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$rows, $total] = Things::list($scope, $id, $type, $page);
        $counts = Things::categoryCounts($scope, $id);
        $name = $d['name'] ?? $c['name'];
        $base = '/destinations/' . $c['slug'] . ($d ? '/' . $d['slug'] : '') . '/things-to-do';
        View::render('things/list', [
            'title'       => "Things to do in {$name}" . ($d ? ", {$c['name']}" : '') . ' | inoutin',
            'description' => "The top things to do in {$name}: landmarks, museums, historic sites, nature and more, with photos and maps.",
            'robots'      => \App\Services\Seo::robots(),
            'country'     => $c,
            'place'       => $d,
            'name'        => $name,
            'base'        => $base,
            'type'        => $type,
            'page'        => $page,
            'pages'       => (int) max(1, ceil($total / Things::PER_PAGE)),
            'total'       => $total,
            'counts'      => $counts,
            'things'      => $rows,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
