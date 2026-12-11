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
}
