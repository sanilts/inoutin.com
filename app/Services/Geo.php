<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Place search and reverse lookup through OpenStreetMap Nominatim.
 * Server-side only (the visitor's browser never calls a third party), cached in geo_cache.
 * Usage policy: identify ourselves, max ~1 request/second, cache results, credit OpenStreetMap.
 */
final class Geo
{
    private const BASE = 'https://nominatim.openstreetmap.org';
    private const TTL_DAYS = 30;

    /** @return array<int, array{label:string, detail:string, lat:float, lon:float, country:string}> */
    public static function search(string $q, string $lang = 'en'): array
    {
        $q = trim(preg_replace('/\s+/', ' ', $q));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 120) {
            return [];
        }
        $data = self::fetch('search', ['q' => $q, 'format' => 'jsonv2', 'addressdetails' => 1, 'limit' => 6], $lang);
        $out = [];
        foreach (is_array($data) ? $data : [] as $row) {
            $addr = $row['address'] ?? [];
            $out[] = [
                'label'   => self::shortName($addr, (string) ($row['name'] ?? '')),
                'detail'  => self::region($addr),
                'lat'     => round((float) $row['lat'], 5),
                'lon'     => round((float) $row['lon'], 5),
                'country' => strtoupper((string) ($addr['country_code'] ?? '')),
            ];
        }
        return $out;
    }

    /** @return array{label:string, detail:string, country:string}|null */
    public static function reverse(float $lat, float $lon, string $lang = 'en'): ?array
    {
        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return null;
        }
        // ~100 m grid for the cache key so nearby lookups share a cached answer
        $data = self::fetch('reverse', ['lat' => round($lat, 3), 'lon' => round($lon, 3), 'format' => 'jsonv2', 'zoom' => 16, 'addressdetails' => 1], $lang);
        if (!is_array($data) || empty($data['address'])) {
            return null;
        }
        $addr = $data['address'];
        return [
            'label'   => self::shortName($addr, (string) ($data['name'] ?? '')),
            'detail'  => self::region($addr),
            'country' => strtoupper((string) ($addr['country_code'] ?? '')),
        ];
    }

    private static function shortName(array $a, string $name): string
    {
        foreach (['neighbourhood', 'suburb', 'quarter', 'village', 'town', 'city_district', 'city', 'county', 'state'] as $k) {
            if (!empty($a[$k])) {
                return (string) $a[$k];
            }
        }
        return $name !== '' ? $name : 'Selected place';
    }

    private static function region(array $a): string
    {
        $parts = [];
        foreach (['city', 'town', 'state', 'country'] as $k) {
            if (!empty($a[$k]) && !in_array($a[$k], $parts, true)) {
                $parts[] = (string) $a[$k];
            }
        }
        return implode(', ', array_slice($parts, 0, 2));
    }

    /** At most one outbound request per second across all PHP workers (Nominatim policy) */
    private static function throttle(): void
    {
        $fh = @fopen(STORAGE_PATH . '/nominatim.lock', 'c+');
        if ($fh === false) {
            return;
        }
        flock($fh, LOCK_EX);
        $last = (float) stream_get_contents($fh);
        $wait = 1.05 - (microtime(true) - $last);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) microtime(true));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    private static function fetch(string $endpoint, array $params, string $lang): mixed
    {
        $params['accept-language'] = $lang;
        $key = hash('sha256', $endpoint . '|' . http_build_query($params));

        $row = DB::run('SELECT payload FROM geo_cache WHERE cache_key = ? AND created_at > (UTC_TIMESTAMP() - INTERVAL ' . self::TTL_DAYS . ' DAY)', [$key])->fetch();
        if ($row) {
            return json_decode($row['payload'], true);
        }

        self::throttle();
        $url = self::BASE . '/' . $endpoint . '?' . http_build_query($params);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_USERAGENT      => 'inoutin.com trip planner (+https://inoutin.com)',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false || $code !== 200) {
            error_log("geo {$endpoint} failed: HTTP {$code}");
            return null;
        }
        $data = json_decode((string) $body, true);
        if ($data !== null) {
            DB::run('REPLACE INTO geo_cache (cache_key, kind, payload) VALUES (?, ?, ?)', [$key, $endpoint, (string) $body]);
        }
        return $data;
    }
}
