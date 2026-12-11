<?php
declare(strict_types=1);

namespace App\Services;

/** Google Routes API: driving time with live traffic. The key is set at /admin/settings. */
final class Routes
{
    /**
     * Travel time from A to B leaving now (or at $departure, RFC 3339), with and without traffic.
     * @return array{ok:bool, minutes:?int, minutes_no_traffic:?int, km:?float, error:?string}
     */
    public static function drive(float $fromLat, float $fromLon, float $toLat, float $toLon, ?string $departure = null): array
    {
        $key = (string) Settings::get('google_routes_key', '');
        if ($key === '') {
            return ['ok' => false, 'minutes' => null, 'minutes_no_traffic' => null, 'km' => null, 'error' => 'No Google Routes key is saved yet.'];
        }
        $point = static fn(float $lat, float $lon) => ['location' => ['latLng' => ['latitude' => $lat, 'longitude' => $lon]]];
        $body = ['origin' => $point($fromLat, $fromLon), 'destination' => $point($toLat, $toLon), 'travelMode' => 'DRIVE', 'routingPreference' => 'TRAFFIC_AWARE'];
        if ($departure !== null) {
            $body['departureTime'] = $departure;
        }
        [$code, $res] = Http::postJson('https://routes.googleapis.com/directions/v2:computeRoutes', $body,
            ['X-Goog-Api-Key: ' . $key, 'X-Goog-FieldMask: routes.duration,routes.staticDuration,routes.distanceMeters'], 15);
        $data = json_decode($res, true);
        $r = $data['routes'][0] ?? null;
        if ($code !== 200 || !$r) {
            $msg = $data['error']['message'] ?? ($code === 0 ? 'Could not reach Google: ' . mb_substr($res, 0, 120) : ($code === 200 ? 'No route found.' : "HTTP {$code}"));
            return ['ok' => false, 'minutes' => null, 'minutes_no_traffic' => null, 'km' => null, 'error' => $msg];
        }
        $min = static fn(?string $s) => $s === null ? null : (int) round(((int) rtrim($s, 's')) / 60);
        return ['ok' => true, 'minutes' => $min($r['duration'] ?? null), 'minutes_no_traffic' => $min($r['staticDuration'] ?? null),
                'km' => isset($r['distanceMeters']) ? round($r['distanceMeters'] / 1000, 1) : null, 'error' => null];
    }

    /**
     * Travel times from one origin to many places, leaving at $departure (local time of the trip).
     * $mode: 'drive' (car, cab, two-wheeler; live traffic) or 'transit'.
     * Cached by origin rounded to about 1 km, place, and hour of the week; uncached places cost one
     * lookup each, within the admin's daily limit. Without a key, over the limit, or on failure,
     * the time is estimated from distance and marked so.
     * @param array<int|string, array{0: float, 1: float}> $places key => [lat, lon]
     * @return array<int|string, array{min: ?int, min_empty: ?int, km: ?float, found: bool, source: string}>
     */
    public static function matrix(float $lat, float $lon, array $places, string $mode, \DateTimeImmutable $departure): array
    {
        $mode = $mode === 'transit' ? 'transit' : 'drive';
        $places = array_map(static fn($p) => [(float) $p[0], (float) $p[1]], $places);
        $hourOfWeek = $departure->format('N') . '-' . $departure->format('G');
        $out = [];
        $keys = [];
        foreach ($places as $k => [$plat, $plon]) {
            $keys[$k] = sha1(implode('|', [$mode, round($lat, 2), round($lon, 2), round($plat, 3), round($plon, 3), $hourOfWeek]));
        }
        if ($keys) {
            $ttl = $mode === 'transit' ? 30 : 14;
            $in = implode(',', array_fill(0, count($keys), '?'));
            $cached = [];
            foreach (\App\Core\DB::run("SELECT * FROM route_cache WHERE cache_key IN ({$in}) AND fetched_at > UTC_TIMESTAMP() - INTERVAL {$ttl} DAY", array_values($keys))->fetchAll() as $r) {
                $cached[$r['cache_key']] = $r;
            }
            foreach ($keys as $k => $ck) {
                if (isset($cached[$ck])) {
                    $r = $cached[$ck];
                    $out[$k] = ['min' => $r['seconds'] !== null ? (int) round($r['seconds'] / 60) : null, 'min_empty' => $r['static_seconds'] !== null ? (int) round($r['static_seconds'] / 60) : null,
                                'km' => $r['meters'] !== null ? round($r['meters'] / 1000, 1) : null, 'found' => (bool) $r['found'], 'source' => 'live'];
                }
            }
        }
        $todo = array_diff_key($places, $out);
        if ($todo && self::allowance(count($todo))) {
            $live = self::fetchMatrix($lat, $lon, $todo, $mode, $departure);
            foreach ($live as $k => $row) {
                $out[$k] = $row;
                \App\Core\DB::run('REPLACE INTO route_cache (cache_key, mode, seconds, static_seconds, meters, found) VALUES (?, ?, ?, ?, ?, ?)', [
                    $keys[$k], $mode, $row['min'] !== null ? $row['min'] * 60 : null, $row['min_empty'] !== null ? $row['min_empty'] * 60 : null,
                    $row['km'] !== null ? (int) ($row['km'] * 1000) : null, $row['found'] ? 1 : 0]);
            }
            $todo = array_diff_key($places, $out);
        }
        foreach ($todo as $k => [$plat, $plon]) {
            $out[$k] = self::estimate($lat, $lon, $plat, $plon, $mode);
        }
        return $out;
    }

    /** Reserve $n lookups from today's allowance. False when the key is missing or the limit is reached. */
    private static function allowance(int $n): bool
    {
        if (!Settings::isSet('google_routes_key') || getenv('ROUTES_OFFLINE')) {
            return false;
        }
        $cap = max(0, (int) Settings::get('routes_daily_cap', '1000'));
        $used = (int) \App\Core\DB::run('SELECT elements FROM route_usage WHERE day = UTC_DATE()')->fetchColumn();
        if ($used + $n > $cap) {
            return false;
        }
        \App\Core\DB::run('INSERT INTO route_usage (day, elements) VALUES (UTC_DATE(), ?) ON DUPLICATE KEY UPDATE elements = elements + VALUES(elements)', [$n]);
        return true;
    }

    private static function fetchMatrix(float $lat, float $lon, array $todo, string $mode, \DateTimeImmutable $departure): array
    {
        $point = static fn(float $a, float $b) => ['waypoint' => ['location' => ['latLng' => ['latitude' => $a, 'longitude' => $b]]]];
        $index = array_keys($todo);
        $leave = $departure->getTimestamp() < time() + 120 ? new \DateTimeImmutable('@' . (time() + 120)) : $departure;
        $body = [
            'origins' => [$point($lat, $lon)],
            'destinations' => array_map(static fn($p) => $point((float) $p[0], (float) $p[1]), array_values($todo)),
            'travelMode' => $mode === 'transit' ? 'TRANSIT' : 'DRIVE',
            'departureTime' => $leave->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
        ];
        if ($mode !== 'transit') {
            $body['routingPreference'] = 'TRAFFIC_AWARE';
        }
        $key = (string) Settings::get('google_routes_key', '');
        $url = 'https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix';
        [$code, $res] = Http::postJson($url, $body, ['X-Goog-Api-Key: ' . $key, 'X-Goog-FieldMask: originIndex,destinationIndex,condition,duration,staticDuration,distanceMeters'], 20);
        if ($code === 400 && str_contains($res, 'staticDuration')) { // field not offered for this mode: ask without it
            [$code, $res] = Http::postJson($url, $body, ['X-Goog-Api-Key: ' . $key, 'X-Goog-FieldMask: originIndex,destinationIndex,condition,duration,distanceMeters'], 20);
        }
        $rows = json_decode($res, true);
        if ($code !== 200 || !is_array($rows)) {
            error_log('routes matrix HTTP ' . $code . ': ' . mb_substr($res, 0, 200));
            return [];
        }
        $out = [];
        $sec = static fn($s) => is_string($s) ? (int) rtrim($s, 's') : null;
        foreach ($rows as $r) {
            $k = $index[(int) ($r['destinationIndex'] ?? -1)] ?? null;
            if ($k === null) {
                continue;
            }
            $found = ($r['condition'] ?? '') === 'ROUTE_EXISTS';
            $d = $sec($r['duration'] ?? null);
            $st = $sec($r['staticDuration'] ?? null);
            $out[$k] = ['min' => $found && $d !== null ? (int) round($d / 60) : null, 'min_empty' => $found && $st !== null ? (int) round($st / 60) : null,
                        'km' => $found && isset($r['distanceMeters']) ? round($r['distanceMeters'] / 1000, 1) : null, 'found' => $found, 'source' => 'live'];
        }
        return $out;
    }

    /** Rough time from straight-line distance, used only when live times are not available */
    public static function estimate(float $lat1, float $lon1, float $lat2, float $lon2, string $mode): array
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
        $km = 6371 * 2 * asin(min(1, sqrt($a))) * 1.35; // roads are rarely straight
        if ($mode === 'transit') {
            $min = 15 + $km / 25 * 60;
        } else {
            $speed = $km < 15 ? 22 : ($km < 60 ? 35 : 50);
            $min = $km / $speed * 60;
        }
        return ['min' => (int) round($min), 'min_empty' => null, 'km' => round($km, 1), 'found' => true, 'source' => 'estimate'];
    }
}
