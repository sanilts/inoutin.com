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
    /** Other public Overpass servers, tried in turn when the main one is busy (it often answers 502 or 504 at peak times) */
    public const FALLBACK_URLS = ['https://overpass.private.coffee/api/interpreter', 'https://overpass.kumi.systems/api/interpreter'];

    /**
     * Three rings, so famous places are found even far from the map centre of a big city:
     * every named restaurant or cafe within $metres, well-documented ones (website and opening hours) within 2.5 times that,
     * and ones with a Wikidata entry (the famous ones) within 4 times that (all of Mumbai from its map centre). Boxes and exact tag values keep the query light.
     * @return ?array list of OSM elements, or null when no server gave a complete answer (nothing is changed then)
     */
    public static function eateries(int $destId, float $lat, float $lon, int $metres): ?array
    {
        // offline testing only: IMPORT_FIXTURES=/dir serves overpass-{destination id}.json
        if ($dir = getenv('IMPORT_FIXTURES')) {
            $file = "{$dir}/overpass-{$destId}.json";
            return is_file($file) ? (json_decode((string) file_get_contents($file), true)['elements'] ?? []) : [];
        }
        $box = static function (int $m) use ($lat, $lon): string {
            $dLat = $m / 111320;
            $dLon = $m / (111320 * max(0.2, cos(deg2rad($lat))));
            return sprintf('(%.5F,%.5F,%.5F,%.5F)', $lat - $dLat, $lon - $dLon, $lat + $dLat, $lon + $dLon);
        };
        // one small query per ring: big cities fail as a single query on busy servers
        $out = [];
        foreach ([['', $metres], ['["website"]["opening_hours"]', (int) ($metres * 2.5)], ['["wikidata"]', $metres * 4]] as $n => [$extra, $m]) {
            $q = '[out:json][timeout:90];(';
            foreach (['restaurant', 'cafe'] as $a) {
                $q .= 'nwr["amenity"="' . $a . '"]["name"]' . $extra . $box($m) . ';';
            }
            $els = self::ask($q . ');out center tags qt;', 'ring ' . ($n + 1));
            if ($els === null) {
                return null; // all or nothing, so a half answer never replaces good listings
            }
            foreach ($els as $el) {
                $out[($el['type'] ?? '') . ($el['id'] ?? '')] = $el;
            }
            sleep(2);
        }
        return array_values($out);
    }

    /** Servers found broken in this run (their database is down), skipped for the rest of it */
    private static array $down = [];

    /**
     * Ask the main server, waiting and asking again when it is only busy (502, 504, 429), then the other servers.
     * The elements of the first complete answer, or null.
     */
    private static function ask(string $q, string $label): ?array
    {
        $main = (string) (Settings::get('overpass_url') ?: self::DEFAULT_URL);
        $main = str_starts_with($main, 'https://') ? $main : self::DEFAULT_URL;
        $tries = [[$main, 0], [$main, 20], [$main, 60]];
        foreach (self::FALLBACK_URLS as $u) {
            if ($u !== $main) {
                $tries[] = [$u, 5];
            }
        }
        $last = count($tries) - 1;
        foreach ($tries as $i => [$url, $wait]) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            if (isset(self::$down[$host])) {
                continue;
            }
            sleep($wait);
            [$code, $body] = Http::get($url, ['Accept: application/json'], 150, true, ['data' => $q]);
            $data = $code === 200 ? json_decode($body, true) : null;
            $remark = is_array($data) ? (string) ($data['remark'] ?? '') : '';
            if (is_array($data) && isset($data['elements']) && !preg_match('/error|timed out|out of memory/i', $remark)) {
                return $data['elements'];
            }
            $why = self::why($code, $body, $remark);
            if (str_contains($why, 'No such file or directory')) {
                self::$down[$host] = true; // its database is not running; no point asking again today
                $why = 'not working at the moment, skipped for the rest of this run';
            }
            fwrite(STDERR, "  {$host} ({$label}): {$why}" . ($i < $last ? '' : ', will try again next run') . "\n");
        }
        return null;
    }

    /** The useful part of a failed answer (Overpass error pages start with a long licence notice) */
    private static function why(int $code, string $body, string $remark): string
    {
        if ($remark !== '') {
            return 'incomplete answer: ' . mb_substr($remark, 0, 140);
        }
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($body)));
        if (preg_match('/(?:runtime error|Error)\s*:\s*(.{0,160})/i', $text, $m)) {
            return ($code !== 200 ? "HTTP {$code}, " : '') . 'error: ' . trim($m[1]);
        }
        return $code !== 200 ? "HTTP {$code}" : 'not data: ' . mb_substr($text, -140);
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
