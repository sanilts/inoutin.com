<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Viator Partner API v2 (affiliate, basic access): tours and experiences.
 * Search results are kept locally for under a day (Viator's limit is 24 hours) and drawn from there;
 * booking always happens on viator.com through the productUrl Viator gives us, which carries our partner IDs.
 * The key, sandbox or production, and currency are set at Admin, Integrations, Viator.
 */
final class Viator
{
    private const TTL_HOURS = 20;
    /** Image hosts Viator serves product photos from */
    private const IMAGE_HOSTS = ['tripadvisor.com', 'viator.com', 'tacdn.com'];

    public static function configured(): bool
    {
        return Settings::isSet('viator_api_key') && !getenv('VIATOR_OFFLINE');
    }

    /** Tours are shown when the key is saved and the Viator row in Admin, Partners is on */
    public static function visible(): bool
    {
        static $v = null;
        if ($v === null) {
            try {
                $v = self::configured() && (bool) DB::run("SELECT enabled FROM partners WHERE slug = 'viator'")->fetchColumn();
            } catch (\Throwable $e) {
                $v = false;
            }
        }
        return $v;
    }

    public static function base(): string
    {
        if ($t = getenv('VIATOR_API_TEST_URL')) { // local tests only
            return rtrim($t, '/');
        }
        return Settings::get('viator_env', 'sandbox') === 'live' ? 'https://api.viator.com/partner' : 'https://api.sandbox.viator.com/partner';
    }

    /** The visitor's currency (see Locale), unless Viator has refused it before; then the default */
    public static function currency(): string
    {
        $cur = Locale::currency();
        return in_array($cur, self::refusedCurrencies(), true) ? Locale::defaultCurrency() : $cur;
    }

    /** Currencies Viator answered with an error for (kept a week) */
    private static function refusedCurrencies(): array
    {
        $f = STORAGE_PATH . '/cache/viator-refused-currencies.json';
        $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) && (int) ($d['until'] ?? 0) > time() ? (array) ($d['list'] ?? []) : [];
    }

    private static function refuseCurrency(string $cur): void
    {
        $f = STORAGE_PATH . '/cache/viator-refused-currencies.json';
        if (!is_dir(dirname($f))) {
            @mkdir(dirname($f), 0775, true);
        }
        $list = array_values(array_unique(array_merge(self::refusedCurrencies(), [$cur])));
        @file_put_contents($f, json_encode(['list' => $list, 'until' => time() + 604800]));
        error_log('viator: currency ' . $cur . ' refused, using ' . Locale::defaultCurrency());
    }

    /** @return array{0:int,1:?array,2:string} [status, decoded body, raw body] */
    public static function call(string $method, string $path, ?array $body = null, int $timeout = 25): array
    {
        $headers = [
            'exp-api-key: ' . Settings::get('viator_api_key', ''),
            'Accept: application/json;version=2.0',
            'Accept-Language: en-US',
        ];
        $url = self::base() . $path;
        if ($method === 'GET') {
            [$code, $raw] = Http::get($url, $headers, $timeout);
        } else {
            [$code, $raw] = Http::postJson($url, $body ?? [], $headers, $timeout);
        }
        $data = json_decode($raw, true);
        if ($code !== 200) {
            error_log('viator ' . $path . ' HTTP ' . $code . ': ' . mb_substr($raw, 0, 200));
        }
        return [$code, is_array($data) ? $data : null, $raw];
    }

    /** For the admin "Test" button: one small search */
    public static function test(): array
    {
        if (!Settings::isSet('viator_api_key')) {
            return ['ok' => false, 'message' => 'No Viator key is saved yet.'];
        }
        [$code, $data] = self::call('POST', '/products/search', [
            'filtering' => ['destination' => '684'], 'pagination' => ['start' => 1, 'count' => 3], 'currency' => self::currency(),
        ]);
        if ($code === 200) {
            $n = (int) ($data['totalCount'] ?? 0);
            $first = $data['products'][0]['title'] ?? null;
            return ['ok' => true, 'message' => 'Viator answered (' . (Settings::get('viator_env', 'sandbox') === 'live' ? 'production' : 'sandbox') . '): ' . number_format($n) . ' tours in Las Vegas' . ($first ? ', for example "' . $first . '"' : '') . '.'];
        }
        $msg = $data['message'] ?? ($code === 0 ? 'could not reach Viator' : 'HTTP ' . $code);
        if ($code === 401 || $code === 403) {
            $msg .= '. Check that the key matches the setting (sandbox or production); a new key can take up to 24 hours to work.';
        }
        return ['ok' => false, 'message' => 'Viator said: ' . $msg];
    }

    /* ---------------------------------------------------------------- destinations */

    /** Viator's destination list, either the v2 shape or the older taxonomy shape, as plain rows */
    public static function fetchDestinations(): ?array
    {
        [$code, $data] = self::call('GET', '/destinations', null, 60);
        $rows = [];
        if ($code === 200 && isset($data['destinations'])) {
            foreach ($data['destinations'] as $d) {
                $rows[] = ['id' => (int) ($d['destinationId'] ?? 0), 'name' => (string) ($d['name'] ?? ''), 'type' => $d['type'] ?? null,
                    'parent' => isset($d['parentDestinationId']) ? (int) $d['parentDestinationId'] : null, 'lookup' => $d['lookupId'] ?? null,
                    'lat' => $d['center']['latitude'] ?? null, 'lon' => $d['center']['longitude'] ?? null, 'currency' => $d['defaultCurrencyCode'] ?? null, 'tz' => $d['timeZone'] ?? null];
            }
        } else {
            [$code, $data] = self::call('GET', '/v1/taxonomy/destinations', null, 60);
            if ($code !== 200 || !isset($data['data'])) {
                return null;
            }
            foreach ($data['data'] as $d) {
                $rows[] = ['id' => (int) ($d['destinationId'] ?? 0), 'name' => (string) ($d['destinationName'] ?? ''), 'type' => $d['destinationType'] ?? null,
                    'parent' => isset($d['parentId']) ? (int) $d['parentId'] : null, 'lookup' => $d['lookupId'] ?? null,
                    'lat' => $d['latitude'] ?? null, 'lon' => $d['longitude'] ?? null, 'currency' => $d['defaultCurrencyCode'] ?? null, 'tz' => $d['timeZone'] ?? null];
            }
        }
        return array_values(array_filter($rows, static fn($r) => $r['id'] > 0 && $r['name'] !== ''));
    }

    /** Viator destination for one of ours: the matched one, or the nearest Viator city within 40 km */
    public static function destFor(array $place): ?int
    {
        if (!empty($place['viator_id'])) {
            return (int) $place['viator_id'];
        }
        if (!isset($place['lat'], $place['lon']) || $place['lat'] === null) {
            return null;
        }
        $lat = (float) $place['lat'];
        $lon = (float) $place['lon'];
        $d = 0.4;
        $row = DB::run("SELECT viator_id, ((lat - ?) * (lat - ?) + (lon - ?) * (lon - ?) * POW(COS(RADIANS(?)), 2)) AS dist2 FROM viator_destinations
                        WHERE lat BETWEEN ? AND ? AND lon BETWEEN ? AND ? AND type IN ('CITY','TOWN','VILLAGE','NEIGHBORHOOD','REGION','ISLAND','NATIONAL_PARK','AREA')
                        ORDER BY dist2 LIMIT 1", [$lat, $lat, $lon, $lon, $lat, $lat - $d, $lat + $d, $lon - $d / max(.2, cos(deg2rad($lat))), $lon + $d / max(.2, cos(deg2rad($lat)))])->fetch();
        return $row ? (int) $row['viator_id'] : null;
    }

    /* ---------------------------------------------------------------- products */

    /**
     * Tours for a Viator destination, best first, from the local copy if it is fresh.
     * Returns [] when Viator is not set up or does not answer (pages then simply show no tours).
     */
    public static function tours(int $viatorDest, int $count = 12, ?string $term = null): array
    {
        if (!self::configured()) {
            return [];
        }
        $cur = self::currency();
        $key = sha1(implode('|', [Settings::get('viator_env', 'sandbox'), $viatorDest, $count, $cur, mb_strtolower((string) $term)]));
        $list = DB::run('SELECT codes FROM viator_lists WHERE list_key = ? AND fetched_at > UTC_TIMESTAMP() - INTERVAL ' . self::TTL_HOURS . ' HOUR', [$key])->fetchColumn();
        if ($list === false) {
            $products = $term !== null ? self::freetext($term, $viatorDest, $count, $cur) : null;
            if ($products === null) {
                [$code, $data] = self::call('POST', '/products/search', [
                    'filtering' => ['destination' => (string) $viatorDest],
                    'sorting' => ['sort' => 'DEFAULT'],
                    'pagination' => ['start' => 1, 'count' => max(1, min(50, $count))],
                    'currency' => $cur,
                ]);
                if ($code !== 200) {
                    if ($code === 400 && $cur !== Locale::defaultCurrency()) {
                        self::refuseCurrency($cur);
                        return self::tours($viatorDest, $count, $term);
                    }
                    return [];
                }
                $products = $data['products'] ?? [];
            }
            $codes = [];
            foreach ($products as $p) {
                if ($row = self::store($p, $viatorDest, $cur)) {
                    $codes[] = $row;
                }
            }
            DB::run('REPLACE INTO viator_lists (list_key, codes, fetched_at) VALUES (?, ?, UTC_TIMESTAMP())', [$key, implode(',', $codes)]);
            $list = implode(',', $codes);
        }
        $codes = array_values(array_filter(explode(',', (string) $list)));
        if (!$codes) {
            return [];
        }
        $in = implode(',', array_fill(0, count($codes), '?'));
        $rows = DB::run("SELECT * FROM viator_products WHERE product_code IN ({$in}) AND fetched_at > UTC_TIMESTAMP() - INTERVAL 24 HOUR", $codes)->fetchAll();
        $byCode = array_column($rows, null, 'product_code');
        foreach (DB::run("SELECT product_code, price_from FROM viator_prices WHERE currency = ? AND product_code IN ({$in})", array_merge([$cur], $codes))->fetchAll() as $pr) {
            if (isset($byCode[$pr['product_code']])) {
                $byCode[$pr['product_code']]['price_from'] = $pr['price_from'];
                $byCode[$pr['product_code']]['currency'] = $cur;
            }
        }
        $out = [];
        foreach ($codes as $c) {
            if (isset($byCode[$c])) {
                $out[] = self::card($byCode[$c]);
            }
        }
        return $out;
    }

    /**
     * Best order for a visit to $place: tours that fit in a day and start there first, then full-day trips,
     * then multi-day packages and tours that start somewhere else. Viator's own order is kept within each group.
     */
    public static function rank(array $tours, string $place): array
    {
        $norm = static fn(string $s) => trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($s)));
        $p = $norm($place);
        $tier = static function (array $t) use ($norm, $p): int {
            $m = $t['minutes'];
            $n = $m === null ? 1 : ($m <= 600 ? 0 : ($m <= 1440 ? 1 : 3));
            // "... from New Delhi": starts somewhere else (unless that is this place)
            if (preg_match('/\bfrom\s+([^,(|:]+)$/i', $t['title'], $mm) && $p !== '' && !str_contains(' ' . $norm($mm[1]) . ' ', ' ' . $p . ' ')) {
                $n += 2;
            }
            return $n;
        };
        $keyed = [];
        foreach (array_values($tours) as $i => $t) {
            $keyed[] = [$tier($t), $i, $t];
        }
        usort($keyed, static fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return array_column($keyed, 2);
    }

    /** Free-text search within a destination (for one attraction). Null if the endpoint is not available to us. */
    private static function freetext(string $term, int $viatorDest, int $count, string $cur): ?array
    {
        [$code, $data] = self::call('POST', '/search/freetext', [
            'searchTerm' => mb_substr($term, 0, 100),
            'productFiltering' => ['destination' => (string) $viatorDest],
            'searchTypes' => [['searchType' => 'PRODUCTS', 'pagination' => ['start' => 1, 'count' => max(1, min(50, $count))]]],
            'currency' => $cur,
        ]);
        if ($code !== 200) {
            return null;
        }
        return $data['products']['results'] ?? [];
    }

    /** Keep one product from a search result. Returns its code, or null if it is not usable. */
    private static function store(array $p, int $viatorDest, string $cur): ?string
    {
        $code = (string) ($p['productCode'] ?? '');
        $url = (string) ($p['productUrl'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code) || !self::isViatorUrl($url)) {
            return null;
        }
        $img = null;
        $images = $p['images'] ?? [];
        usort($images, static fn($a, $b) => (int) !empty($b['isCover']) <=> (int) !empty($a['isCover']));
        foreach (($images[0]['variants'] ?? []) as $v) {
            $w = (int) ($v['width'] ?? 0);
            if ($w >= 400 && $w <= 900 && isset($v['url'])) {
                $img = (string) $v['url'];
                break;
            }
            $img ??= isset($v['url']) ? (string) $v['url'] : null;
        }
        $dur = $p['duration'] ?? [];
        $min = $dur['fixedDurationInMinutes'] ?? $dur['variableDurationFromMinutes'] ?? null;
        $to = $dur['variableDurationToMinutes'] ?? null;
        $price = $p['pricing']['summary']['fromPrice'] ?? null;
        $desc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($p['description'] ?? ''))));
        DB::run('REPLACE INTO viator_products (product_code, viator_dest_id, title, summary, url, image_url, rating, reviews, price_from, currency, minutes, minutes_to, free_cancel, tags, fetched_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [
            $code, $viatorDest, mb_substr((string) ($p['title'] ?? 'Tour'), 0, 255), $desc !== '' ? mb_substr($desc, 0, 400) : null, mb_substr($url, 0, 1000),
            $img !== null && self::isImageUrl($img) ? mb_substr($img, 0, 500) : null,
            isset($p['reviews']['combinedAverageRating']) ? round((float) $p['reviews']['combinedAverageRating'], 2) : null,
            (int) ($p['reviews']['totalReviews'] ?? 0),
            is_numeric($price) ? round((float) $price, 2) : null, (string) ($p['pricing']['currency'] ?? $cur),
            is_numeric($min) ? (int) $min : null, is_numeric($to) ? (int) $to : null,
            in_array('FREE_CANCELLATION', (array) ($p['flags'] ?? []), true) ? 1 : 0,
            mb_substr(implode(',', array_map('intval', (array) ($p['tags'] ?? []))), 0, 400),
        ]);
        $pc = strtoupper((string) ($p['pricing']['currency'] ?? $cur));
        if (preg_match('/^[A-Z]{3}$/', $pc)) {
            DB::run('REPLACE INTO viator_prices (product_code, currency, price_from, fetched_at) VALUES (?, ?, ?, UTC_TIMESTAMP())',
                [$code, $pc, is_numeric($price) ? round((float) $price, 2) : null]);
        }
        return $code;
    }

    public static function product(string $code): ?array
    {
        return DB::run('SELECT * FROM viator_products WHERE product_code = ?', [$code])->fetch() ?: null;
    }

    /** What pages and the planner show for one tour */
    public static function card(array $r): array
    {
        return [
            'code' => $r['product_code'],
            'title' => $r['title'],
            'summary' => $r['summary'] ? mb_substr($r['summary'], 0, 160) : null,
            'photo' => $r['image_url'] ? '/media/v/' . rawurlencode($r['product_code']) : null,
            'rating' => $r['rating'] !== null && (int) $r['reviews'] > 0 ? round((float) $r['rating'], 1) : null,
            'reviews' => (int) $r['reviews'],
            'price' => $r['price_from'] !== null ? self::money((float) $r['price_from'], (string) $r['currency']) : null,
            'duration' => self::duration($r['minutes'] !== null ? (int) $r['minutes'] : null, $r['minutes_to'] !== null ? (int) $r['minutes_to'] : null),
            'minutes' => $r['minutes'] !== null ? (int) $r['minutes'] : null,
            'free_cancel' => (bool) $r['free_cancel'],
            'go' => '/go/viator?t=' . rawurlencode($r['product_code']),
        ];
    }

    /** The affiliate link for a product, with our campaign label for Viator's reports */
    public static function link(array $product, string $src): ?string
    {
        $url = (string) $product['url'];
        if (!self::isViatorUrl($url)) {
            return null;
        }
        $label = preg_replace('/[^A-Za-z0-9_-]/', '', (string) Settings::get('viator_campaign', 'inoutin'));
        if ($label !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'campaign=' . rawurlencode(substr($label . '-' . $src, 0, 100));
        }
        return $url;
    }

    /** Product photo, kept on our server so visitors' browsers never call Viator before they choose to */
    public static function cachedImage(string $code): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $code)) {
            return null;
        }
        $dir = STORAGE_PATH . '/media/v';
        $path = "{$dir}/{$code}.jpg";
        if (is_file($path) && filesize($path) > 0 && filemtime($path) > time() - 14 * 86400) {
            return $path;
        }
        $p = self::product($code);
        if (!$p || !$p['image_url'] || !self::isImageUrl((string) $p['image_url'])) {
            return is_file($path) ? $path : null;
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        [$status, $bytes] = Http::get((string) $p['image_url'], ['Accept: image/*'], 20);
        $img = $status === 200 ? @imagecreatefromstring($bytes) : false;
        if ($img === false) {
            return is_file($path) ? $path : null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $nw = min(720, $w);
        $nh = (int) round($h * $nw / max(1, $w));
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);
        imagejpeg($dst, $path . '.tmp', 78);
        imagedestroy($img);
        imagedestroy($dst);
        rename($path . '.tmp', $path);
        return $path;
    }

    public static function isViatorUrl(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        return str_starts_with($url, 'https://') && ($host === 'viator.com' || str_ends_with($host, '.viator.com'));
    }

    private static function isImageUrl(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (!str_starts_with($url, 'https://')) {
            return false;
        }
        foreach (self::IMAGE_HOSTS as $ok) {
            if ($host === $ok || str_ends_with($host, '.' . $ok)) {
                return true;
            }
        }
        return false;
    }

    public static function money(float $v, string $cur): string
    {
        return Locale::money($v, $cur);
    }

    public static function duration(?int $min, ?int $to): ?string
    {
        if ($min === null || $min <= 0) {
            return null;
        }
        $f = static fn(int $m) => $m < 60 ? $m . ' min' : ($m % 60 === 0 ? intdiv($m, 60) . ' h' : round($m / 60, 1) . ' h');
        if ($min >= 1440) {
            return round($min / 1440) . ' day' . ($min >= 2880 ? 's' : '');
        }
        return $to && $to > $min ? $f($min) . ' to ' . $f($to) : $f($min);
    }
}
