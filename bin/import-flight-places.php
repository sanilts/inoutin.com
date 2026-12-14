<?php
declare(strict_types=1);

/*
 * Cities, airports and airlines for flight search, from the Travelpayouts data files (free, no token needed):
 *   api.travelpayouts.com/data/en/cities.json, airports.json, airlines.json
 *
 *   php bin/import-flight-places.php      download and update all three (about a minute)
 *
 * Safe to re-run: rows are matched by their IATA code. Run it again every few months for new airports.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Http;

$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);
$base = rtrim(getenv('TP_DATA_TEST_URL') ?: 'https://api.travelpayouts.com/data/en', '/'); // TP_DATA_TEST_URL: local tests only

$get = static function (string $file) use ($base, $log): ?array {
    [$code, $raw] = Http::get($base . '/' . $file, ['Accept: application/json'], 120);
    $data = $code === 200 ? json_decode((string) $raw, true) : null;
    if (!is_array($data) || !$data) {
        $log("Could not download {$file} (HTTP {$code}).");
        return null;
    }
    return $data;
};
$code3 = static fn($v) => is_string($v) && preg_match('/^[A-Z0-9]{2,3}$/', $v) ? $v : null;
$coord = static fn($v, float $max) => is_numeric($v) && abs((float) $v) <= $max ? round((float) $v, 6) : null;

// airports first: a city counts as flightable when it has at least one flightable airport
$airports = $get('airports.json');
$perCity = [];
if ($airports !== null) {
    $n = 0;
    DB::pdo()->beginTransaction();
    foreach ($airports as $a) {
        $c = $code3($a['code'] ?? null);
        $city = $code3($a['city_code'] ?? null);
        if ($c === null || strlen($c) !== 3 || $city === null || ($a['iata_type'] ?? 'airport') !== 'airport' || empty($a['flightable'])) {
            continue;
        }
        $name = trim((string) ($a['name_translations']['en'] ?? $a['name'] ?? ''));
        DB::run('INSERT INTO fl_airports (code, name, city_code, country_code, lat, lon) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), city_code = VALUES(city_code), country_code = VALUES(country_code), lat = VALUES(lat), lon = VALUES(lon)', [
            $c, mb_substr($name !== '' ? $name : $c, 0, 160), $city, strtoupper(substr((string) ($a['country_code'] ?? ''), 0, 2)),
            $coord($a['coordinates']['lat'] ?? null, 90), $coord($a['coordinates']['lon'] ?? null, 180),
        ]);
        $perCity[$city] = ($perCity[$city] ?? 0) + 1;
        $n++;
    }
    DB::pdo()->commit();
    $log("Airports: {$n} flightable airports saved.");
}

$cities = $get('cities.json');
if ($cities !== null) {
    $n = 0;
    DB::pdo()->beginTransaction();
    foreach ($cities as $c) {
        $code = $code3($c['code'] ?? null);
        if ($code === null || strlen($code) !== 3) {
            continue;
        }
        $name = trim((string) ($c['name_translations']['en'] ?? $c['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        DB::run('INSERT INTO fl_cities (code, name, country_code, lat, lon, time_zone, flightable, airports) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), country_code = VALUES(country_code), lat = VALUES(lat), lon = VALUES(lon),
                 time_zone = VALUES(time_zone), flightable = VALUES(flightable), airports = VALUES(airports)', [
            $code, mb_substr($name, 0, 120), strtoupper(substr((string) ($c['country_code'] ?? ''), 0, 2)),
            $coord($c['coordinates']['lat'] ?? null, 90), $coord($c['coordinates']['lon'] ?? null, 180),
            mb_substr((string) ($c['time_zone'] ?? ''), 0, 48) ?: null,
            !empty($c['has_flightable_airport']) || isset($perCity[$code]) ? 1 : 0, $perCity[$code] ?? 0,
        ]);
        $n++;
    }
    DB::pdo()->commit();
    $log("Cities: {$n} saved.");
}

$airlines = $get('airlines.json');
if ($airlines !== null) {
    $n = 0;
    DB::pdo()->beginTransaction();
    foreach ($airlines as $a) {
        $code = $code3($a['code'] ?? null);
        $name = trim((string) ($a['name_translations']['en'] ?? $a['name'] ?? ''));
        if ($code === null || $name === '') {
            continue;
        }
        DB::run('INSERT INTO fl_airlines (code, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)', [$code, mb_substr($name, 0, 120)]);
        $n++;
    }
    DB::pdo()->commit();
    $log("Airlines: {$n} saved.");
}
$log('Done.');
