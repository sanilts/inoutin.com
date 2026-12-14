<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Flight prices from the Travelpayouts Aviasales Data API: the cheapest fares Aviasales users found in the last
 * days (cached by Aviasales, not live), with links to a live search on Aviasales or our own White Label.
 * We never scrape anyone: every price comes from this API, and is shown as "found recently, may change".
 * https://api.travelpayouts.com/aviasales/v3/prices_for_dates and /grouped_prices, token from Travelpayouts settings.
 */
final class Flights
{
    private const CACHE_TTL = 3 * 3600;
    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'INR', 'AUD', 'CAD', 'SGD', 'AED', 'JPY', 'CNY', 'THB', 'MYR', 'IDR', 'PHP', 'NZD', 'CHF', 'SEK', 'NOK', 'DKK', 'PLN', 'BRL', 'MXN', 'ZAR', 'KRW', 'HKD', 'SAR', 'TRY', 'LKR', 'NPR', 'BDT', 'VND'];
    public const CLASSES = ['economy' => ['Economy', ''], 'comfort' => ['Premium economy', 'w'], 'business' => ['Business', 'c'], 'first' => ['First', 'f']];

    public static function configured(): bool
    {
        return Settings::isSet('tp_api_token') && \App\Repos\Partners::bySlug('aviasales') !== null;
    }

    public static function enabled(): bool
    {
        static $on = null;
        if ($on === null) {
            try {
                $p = \App\Repos\Partners::bySlug('aviasales');
                $on = $p !== null && (int) $p['enabled'] === 1 && Settings::isSet('tp_api_token')
                    && (int) DB::run('SELECT COUNT(*) FROM fl_cities WHERE flightable = 1 LIMIT 1')->fetchColumn() > 0;
            } catch (\Throwable $e) {
                $on = false; // before the migration has run
            }
        }
        return $on;
    }

    public static function currency(string $cur): string
    {
        $cur = strtoupper($cur);
        return in_array($cur, self::CURRENCIES, true) ? $cur : 'USD';
    }

    /** A city or airport by IATA code: [code, name, city name, country code, is airport, lat, lon] or null */
    /** Main airport city of the bigger travel countries, for a first-time visitor's "Cheap flights from" list */
    private const HUBS = ['IN' => 'DEL', 'GB' => 'LON', 'US' => 'NYC', 'AE' => 'DXB', 'LK' => 'CMB', 'SG' => 'SIN', 'MY' => 'KUL',
        'TH' => 'BKK', 'AU' => 'SYD', 'NZ' => 'AKL', 'CA' => 'YTO', 'DE' => 'FRA', 'FR' => 'PAR', 'IT' => 'ROM', 'ES' => 'MAD',
        'NL' => 'AMS', 'IE' => 'DUB', 'SA' => 'RUH', 'QA' => 'DOH', 'JP' => 'TYO', 'CN' => 'BJS', 'HK' => 'HKG', 'ID' => 'JKT',
        'PH' => 'MNL', 'ZA' => 'JNB', 'BR' => 'SAO', 'MX' => 'MEX', 'TR' => 'IST', 'NP' => 'KTM', 'BD' => 'DAC', 'PK' => 'KHI'];

    /** The city to show cheap flights from when this device has not searched yet: the main hub of the visitor's country */
    public static function hub(?string $country): ?array
    {
        $cc = strtoupper((string) $country);
        if (!preg_match('/^[A-Z]{2}$/', $cc)) {
            return null;
        }
        $code = self::HUBS[$cc] ?? DB::run('SELECT code FROM fl_cities WHERE country_code = ? AND flightable = 1 ORDER BY airports DESC, code LIMIT 1', [$cc])->fetchColumn();
        $p = $code ? self::place((string) $code) : null;
        return $p ? ['code' => $p['code'], 'name' => $p['city'] . ' (' . $p['code'] . ')'] : null;
    }

    public static function place(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z]{3}$/', $code)) {
            return null;
        }
        $c = DB::run('SELECT code, name, country_code, lat, lon FROM fl_cities WHERE code = ?', [$code])->fetch();
        if ($c) {
            return ['code' => $c['code'], 'name' => $c['name'], 'city' => $c['name'], 'country' => $c['country_code'], 'airport' => false, 'lat' => $c['lat'], 'lon' => $c['lon']];
        }
        $a = DB::run('SELECT a.code, a.name, a.country_code, a.lat, a.lon, c.name AS city FROM fl_airports a LEFT JOIN fl_cities c ON c.code = a.city_code WHERE a.code = ?', [$code])->fetch();
        return $a ? ['code' => $a['code'], 'name' => $a['name'], 'city' => $a['city'] ?: $a['name'], 'country' => $a['country_code'], 'airport' => true, 'lat' => $a['lat'], 'lon' => $a['lon']] : null;
    }

    /** Cities and airports for the search boxes, best match first */
    public static function suggest(string $q, int $limit = 8): array
    {
        $q = trim(mb_substr($q, 0, 60));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $code = preg_match('/^[A-Za-z]{3}$/', $q) ? strtoupper($q) : '';
        $rows = DB::run("SELECT code, name, country_code, 'city' AS t, airports, NULL AS city FROM fl_cities
                          WHERE flightable = 1 AND (code = ? OR name LIKE ?)
                         UNION ALL
                         SELECT a.code, a.name, a.country_code, 'airport' AS t, 0, c.name FROM fl_airports a LEFT JOIN fl_cities c ON c.code = a.city_code
                          WHERE a.code = ? OR a.name LIKE ? OR (a.name LIKE ? AND LENGTH(?) > 3)
                         LIMIT 60", [$code, $like, $code, $like, '%' . $like, $q])->fetchAll();
        usort($rows, static function ($a, $b) use ($code, $q) {
            $rank = static function ($r) use ($code, $q) {
                $s = 0;
                if ($r['code'] === $code) $s -= 100;
                if (mb_strtolower($r['name']) === mb_strtolower($q)) $s -= 50;
                if ($r['t'] === 'city') $s -= 10 + min(10, (int) $r['airports']) * 3;
                return $s + mb_strlen($r['name']) / 10;
            };
            return $rank($a) <=> $rank($b);
        });
        $out = [];
        foreach (array_slice($rows, 0, $limit) as $r) {
            $out[] = ['code' => $r['code'], 'name' => $r['name'], 'type' => $r['t'], 'city' => $r['city'],
                'country' => \App\Services\Locale::countryName($r['country_code']) ?? $r['country_code']];
        }
        return $out;
    }

    /** The city with an airport nearest to a point (within 250 km), for "Flights to ..." on destination pages */
    public static function nearest(float $lat, float $lon, int $km = 250): ?array
    {
        $dLat = $km / 111;
        $dLon = $km / max(10, 111 * cos(deg2rad($lat)));
        $rows = DB::run('SELECT code, name, country_code, lat, lon, airports FROM fl_cities WHERE flightable = 1 AND lat BETWEEN ? AND ? AND lon BETWEEN ? AND ?',
            [$lat - $dLat, $lat + $dLat, $lon - $dLon, $lon + $dLon])->fetchAll();
        $best = null;
        foreach ($rows as $r) {
            $d = self::km($lat, $lon, (float) $r['lat'], (float) $r['lon']);
            // a bigger airport a little further away is usually the better arrival point
            $score = $d - min(3, (int) $r['airports']) * 15;
            if ($d <= $km && ($best === null || $score < $best['score'])) {
                $best = ['code' => $r['code'], 'name' => $r['name'], 'country' => $r['country_code'], 'km' => (int) round($d), 'score' => $score];
            }
        }
        return $best;
    }

    /**
     * Cheapest fares for a route and date (YYYY-MM-DD) or month (YYYY-MM).
     * @return array{ok:bool, rows:array, error?:string}
     */
    public static function fares(string $from, string $to, string $depart, ?string $return, string $currency, bool $direct = false, int $limit = 30): array
    {
        $params = ['origin' => $from, 'destination' => $to, 'departure_at' => $depart, 'sorting' => 'price', 'direct' => $direct ? 'true' : 'false',
            'one_way' => $return === null ? 'true' : 'false', 'unique' => 'false', 'limit' => max(1, min(100, $limit)), 'page' => 1];
        if ($return !== null) {
            $params['return_at'] = $return;
        }
        $r = self::call('/aviasales/v3/prices_for_dates', $params, $currency, $from);
        if (!$r['ok']) {
            return $r;
        }
        $rows = [];
        foreach ($r['data'] as $f) {
            $row = self::row($f);
            if ($row !== null) {
                $rows[] = $row;
            }
        }
        usort($rows, static fn($a, $b) => $a['price'] <=> $b['price']);
        return ['ok' => true, 'rows' => $rows, 'currency' => $r['currency']];
    }

    /**
     * Fares for the days closest to the chosen ones, for when nothing was found for the exact dates:
     * departures up to $span days either side (and, for returns, trips of about the same length), cheapest first.
     */
    public static function nearby(string $from, string $to, string $depart, ?string $return, string $currency, bool $direct, int $span = 3): array
    {
        $d0 = strtotime($depart . ' 12:00 UTC');
        $len = $return !== null ? (int) round((strtotime($return . ' 12:00 UTC') - $d0) / 86400) : null;
        $months = [];
        foreach ([-$span, 0, $span] as $off) {
            $months[gmdate('Y-m', $d0 + $off * 86400)] = true;
        }
        $rows = [];
        $ok = false;
        foreach (array_keys($months) as $m) {
            $ret = $len !== null ? gmdate('Y-m', strtotime($m . '-15 12:00 UTC') + $len * 86400) : null;
            $r = self::fares($from, $to, $m, $ret, $currency, $direct, 100);
            if (!($r['ok'] ?? false)) {
                continue;
            }
            $ok = true;
            foreach ($r['rows'] as $row) {
                $dd = (int) round((strtotime(substr($row['depart'], 0, 10) . ' 12:00 UTC') - $d0) / 86400);
                if (abs($dd) > $span) {
                    continue;
                }
                if ($len !== null) {
                    if (!$row['return']) {
                        continue;
                    }
                    $rl = (int) round((strtotime(substr($row['return'], 0, 10) . ' 12:00 UTC') - strtotime(substr($row['depart'], 0, 10) . ' 12:00 UTC')) / 86400);
                    if (abs($rl - $len) > $span) {
                        continue;
                    }
                }
                $key = $row['depart'] . '|' . $row['return'] . '|' . $row['airline'] . '|' . $row['flight'] . '|' . $row['price'];
                $rows[$key] = $row;
            }
        }
        $rows = array_values($rows);
        usort($rows, static fn($a, $b) => $a['price'] <=> $b['price']);
        return ['ok' => $ok, 'rows' => array_slice($rows, 0, 40)];
    }

    /** Cheapest price for each day of a month: ['YYYY-MM-DD' => price] */
    public static function calendar(string $from, string $to, string $month, ?int $tripDays, string $currency): array
    {
        $params = ['origin' => $from, 'destination' => $to, 'departure_at' => $month, 'group_by' => 'departure_at'];
        if ($tripDays !== null) {
            $params['min_trip_duration'] = max(1, $tripDays);
            $params['max_trip_duration'] = max(1, $tripDays);
        }
        $r = self::call('/aviasales/v3/grouped_prices', $params, $currency, $from);
        if ($tripDays !== null && (!$r['ok'] || !$r['data'])) {
            // few travellers searched this exact trip length: take trips a few days shorter or longer
            $params['min_trip_duration'] = max(1, $tripDays - 3);
            $params['max_trip_duration'] = $tripDays + 3;
            $r = self::call('/aviasales/v3/grouped_prices', $params, $currency, $from);
        }
        $out = [];
        if ($r['ok']) {
            foreach ($r['data'] as $day => $f) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $day) && is_numeric($f['price'] ?? null)) {
                    $out[$day] = (float) $f['price'];
                }
            }
        }
        ksort($out);
        return $out;
    }

    /** Popular routes from a city: the cheapest fare to each destination found recently */
    public static function popularFrom(string $from, string $currency, int $limit = 12): array
    {
        $r = self::call('/aviasales/v3/prices_for_dates', ['origin' => $from, 'sorting' => 'route', 'unique' => 'true', 'one_way' => 'true', 'limit' => $limit, 'page' => 1], $currency, $from);
        $rows = [];
        foreach ($r['ok'] ? $r['data'] : [] as $f) {
            $row = self::row($f);
            if ($row !== null) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /** The search code Aviasales and White Labels share: BLR2012GOI27121 = from, DDMM, to, DDMM, class, adults, children, infants */
    public static function code(string $from, string $to, string $depart, ?string $return, int $adults, int $children, int $infants, string $class): ?string
    {
        if (!preg_match('/^[A-Z]{3}$/', $from) || !preg_match('/^[A-Z]{3}$/', $to) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $depart)) {
            return null;
        }
        $dm = static fn(string $d) => substr($d, 8, 2) . substr($d, 5, 2);
        $ret = $return !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $return) ? $dm($return) : '';
        $cls = self::CLASSES[$class][1] ?? '';
        return $from . $dm($depart) . $to . $ret . $cls . max(1, min(9, $adults)) . max(0, min(9, $children)) . max(0, min(9, $infants));
    }

    /** Where a live search goes: our White Label if set up, else Aviasales (tracked through Travelpayouts by /go/aviasales) */
    public static function liveUrl(string $code): string
    {
        $wl = self::whiteLabel();
        if ($wl !== null && self::whiteLabelUp($wl)) {
            return $wl . '/?flightSearch=' . rawurlencode($code);
        }
        return 'https://www.aviasales.com/search/' . rawurlencode($code);
    }

    /** The White Label address from settings, or null when none is set */
    public static function whiteLabel(): ?string
    {
        $wl = rtrim(trim((string) Settings::get('fl_wl_url', '')), '/');
        return $wl !== '' && str_starts_with($wl, 'https://') && filter_var($wl, FILTER_VALIDATE_URL) ? $wl : null;
    }

    /**
     * Whether the White Label site answers. Checked at most every 30 minutes and remembered, so a White Label
     * that is not set up yet (or goes down) sends people to Aviasales instead of a dead page.
     */
    public static function whiteLabelUp(string $wl, bool $fresh = false): bool
    {
        $file = STORAGE_PATH . '/cache/fl-wl-' . sha1($wl) . '.json';
        if (!$fresh && is_file($file) && filemtime($file) > time() - 1800) {
            return (bool) json_decode((string) file_get_contents($file), true);
        }
        $ch = curl_init($wl . '/');
        curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 4, CURLOPT_USERAGENT => 'inoutin-check']);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $up = $code >= 200 && $code < 400;
        @file_put_contents($file, json_encode($up));
        return $up;
    }

    public static function airline(string $code): string
    {
        static $memo = [];
        if (!isset($memo[$code])) {
            $memo[$code] = (string) (DB::run('SELECT name FROM fl_airlines WHERE code = ?', [$code])->fetchColumn() ?: $code);
        }
        return $memo[$code];
    }

    public static function duration(?int $min): string
    {
        if (!$min) {
            return '';
        }
        return intdiv($min, 60) . 'h ' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT) . 'm';
    }

    /** For the admin Test button */
    public static function test(): array
    {
        if (!Settings::isSet('tp_api_token')) {
            return ['ok' => false, 'message' => 'Save the Travelpayouts API token first (Integrations, Travelpayouts).'];
        }
        $r = self::call('/aviasales/v3/prices_for_dates', ['origin' => 'DEL', 'destination' => 'BOM', 'departure_at' => gmdate('Y-m', time() + 20 * 86400), 'one_way' => 'true', 'limit' => 3, 'page' => 1, 'sorting' => 'price'], 'INR', 'DEL', false);
        if (!$r['ok']) {
            return ['ok' => false, 'message' => 'Aviasales Data API said: ' . $r['error'] . '. Check that you joined the Aviasales program in Travelpayouts.'];
        }
        $p = $r['data'][0]['price'] ?? null;
        $msg = 'Flight prices work.' . ($p !== null ? ' Cheapest Delhi to Mumbai fare found recently: INR ' . number_format((float) $p) . '.' : ' No Delhi to Mumbai fares this month, but the API answered.');
        $wl = self::whiteLabel();
        if ($wl !== null) {
            $host = (string) parse_url($wl, PHP_URL_HOST);
            $msg .= self::whiteLabelUp($wl, true)
                ? " Live searches open your White Label at {$host}."
                : " Your White Label at {$host} does not answer yet, so live searches open Aviasales until it does. Finish the White Label in Travelpayouts and point {$host} at it in DNS, then test again.";
        }
        return ['ok' => true, 'message' => $msg];
    }

    /* ---------------------------------------------------------------- internals */

    private static function row(array $f): ?array
    {
        if (!is_numeric($f['price'] ?? null) || empty($f['departure_at'])) {
            return null;
        }
        $link = (string) ($f['link'] ?? '');
        return [
            'price' => (float) $f['price'],
            'airline' => (string) ($f['airline'] ?? ''),
            'flight' => (string) ($f['flight_number'] ?? ''),
            'from' => (string) ($f['origin_airport'] ?? $f['origin'] ?? ''),
            'to' => (string) ($f['destination_airport'] ?? $f['destination'] ?? ''),
            'origin' => (string) ($f['origin'] ?? ''),
            'destination' => (string) ($f['destination'] ?? ''),
            'depart' => (string) $f['departure_at'],
            'return' => !empty($f['return_at']) ? (string) $f['return_at'] : null,
            'stops' => (int) ($f['transfers'] ?? 0),
            'stops_back' => isset($f['return_transfers']) ? (int) $f['return_transfers'] : null,
            'minutes' => (int) ($f['duration_to'] ?? $f['duration'] ?? 0),
            'minutes_back' => isset($f['duration_back']) ? (int) $f['duration_back'] : null,
            // the API's own search address for this fare, only ever as a path on Aviasales
            'link' => preg_match('~^/search/[A-Za-z0-9]+(\?[A-Za-z0-9=&_.%-]*)?$~', $link) ? $link : null,
        ];
    }

    /** One Data API call, cached for 3 hours. Market: the departure country, where these fares are most complete. */
    private static function call(string $path, array $params, string $currency, string $from, bool $cache = true): array
    {
        $cur = strtolower(self::currency($currency));
        $country = strtolower((string) (self::place($from)['country'] ?? ''));
        $params += ['currency' => $cur, 'market' => preg_match('/^[a-z]{2}$/', $country) ? $country : 'us'];
        ksort($params);
        $base = rtrim(getenv('TP_API_TEST_URL') ?: 'https://api.travelpayouts.com', '/'); // local tests only
        $url = $base . $path . '?' . http_build_query($params);
        $file = STORAGE_PATH . '/cache/fl-' . sha1($url) . '.json';
        if ($cache && is_file($file) && filemtime($file) > time() - self::CACHE_TTL) {
            $hit = json_decode((string) file_get_contents($file), true);
            if (is_array($hit)) {
                return $hit;
            }
        }
        [$code, $raw] = Http::get($url, ['Accept: application/json', 'X-Access-Token: ' . Settings::get('tp_api_token', '')], 12);
        $data = json_decode((string) $raw, true);
        if ($code !== 200 || !is_array($data) || ($data['success'] ?? true) === false) {
            $msg = is_array($data) ? (string) ($data['error'] ?? $data['message'] ?? '') : '';
            if ($code !== 200) {
                error_log('flights: HTTP ' . $code . ' ' . $path . ' ' . $msg);
            }
            return ['ok' => false, 'data' => [], 'currency' => strtoupper($cur), 'error' => $code === 401 ? 'the API token was not accepted' : ('HTTP ' . $code . ($msg !== '' ? ': ' . $msg : ''))];
        }
        $out = ['ok' => true, 'data' => is_array($data['data'] ?? null) ? $data['data'] : [], 'currency' => strtoupper((string) ($data['currency'] ?? $cur))];
        if ($cache) {
            @file_put_contents($file, json_encode($out), LOCK_EX);
        }
        return $out;
    }

    private static function km(float $a, float $b, float $c, float $d): float
    {
        $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
        return 6371 * 2 * asin(min(1, sqrt($x)));
    }
}
