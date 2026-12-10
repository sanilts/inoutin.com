<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\Geo;

final class GeoController
{
    /** GET /api/geo/search?q=... */
    public function search(): void
    {
        $q = (string) ($_GET['q'] ?? '');
        View::json(['results' => Geo::search($q, self::lang()), 'attribution' => 'Place data © OpenStreetMap contributors']);
    }

    /** GET /api/geo/reverse?lat=..&lon=.. */
    public function reverse(): void
    {
        if (!isset($_GET['lat'], $_GET['lon']) || !is_numeric($_GET['lat']) || !is_numeric($_GET['lon'])) {
            View::json(['error' => 'lat and lon are required'], 422);
            return;
        }
        $place = Geo::reverse((float) $_GET['lat'], (float) $_GET['lon'], self::lang());
        View::json(['place' => $place, 'attribution' => 'Place data © OpenStreetMap contributors'], $place ? 200 : 404);
    }

    private static function lang(): string
    {
        $h = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en');
        return preg_match('/^([a-z]{2,3})(-[A-Za-z]{2})?/', $h, $m) ? $m[0] : 'en';
    }
}
