<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Travelpayouts partner links (Links API): turns an ordinary address on a brand's site into a tracked
 * partner link for the programs joined in Travelpayouts. Results are kept for 30 days per address.
 * POST https://api.travelpayouts.com/links/v1/create, header X-Access-Token, up to 10 links, 100 requests a minute.
 */
final class Travelpayouts
{
    public static function configured(): bool
    {
        return Settings::isSet('tp_api_token') && (int) Settings::get('tp_marker', '') > 0 && (int) Settings::get('tp_project_id', '') > 0;
    }

    /** The tracked link for $url, or null if Travelpayouts cannot make one (program not joined, address not supported) */
    public static function link(string $url, string $subId = ''): ?string
    {
        if (!self::configured() || !str_starts_with($url, 'https://')) {
            return null;
        }
        $subId = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $subId), 0, 40);
        $hash = sha1($url . '|' . $subId . '|' . Settings::get('tp_project_id', ''));
        $hit = DB::run('SELECT partner_url FROM tp_links WHERE url_hash = ? AND created_at > UTC_TIMESTAMP() - INTERVAL 30 DAY', [$hash])->fetchColumn();
        if (is_string($hit) && $hit !== '') {
            return $hit;
        }
        $r = self::create([['url' => $url] + ($subId !== '' ? ['sub_id' => $subId] : [])]);
        $one = $r['links'][0] ?? null;
        if (!$one || ($one['code'] ?? '') !== 'success' || !self::isHttps((string) ($one['partner_url'] ?? ''))) {
            error_log('travelpayouts link failed for ' . parse_url($url, PHP_URL_HOST) . ': ' . ($one['message'] ?? $r['error'] ?? 'no answer'));
            return null;
        }
        $partner = mb_substr((string) $one['partner_url'], 0, 1000);
        DB::run('REPLACE INTO tp_links (url_hash, sub_id, partner_url, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())', [$hash, $subId, $partner]);
        return $partner;
    }

    /** One Links API call. Returns ['links' => [...]] or ['error' => text]. */
    public static function create(array $links): array
    {
        $base = getenv('TP_API_TEST_URL') ?: 'https://api.travelpayouts.com'; // local tests only
        [$code, $raw] = Http::postJson(rtrim($base, '/') . '/links/v1/create', [
            'trs' => (int) Settings::get('tp_project_id', ''),
            'marker' => (int) Settings::get('tp_marker', ''),
            'shorten' => false,
            'links' => array_slice($links, 0, 10),
        ], ['X-Access-Token: ' . Settings::get('tp_api_token', '')], 10);
        $data = json_decode($raw, true);
        if ($code !== 200 || !is_array($data)) {
            $msg = is_array($data) ? ($data['message'] ?? $data['error'] ?? '') : '';
            return ['error' => $code === 401 ? 'the API token was not accepted' : ('HTTP ' . $code . ($msg ? ': ' . $msg : ''))];
        }
        return ['links' => $data['result']['links'] ?? []];
    }

    /** For the admin Test buttons */
    public static function test(string $url): array
    {
        if (!self::configured()) {
            return ['ok' => false, 'message' => 'Save the Travelpayouts API token, partner ID and project ID first (Admin, Integrations, Travelpayouts).'];
        }
        $r = self::create([['url' => $url, 'sub_id' => 'admintest']]);
        if (isset($r['error'])) {
            return ['ok' => false, 'message' => 'Travelpayouts said: ' . $r['error'] . '.'];
        }
        $one = $r['links'][0] ?? [];
        if (($one['code'] ?? '') === 'success') {
            return ['ok' => true, 'message' => 'Travelpayouts made a tracked link: ' . $one['partner_url']];
        }
        $msg = (string) ($one['message'] ?? 'no link');
        if (str_contains($msg, 'not subscribed')) {
            $msg .= '. Join this brand\'s program in Travelpayouts for this project first';
        }
        return ['ok' => false, 'message' => 'Travelpayouts could not make a link for ' . parse_url($url, PHP_URL_HOST) . ': ' . $msg . '.'];
    }

    private static function isHttps(string $u): bool
    {
        return str_starts_with($u, 'https://') && filter_var($u, FILTER_VALIDATE_URL) !== false;
    }
}
