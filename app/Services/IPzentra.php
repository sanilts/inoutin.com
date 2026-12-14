<?php
declare(strict_types=1);

namespace App\Services;

/**
 * IPzentra IP lookup (https://ipzentra.com/docs): country, currency and time zone of a visitor's network.
 * Called at most once per network a month (see Locale), with a short timeout so a slow answer never holds a page up.
 * After an error that will not clear by itself (bad key, no plan, rate limit) lookups pause for a while.
 */
final class IPzentra
{
    private const BASE = 'https://api.ipzentra.com';
    private const PAUSE_FILE = '/cache/ipzentra-pause';

    public static function enabled(): bool
    {
        return Settings::get('ipzentra_mode', 'off') === 'on' && Settings::isSet('ipzentra_key');
    }

    /**
     * Look up one address. Returns null when off, paused, or the answer is unusable.
     * @return array{country:?string, currency:?string, time_zone:?string, is_eu:bool}|null
     */
    public static function lookup(string $ip, float $timeout = 1.5): ?array
    {
        if (!self::enabled() || self::paused() || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        [$code, $data] = self::call('/v1/' . rawurlencode($ip), $timeout);
        if ($code !== 200 || !is_array($data)) {
            if (in_array($code, [401, 402, 403], true)) {
                self::pause(3600, (string) ($data['error'] ?? $code));
            } elseif ($code === 429) {
                self::pause(600, 'rate_limited');
            } elseif ($code === 0 || $code >= 500) {
                self::pause(120, 'unavailable');
            }
            return null;
        }
        $cc = strtoupper((string) ($data['country_code'] ?? ''));
        $cur = strtoupper((string) ($data['currency_code'] ?? ''));
        return [
            'country' => preg_match('/^[A-Z]{2}$/', $cc) ? $cc : null,
            'currency' => preg_match('/^[A-Z]{3}$/', $cur) ? $cur : null,
            'time_zone' => is_string($data['time_zone'] ?? null) ? mb_substr($data['time_zone'], 0, 64) : null,
            'is_eu' => !empty($data['is_eu']),
        ];
    }

    /**
     * Why an address looks risky for a sign-up (Tor, an open proxy, a data centre, or IPzentra's own high risk),
     * or null when it looks fine, IPzentra is off, or the plan does not include these checks (they come back null on the Free plan).
     */
    public static function risk(string $ip, float $timeout = 2.0): ?string
    {
        if (!self::enabled() || self::paused() || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        [$code, $d] = self::call('/v1/' . rawurlencode($ip), $timeout);
        if ($code !== 200 || !is_array($d)) {
            return null;
        }
        if (($d['is_tor'] ?? null) === true) {
            return 'Tor network';
        }
        if (($d['is_proxy'] ?? null) === true) {
            return 'proxy';
        }
        if (($d['is_hosting'] ?? null) === true) {
            return 'data centre' . (!empty($d['hosting_provider']) ? ' (' . mb_substr((string) $d['hosting_provider'], 0, 40) . ')' : '');
        }
        if (($d['risk'] ?? null) === 'high') {
            return 'high-risk network';
        }
        return null;
    }

    /** Admin test: look up a well-known public address. */
    public static function test(): array
    {
        if (!Settings::isSet('ipzentra_key')) {
            return ['ok' => false, 'message' => 'Save an IPzentra API key first.'];
        }
        @unlink(STORAGE_PATH . self::PAUSE_FILE);
        [$code, $data] = self::call('/v1/8.8.8.8', 8.0);
        if ($code === 200 && is_array($data) && !empty($data['country_code'])) {
            return ['ok' => true, 'message' => 'IPzentra works: 8.8.8.8 is in ' . ($data['country_name'] ?? $data['country_code']) . ' (currency ' . ($data['currency_code'] ?? 'unknown') . ').'
                . (Settings::get('ipzentra_mode', 'off') === 'on' ? '' : ' Set "Use it" to On to start using it.')];
        }
        $why = [
            'invalid_key' => 'the key is wrong or revoked',
            'key_expired' => 'the key has expired',
            'subscription_required' => 'the account has no plan with API access',
            'ip_not_allowed' => "this server's IP address is not in the key's allowed server IPs",
            'origin_not_allowed' => 'the key is a browser key; create a server key',
            'browser_only_key' => 'the key is a browser key; create a server key',
            'rate_limited' => 'the daily or per-second limit is used up; try again later',
        ][(string) ($data['error'] ?? '')] ?? ($code === 0 ? 'IPzentra did not answer' : 'IPzentra answered ' . $code);
        return ['ok' => false, 'message' => 'IPzentra test failed: ' . $why . '.'];
    }

    /** @return array{0:int,1:?array} */
    private static function call(string $path, float $timeout): array
    {
        $base = getenv('IPZENTRA_API_TEST_URL') ?: self::BASE; // local tests only
        $ch = curl_init(rtrim($base, '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => (int) min(1000, $timeout * 1000),
            CURLOPT_TIMEOUT_MS => (int) ($timeout * 1000),
            CURLOPT_HTTPHEADER => ['X-Api-Key: ' . (string) Settings::get('ipzentra_key', ''), 'Accept: application/json'],
            CURLOPT_USERAGENT => Http::UA,
            CURLOPT_NOSIGNAL => true,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($body === false) {
            return [0, null];
        }
        $data = json_decode((string) $body, true);
        return [$code, is_array($data) ? $data : null];
    }

    private static function paused(): bool
    {
        $f = STORAGE_PATH . self::PAUSE_FILE;
        return is_file($f) && (int) @file_get_contents($f) > time();
    }

    private static function pause(int $seconds, string $why): void
    {
        $f = STORAGE_PATH . self::PAUSE_FILE;
        if (!is_dir(dirname($f))) {
            @mkdir(dirname($f), 0775, true);
        }
        @file_put_contents($f, (string) (time() + $seconds));
        error_log('ipzentra: paused ' . $seconds . 's (' . $why . ')');
    }
}
