<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Restaurants and cafes from OpenStreetMap through an Overpass API server (data ODbL, "© OpenStreetMap contributors").
 * The public servers ask for modest use: one query at a time with a pause between, which bin/import-restaurants.php keeps to.
 */
final class Overpass
{
    public const DEFAULT_URL = 'https://overpass-api.de/api/interpreter';

    /**
     * Named restaurants and cafes within $metres of a point.
     * @return ?array list of OSM elements (type, id, tags, lat/lon or center), null when the server could not answer
     */
    /** Used when the main server is busy (it often answers 502 or 504 at peak times) */
    public const FALLBACK_URL = 'https://overpass.kumi.systems/api/interpreter';

    /**
     * Three rings, so famous places are found even far from the map centre of a big city:
     * every named restaurant or cafe within $metres, well-documented ones (website and opening hours) within 2.5 times that,
     * and ones with a Wikidata entry (the famous ones) within 4 times that.
     */
    public static function eateries(int $destId, float $lat, float $lon, int $metres): ?array
    {
        // offline testing only: IMPORT_FIXTURES=/dir serves overpass-{destination id}.json
        if ($dir = getenv('IMPORT_FIXTURES')) {
            $file = "{$dir}/overpass-{$destId}.json";
            return is_file($file) ? (json_decode((string) file_get_contents($file), true)['elements'] ?? []) : [];
        }
        $f = '["amenity"~"^(restaurant|cafe)$"]["name"]';
        $at = static fn(int $m) => sprintf('(around:%d,%.6F,%.6F)', $m, $lat, $lon);
        $q = '[out:json][timeout:120];(nwr' . $f . $at($metres) . ';nwr' . $f . '["website"]["opening_hours"]' . $at((int) ($metres * 2.5))
           . ';nwr' . $f . '["wikidata"]' . $at($metres * 4) . ';);out center tags qt;';
        $url = (string) (Settings::get('overpass_url') ?: self::DEFAULT_URL);
        if (!str_starts_with($url, 'https://')) {
            $url = self::DEFAULT_URL;
        }
        for ($i = 1; $i <= 3; $i++) {
            [$code, $body] = Http::get($i === 1 ? $url : self::FALLBACK_URL, ['Accept: application/json'], 150, true, ['data' => $q]);
            if ($code === 200) {
                $data = json_decode($body, true);
                return is_array($data) ? ($data['elements'] ?? []) : null;
            }
            fwrite(STDERR, "  overpass HTTP {$code}, trying " . ($i < 3 ? 'the second server' : 'again next run') . "\n");
            if ($i < 3) {
                sleep($code === 429 ? 30 : 5);
            }
        }
        return null;
    }

    /** One element as a restaurant row (without ids, distances or slugs), or null if it is not usable */
    public static function row(array $el): ?array
    {
        $t = $el['tags'] ?? [];
        $lat = $el['lat'] ?? ($el['center']['lat'] ?? null);
        $lon = $el['lon'] ?? ($el['center']['lon'] ?? null);
        $type = ['node' => 'n', 'way' => 'w', 'relation' => 'r'][$el['type'] ?? ''] ?? null;
        $name = self::clean($t['name:en'] ?? $t['name'] ?? '', 190);
        if ($type === null || !isset($el['id']) || $lat === null || $lon === null || $name === '' || isset($t['disused:amenity'])) {
            return null;
        }
        $first = static fn(?string $v): string => trim(explode(';', (string) $v)[0]);
        $url = static function (?string $v): ?string {
            $v = trim(explode(';', (string) $v)[0]);
            if ($v !== '' && !preg_match('~^https?://~i', $v) && preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/|$)~i', $v)) {
                $v = 'https://' . $v;
            }
            return preg_match('~^https?://[^\s"<>]+$~i', $v) && strlen($v) <= 255 ? $v : null;
        };
        $street = trim(($t['addr:housenumber'] ?? '') . ' ' . ($t['addr:street'] ?? ''));
        $addr = array_values(array_filter(array_unique([$street, $t['addr:suburb'] ?? '', $t['addr:city'] ?? '', $t['addr:postcode'] ?? '']), static fn($p) => trim($p) !== ''));
        $phone = $first($t['phone'] ?? $t['contact:phone'] ?? '');
        $diet = [];
        foreach (['vegetarian', 'vegan', 'halal', 'kosher', 'gluten_free'] as $d) {
            if (in_array($t["diet:{$d}"] ?? '', ['yes', 'only'], true)) {
                $diet[] = $d;
            }
        }
        $img = (string) ($t['wikimedia_commons'] ?? '');
        $res = strtolower($first($t['reservation'] ?? ''));
        return [
            'osm_type' => $type, 'osm_id' => (int) $el['id'],
            'name' => $name, 'kind' => ($t['amenity'] ?? '') === 'cafe' ? 'cafe' : 'restaurant',
            'cuisine' => self::clean(strtolower($t['cuisine'] ?? ''), 190) ?: null,
            'diet' => $diet ? implode(',', $diet) : null,
            'address' => $addr ? self::clean(implode(', ', $addr), 255) : null,
            'phone' => preg_match('/^\+?[0-9 ().-]{6,40}$/', $phone) ? $phone : null,
            'website' => $url($t['website'] ?? $t['contact:website'] ?? null),
            'opening_hours' => self::clean($t['opening_hours'] ?? '', 255) ?: null,
            'reservation' => in_array($res, ['yes', 'no', 'required', 'recommended', 'only'], true) ? $res : null,
            'outdoor_seating' => ($t['outdoor_seating'] ?? '') === 'yes' ? 1 : 0,
            'wheelchair' => in_array($t['wheelchair'] ?? '', ['yes', 'limited', 'no'], true) ? $t['wheelchair'] : null,
            // a chain outlet's wikidata is often the brand's, which says nothing about this restaurant
            'qid' => !isset($t['brand']) && !isset($t['brand:wikidata']) && preg_match('/^Q\d{1,12}$/', (string) ($t['wikidata'] ?? '')) ? $t['wikidata'] : null,
            'brand' => isset($t['brand']) || isset($t['brand:wikidata']),
            'image_file' => str_starts_with($img, 'File:') ? self::clean(substr($img, 5), 255) : null,
            'lat' => round((float) $lat, 6), 'lon' => round((float) $lon, 6),
        ];
    }

    /** How much there is to tell a traveller, as a starting score (reviews and fame are added later) */
    public static function score(array $r): int
    {
        $s = ($r['kind'] === 'restaurant' ? 2 : 0)
           + ($r['website'] ? 3 : 0) + ($r['phone'] ? 2 : 0) + ($r['opening_hours'] ? 3 : 0)
           + ($r['cuisine'] ? 2 : 0) + ($r['address'] ? 1 : 0) + ($r['reservation'] ? 1 : 0)
           + ($r['qid'] ? 10 : 0) + ($r['image_file'] ? 2 : 0);
        return $s - (!empty($r['brand']) ? 6 : 0); // chains are easy to find anywhere
    }

    private static function clean(string $v, int $max): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags($v))), 0, $max);
    }
}
