<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\View;
use App\Services\Viator;

/** Viator tours for our pages (loaded after the page, so a slow answer never holds a page up) and their photos */
final class ToursController
{
    /** GET /api/tours?d={destination id} or ?a={attraction id} */
    public function api(): void
    {
        if (!Viator::visible()) {
            header('Cache-Control: no-store');
            View::json(['tours' => []]);
            return;
        }
        $tours = [];
        $param = '';
        if (ctype_digit((string) ($_GET['a'] ?? ''))) {
            $a = DB::run('SELECT a.id, a.name, a.lat, a.lon, d.viator_id, d.name AS dname FROM attractions a LEFT JOIN destinations d ON d.id = a.destination_id WHERE a.id = ?', [(int) $_GET['a']])->fetch();
            if ($a) {
                $vid = $a['viator_id'] ? (int) $a['viator_id'] : Viator::destFor(['lat' => $a['lat'], 'lon' => $a['lon']]);
                if ($vid) {
                    $tours = Viator::rank(Viator::tours($vid, 10, (string) $a['name']), (string) ($a['dname'] ?: $a['name']));
                    if (count($tours) < 3) {
                        $tours = array_merge($tours, Viator::rank(Viator::tours($vid, 20), (string) ($a['dname'] ?: $a['name'])));
                    }
                }
                $param = '&a=' . (int) $a['id'];
            }
        } elseif (ctype_digit((string) ($_GET['d'] ?? ''))) {
            $d = DB::run('SELECT id, name, viator_id, lat, lon FROM destinations WHERE id = ?', [(int) $_GET['d']])->fetch();
            if ($d && ($vid = Viator::destFor($d))) {
                $tours = Viator::rank(Viator::tours($vid, 20), (string) $d['name']);
                $param = '&d=' . (int) $d['id'];
            }
        }
        $src = preg_replace('/[^a-z]/', '', (string) ($_GET['src'] ?? 'page')) ?: 'page';
        $seen = [];
        $out = [];
        foreach ($tours as $t) {
            if (isset($seen[$t['code']])) {
                continue;
            }
            $seen[$t['code']] = true;
            $t['go'] .= '&src=' . $src . $param;
            $out[] = $t;
        }
        // an empty answer may only mean Viator was slow this time: never let the browser keep it
        header('Cache-Control: ' . ($out ? 'private, max-age=600' : 'no-store'));
        View::json(['tours' => array_slice($out, 0, 8)]);
    }

    /** GET /media/v/{code} : a tour photo from our server */
    public function media(string $code): void
    {
        $path = Viator::cachedImage($code);
        if (!$path) {
            http_response_code(404);
            header('Cache-Control: public, max-age=3600');
            return;
        }
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=604800');
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }
}
