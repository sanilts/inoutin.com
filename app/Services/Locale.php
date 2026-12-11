<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * The visitor's country, currency and distance units, TripAdvisor style:
 * 1. what the visitor chose at the bottom of the page (cookie inoutin_locale, set only when they choose),
 * 2. otherwise a guess from their network via IPzentra (cached per network for 30 days, IP never stored),
 * 3. otherwise the defaults from Admin, Integrations, IPzentra.
 */
final class Locale
{
    public const COOKIE = 'inoutin_locale';

    /** Currencies we can show prices in: code => [symbol, name] */
    public const CURRENCIES = [
        'USD' => ['$', 'US dollar'], 'EUR' => ['€', 'Euro'], 'GBP' => ['£', 'Pound sterling'], 'INR' => ['₹', 'Indian rupee'],
        'AUD' => ['A$', 'Australian dollar'], 'CAD' => ['C$', 'Canadian dollar'], 'SGD' => ['S$', 'Singapore dollar'],
        'AED' => ['AED ', 'UAE dirham'], 'JPY' => ['¥', 'Japanese yen'], 'CHF' => ['CHF ', 'Swiss franc'],
        'NZD' => ['NZ$', 'New Zealand dollar'], 'HKD' => ['HK$', 'Hong Kong dollar'], 'ZAR' => ['R ', 'South African rand'],
        'SEK' => ['SEK ', 'Swedish krona'], 'NOK' => ['NOK ', 'Norwegian krone'], 'DKK' => ['DKK ', 'Danish krone'],
        'BRL' => ['R$', 'Brazilian real'],
    ];

    /** Countries that use miles on road signs */
    private const MILES = ['US', 'GB', 'LR', 'MM'];

    private const BOTS = '~bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|monitor|uptime|curl|wget|python|java/|go-http|headless|lighthouse|pingdom~i';

    private static ?array $memo = null;

    /** @return array{country:?string, currency:string, units:string, source:string, chosen:bool} */
    public static function current(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $default = self::defaultCurrency();
        // 1. the visitor's own choice
        $c = (string) ($_COOKIE[self::COOKIE] ?? '');
        if (preg_match('/^([A-Z]{2}|XX)-([A-Z]{3})$/', $c, $m) && isset(self::CURRENCIES[$m[2]])) {
            $cc = $m[1] === 'XX' ? null : $m[1];
            return self::$memo = self::make($cc, $m[2], 'choice');
        }
        // 2. a guess from the network
        $geo = self::detect();
        if ($geo) {
            $cur = self::supported((string) $geo['currency']) ?? (!empty($geo['is_eu']) ? 'EUR' : $default);
            return self::$memo = self::make($geo['country'], $cur, 'ip');
        }
        return self::$memo = self::make(null, $default, 'default');
    }

    /** The currency set at Admin, Integrations, Viator: used when the visitor's country is unknown */
    public static function defaultCurrency(): string
    {
        return self::supported((string) Settings::get('viator_currency', 'USD')) ?? 'USD';
    }

    public static function country(): ?string
    {
        return self::current()['country'];
    }

    public static function currency(): string
    {
        return self::current()['currency'];
    }

    public static function supported(string $cur): ?string
    {
        $cur = strtoupper($cur);
        return isset(self::CURRENCIES[$cur]) ? $cur : null;
    }

    public static function money(float $v, string $cur): string
    {
        $sym = self::CURRENCIES[$cur][0] ?? $cur . ' ';
        $whole = in_array($cur, ['JPY', 'INR'], true) || $v >= 1000;
        return $sym . number_format($v, $whole ? 0 : 2);
    }

    /** "12 km" or "7 mi", for the visitor */
    public static function distance(float $km, int $decimals = 0): string
    {
        if (self::current()['units'] === 'mi') {
            return number_format($km * 0.621371, $decimals) . ' mi';
        }
        return number_format($km, $decimals) . ' km';
    }

    /** Regional-indicator flag for a country code (shows as letters where flags are not supported) */
    public static function flag(?string $cc): string
    {
        if ($cc === null || !preg_match('/^[A-Z]{2}$/', $cc)) {
            return '🌐';
        }
        return mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65);
    }

    public static function countryName(?string $cc): ?string
    {
        if ($cc === null) {
            return null;
        }
        static $names = [];
        if (!array_key_exists($cc, $names)) {
            try {
                $names[$cc] = DB::run('SELECT name FROM countries WHERE iso2 = ? LIMIT 1', [$cc])->fetchColumn() ?: null;
            } catch (\Throwable $e) {
                $names[$cc] = null;
            }
        }
        return $names[$cc];
    }

    /** Save the visitor's choice (country code or null for "anywhere", currency). */
    public static function choose(?string $cc, string $cur): void
    {
        $value = ($cc ?? 'XX') . '-' . $cur;
        setcookie(self::COOKIE, $value, [
            'expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => str_starts_with((string) env('APP_URL', ''), 'https://'),
        ]);
        $_COOKIE[self::COOKIE] = $value;
        self::$memo = null;
    }

    /** Go back to the automatic guess. */
    public static function forget(): void
    {
        setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        unset($_COOKIE[self::COOKIE]);
        self::$memo = null;
    }

    private static function make(?string $cc, string $cur, string $source): array
    {
        return ['country' => $cc, 'currency' => $cur, 'units' => $cc !== null && in_array($cc, self::MILES, true) ? 'mi' : 'km', 'source' => $source, 'chosen' => $source === 'choice'];
    }

    /** Country of the visitor's network: from our 30-day cache, else one IPzentra lookup. */
    private static function detect(): ?array
    {
        $ip = (string) (getenv('LOCALE_TEST_IP') ?: ($_SERVER['REMOTE_ADDR'] ?? '')); // LOCALE_TEST_IP: local tests only
        $net = self::network($ip);
        if ($net === null || !IPzentra::enabled()) {
            return null;
        }
        $hash = hash_hmac('sha256', $net, Settings::pepper(), true);
        try {
            $row = DB::run('SELECT country, currency, time_zone, is_eu FROM visitor_geo WHERE net_hash = ? AND fetched_at > UTC_TIMESTAMP() - INTERVAL 30 DAY', [$hash])->fetch();
        } catch (\Throwable $e) {
            error_log('locale: ' . $e->getMessage());
            return null;
        }
        if ($row) {
            return $row['country'] !== null ? $row : null;
        }
        if (preg_match(self::BOTS, (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'bot')) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return null;
        }
        $geo = IPzentra::lookup($ip);
        if ($geo === null) {
            return null; // off, paused or failed: try again on a later visit
        }
        try {
            DB::run('REPLACE INTO visitor_geo (net_hash, country, currency, time_zone, is_eu, fetched_at) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())',
                [$hash, $geo['country'], $geo['currency'], $geo['time_zone'], $geo['is_eu'] ? 1 : 0]);
        } catch (\Throwable $e) {
            error_log('locale: ' . $e->getMessage());
        }
        return $geo['country'] !== null ? $geo : null;
    }

    /** The visitor's network (IPv4 /24, IPv6 /48), or null for private and reserved addresses */
    private static function network(string $ip): ?string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        $bin = inet_pton($ip);
        if ($bin === false) {
            return null;
        }
        return strlen($bin) === 4 ? substr($bin, 0, 3) : substr($bin, 0, 6);
    }
}
