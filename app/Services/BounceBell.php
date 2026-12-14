<?php
declare(strict_types=1);

namespace App\Services;

/**
 * BounceBell email verification (https://bouncebell.com/api): checks a sign-up address before the account is made.
 * GET /api/v1/verify?email=... with "Authorization: Bearer KEY". Status is one of
 * valid, invalid, catch_all, unknown, disposable, role. Unknown results cost no credit.
 * If BounceBell cannot be reached, has no credit left, or the key is wrong, sign-up carries on (it never locks people out).
 * Each address's result is cached for 30 days, keyed by a hash, so a retry does not spend another credit.
 */
final class BounceBell
{
    private const BASE = 'https://bouncebell.com/api/v1';
    private const PAUSE_FILE = '/cache/bouncebell-pause';
    public const STATUSES = ['valid', 'invalid', 'catch_all', 'unknown', 'disposable', 'role'];

    public static function enabled(): bool
    {
        return Settings::get('bouncebell_mode', 'off') === 'on' && Settings::isSet('bouncebell_key');
    }

    /** Statuses that may sign up (from the setting; valid and unknown by default) */
    public static function allowed(): array
    {
        $list = array_intersect(explode(',', (string) Settings::get('bouncebell_allow', 'valid,unknown')), self::STATUSES);
        return $list ?: ['valid', 'unknown'];
    }

    /**
     * Checks an address for sign-up.
     * @return array{allow:bool, status:?string, message:string, suggestion:?string}
     */
    public static function signupCheck(string $email): array
    {
        $ok = ['allow' => true, 'status' => null, 'message' => '', 'suggestion' => null];
        if (!self::enabled() || self::paused()) {
            return $ok;
        }
        $r = self::verify($email);
        if ($r === null) {
            return $ok; // no answer: let the person in, the confirmation email still proves the address
        }
        $status = $r['status'];
        if (in_array($status, self::allowed(), true)) {
            return ['allow' => true, 'status' => $status] + $ok;
        }
        $tip = $r['did_you_mean'] && strcasecmp($r['did_you_mean'], $email) !== 0 ? $r['did_you_mean'] : null;
        $msg = [
            'invalid'    => 'This email address cannot receive mail. Please check it for typos.',
            'disposable' => 'Temporary inboxes are not accepted. Please use an email address you will keep.',
            'role'       => 'Please use your own email address rather than a shared one like info@ or admin@.',
            'catch_all'  => 'We could not confirm that this email address exists. Please use another address.',
            'unknown'    => 'We could not confirm that this email address exists. Please use another address.',
            'valid'      => 'Please use another email address.',
        ][$status] ?? 'Please use another email address.';
        return ['allow' => false, 'status' => $status, 'message' => $msg, 'suggestion' => $tip];
    }

    /**
     * One check, cached. Returns ['status', 'reason', 'did_you_mean'] or null when there is no usable answer.
     */
    public static function verify(string $email, float $timeout = 12.0): ?array
    {
        $email = trim($email);
        $cacheFile = STORAGE_PATH . '/cache/bb-' . substr(hash_hmac('sha256', strtolower($email), Settings::pepper()), 0, 32) . '.json';
        if (is_file($cacheFile) && filemtime($cacheFile) > time() - 30 * 86400) {
            $c = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($c) && isset($c['status'])) {
                return $c;
            }
        }
        [$code, $d] = self::call('/verify?email=' . rawurlencode($email) . '&timeout=8', $timeout);
        if ($code !== 200 || !is_array($d) || !in_array($d['status'] ?? '', self::STATUSES, true)) {
            $err = (string) ($d['error'] ?? '');
            if (in_array($code, [401, 403], true) || in_array($err, ['invalid_key', 'email_not_confirmed'], true)) {
                self::pause(3600, $err ?: (string) $code);
            } elseif ($code === 402 || $err === 'no_credits') {
                self::pause(1800, 'no_credits');
            } elseif ($code === 429) {
                self::pause(60, 'rate_limited');
            } elseif ($code === 0 || $code >= 500) {
                self::pause(120, 'unavailable');
            }
            if ($code !== 0 || $err !== '') {
                error_log('bouncebell: ' . $code . ' ' . $err);
            }
            return null;
        }
        $out = ['status' => (string) $d['status'], 'reason' => (string) ($d['reason'] ?? ''), 'did_you_mean' => is_string($d['did_you_mean'] ?? null) ? mb_substr($d['did_you_mean'], 0, 190) : null];
        if ($out['status'] !== 'unknown') { // unknown can change on a later try, so it is not kept
            if (!is_dir(dirname($cacheFile))) {
                @mkdir(dirname($cacheFile), 0775, true);
            }
            @file_put_contents($cacheFile, json_encode($out), LOCK_EX);
        }
        return $out;
    }

    /** Console test: check one address and say what sign-up would do */
    public static function test(string $email): array
    {
        if (!Settings::isSet('bouncebell_key')) {
            return ['ok' => false, 'message' => 'Save a BounceBell API key first.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Enter an email address to test with.'];
        }
        @unlink(STORAGE_PATH . self::PAUSE_FILE);
        [$code, $d] = self::call('/verify?email=' . rawurlencode($email) . '&timeout=10', 15.0);
        if ($code === 200 && is_array($d) && isset($d['status'])) {
            $allowed = in_array($d['status'], self::allowed(), true);
            return ['ok' => true, 'message' => 'BounceBell works: ' . $email . ' is ' . str_replace('_', '-', (string) $d['status'])
                . (!empty($d['reason']) ? ' (' . str_replace('_', ' ', (string) $d['reason']) . ')' : '')
                . '. Sign-up would ' . ($allowed ? 'accept' : 'refuse') . ' it.'
                . (Settings::get('bouncebell_mode', 'off') === 'on' ? '' : ' Set "Use it" to On to start checking sign-ups.')];
        }
        $why = [
            'invalid_key' => 'the key is wrong or revoked',
            'no_credits' => 'the BounceBell account has no credits left',
            'email_not_confirmed' => 'the BounceBell account email is not confirmed yet',
            'rate_limited' => 'too many checks at once; try again in a second',
        ][(string) ($d['error'] ?? '')] ?? ($code === 0 ? 'BounceBell did not answer' : 'BounceBell answered ' . $code);
        return ['ok' => false, 'message' => 'BounceBell test failed: ' . $why . '.'];
    }

    /** @return array{0:int,1:?array} */
    private static function call(string $path, float $timeout): array
    {
        $base = getenv('BOUNCEBELL_API_TEST_URL') ?: self::BASE; // local tests only
        $ch = curl_init(rtrim($base, '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 3000,
            CURLOPT_TIMEOUT_MS => (int) ($timeout * 1000),
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . (string) Settings::get('bouncebell_key', ''), 'Accept: application/json'],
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
        error_log("bouncebell paused {$seconds}s: {$why}");
    }
}
