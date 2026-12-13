<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Google Search Console API with a service account (no Google library needed): signs a short-lived JWT with the
 * account's private key, swaps it for an access token, then asks for search analytics rows.
 */
final class SearchConsole
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    /** @return array{ok:bool, error:?string, token:?string} */
    private static function token(): array
    {
        $json = json_decode((string) Settings::get('gsc_service_account', ''), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            return ['ok' => false, 'error' => 'The service account key is missing or is not the JSON file from Google Cloud.', 'token' => null];
        }
        $now = time();
        $b64 = static fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $b64(json_encode(['iss' => $json['client_email'], 'scope' => self::SCOPE, 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3000]));
        $key = openssl_pkey_get_private((string) $json['private_key']);
        if ($key === false || !openssl_sign("{$head}.{$claim}", $sig, $key, OPENSSL_ALGO_SHA256)) {
            return ['ok' => false, 'error' => 'The private key in the JSON could not be read.', 'token' => null];
        }
        [$code, $body] = Http::get('https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'], 30, true,
            ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "{$head}.{$claim}." . $b64($sig)]);
        $d = json_decode($body, true);
        if ($code !== 200 || empty($d['access_token'])) {
            return ['ok' => false, 'error' => 'Google refused the key: ' . ($d['error_description'] ?? $d['error'] ?? "HTTP {$code}"), 'token' => null];
        }
        return ['ok' => true, 'error' => null, 'token' => (string) $d['access_token']];
    }

    public static function property(): string
    {
        return trim((string) (Settings::get('gsc_property') ?: 'sc-domain:inoutin.com'));
    }

    /**
     * Rows for one day by query, page, country and device (paged; Google returns at most 25,000 per call).
     * @return array{ok:bool, error:?string, rows:array}
     */
    public static function day(string $date): array
    {
        $t = self::token();
        if (!$t['ok']) {
            return ['ok' => false, 'error' => $t['error'], 'rows' => []];
        }
        $url = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode(self::property()) . '/searchAnalytics/query';
        $rows = [];
        for ($start = 0; $start < 200000; $start += 25000) {
            [$code, $body] = Http::postJson($url, ['startDate' => $date, 'endDate' => $date, 'dimensions' => ['query', 'page', 'country', 'device'],
                'rowLimit' => 25000, 'startRow' => $start, 'dataState' => 'final'], ['Authorization: Bearer ' . $t['token']], 90);
            $d = json_decode($body, true);
            if ($code !== 200) {
                $msg = $d['error']['message'] ?? "HTTP {$code}";
                if ($code === 403) {
                    $msg .= ' Add the service account email as a user of the property in Search Console, and check the property name.';
                }
                return ['ok' => false, 'error' => $msg, 'rows' => []];
            }
            $got = $d['rows'] ?? [];
            $rows = array_merge($rows, $got);
            if (count($got) < 25000) {
                break;
            }
        }
        return ['ok' => true, 'error' => null, 'rows' => $rows];
    }

    /** For the Test button: can we read the property at all? */
    public static function test(): array
    {
        $t = self::token();
        if (!$t['ok']) {
            return ['ok' => false, 'message' => $t['error']];
        }
        [$code, $body] = Http::get('https://www.googleapis.com/webmasters/v3/sites', ['Authorization: Bearer ' . $t['token']], 30);
        $d = json_decode($body, true);
        $sites = array_column($d['siteEntry'] ?? [], 'siteUrl');
        if ($code !== 200) {
            return ['ok' => false, 'message' => 'Google answered HTTP ' . $code . '.'];
        }
        if (!in_array(self::property(), $sites, true)) {
            return ['ok' => false, 'message' => 'The key works, but it cannot see ' . self::property() . '. '
                . ($sites ? 'It can see: ' . implode(', ', $sites) . '.' : 'Add its email address as a user of the property in Search Console.')];
        }
        return ['ok' => true, 'message' => 'Connected to ' . self::property() . '. Data arrives with the nightly import.'];
    }
}
