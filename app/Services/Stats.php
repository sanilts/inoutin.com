<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/**
 * Visitor statistics without cookies or stored IP addresses (in the spirit of Plausible and Fathom):
 * a visitor is a hash of today's random salt, the network address and the browser, so the same person
 * can be recognised for one day only, and the salt is thrown away at midnight UTC.
 * Bots, the console and inoutin's own team are not counted.
 */
final class Stats
{
    private const BOTS = '~bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|monitor|uptime|curl|wget|python|java/|go-http|headless|lighthouse|pingdom|scrapy|httpclient|axios|node-fetch|phantom|selenium|puppeteer|playwright~i';
    private const VISIT_GAP = 1800; // a new visit after 30 minutes away

    public const SEARCH = ['google.' => 'Google', 'bing.com' => 'Bing', 'duckduckgo.com' => 'DuckDuckGo', 'search.yahoo.' => 'Yahoo', 'yahoo.com' => 'Yahoo',
        'yandex.' => 'Yandex', 'baidu.com' => 'Baidu', 'ecosia.org' => 'Ecosia', 'search.brave.com' => 'Brave Search', 'naver.com' => 'Naver',
        'seznam.cz' => 'Seznam', 'qwant.com' => 'Qwant', 'startpage.com' => 'Startpage', 'yahoo.co.jp' => 'Yahoo Japan'];
    public const SOCIAL = ['facebook.com' => 'Facebook', 'fb.com' => 'Facebook', 'm.facebook.com' => 'Facebook', 'l.facebook.com' => 'Facebook', 'instagram.com' => 'Instagram',
        't.co' => 'X (Twitter)', 'twitter.com' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'linkedin.com' => 'LinkedIn', 'lnkd.in' => 'LinkedIn',
        'pinterest.' => 'Pinterest', 'reddit.com' => 'Reddit', 'youtube.com' => 'YouTube', 'youtu.be' => 'YouTube', 'tiktok.com' => 'TikTok',
        'whatsapp.com' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'telegram.' => 'Telegram', 't.me' => 'Telegram', 'quora.com' => 'Quora',
        'threads.net' => 'Threads', 'bsky.app' => 'Bluesky', 'snapchat.com' => 'Snapchat', 'tripadvisor.' => 'Tripadvisor'];
    public const AI = ['chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity', 'claude.ai' => 'Claude',
        'gemini.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot', 'you.com' => 'You.com', 'phind.com' => 'Phind', 'meta.ai' => 'Meta AI', 'deepseek.com' => 'DeepSeek'];
    public const MAIL = ['mail.google.com' => 'Gmail', 'outlook.live.com' => 'Outlook', 'outlook.office.com' => 'Outlook', 'mail.yahoo.com' => 'Yahoo Mail'];

    /** Should this request be counted at all? */
    public static function skip(): bool
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match(self::BOTS, $ua) || is_console()) {
            return true;
        }
        if (in_array(strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? '')), ['prefetch', 'preview'], true)) {
            return true;
        }
        $u = Auth::user();
        return $u !== null && in_array($u['role'], ['writer', 'editor', 'admin'], true); // our own team
    }

    /** Today's visitor id: changes every day, cannot be turned back into an address */
    public static function visitor(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return substr(hash('sha256', self::salt() . '|' . $ip . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . ($_SERVER['HTTP_HOST'] ?? '')), 0, 16);
    }

    private static function salt(): string
    {
        $dir = STORAGE_PATH . '/cache';
        $file = $dir . '/stats-salt-' . gmdate('Ymd');
        $s = @file_get_contents($file);
        if (is_string($s) && strlen($s) === 64) {
            return $s;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $s = bin2hex(random_bytes(32));
        if (@file_put_contents($file . '.tmp', $s) !== false) {
            @rename($file . '.tmp', $file);
        }
        $s = (string) @file_get_contents($file) ?: $s; // another request may have won the race
        foreach ((array) glob($dir . '/stats-salt-*') as $old) {
            if ($old !== $file && !str_ends_with((string) $old, '.tmp')) {
                @unlink((string) $old); // yesterday's salt is gone for good
            }
        }
        return $s;
    }

    /**
     * A page view from the beacon. $page is the address in the browser (with any utm_ tags), $ref the referring page.
     * @return ?int the view's id, so its time on page can be added when the visitor leaves
     */
    public static function view(string $page, string $ref, int $screen, string $lang, int $status = 200): ?int
    {
        if (self::skip()) {
            return null;
        }
        $u = parse_url($page);
        $path = self::cleanPath((string) ($u['path'] ?? '/'));
        if ($path === null) {
            return null;
        }
        parse_str((string) ($u['query'] ?? ''), $q);
        $visitor = self::visitor();
        $now = gmdate('Y-m-d H:i:s');
        $day = gmdate('Y-m-d');
        $visit = DB::run('SELECT id, started_at FROM stats_visits WHERE visitor = ? AND day = ? AND last_at > UTC_TIMESTAMP() - INTERVAL ' . self::VISIT_GAP . ' SECOND ORDER BY id DESC LIMIT 1',
            [$visitor, $day])->fetch();
        $refHost = self::host($ref);
        $own = $refHost !== null && self::isOwn($refHost);
        // a new campaign or outside link starts a new visit, as Google Analytics does
        $newSource = !empty($q['utm_source']) || ($refHost !== null && !$own);
        if ($visit && !$newSource) {
            DB::run('UPDATE stats_visits SET last_at = ?, exit_path = ?, pageviews = pageviews + 1, duration_s = GREATEST(duration_s, TIMESTAMPDIFF(SECOND, started_at, ?)) WHERE id = ?',
                [$now, $path, $now, $visit['id']]);
            $vid = (int) $visit['id'];
        } else {
            [$channel, $source, $medium, $campaign] = self::attribute($refHost, $own, $q);
            [$device, $browser, $os] = self::agent((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), $screen);
            DB::run('INSERT INTO stats_visits (day, visitor, started_at, last_at, entry_path, exit_path, channel, source, medium, campaign, ref_host, country, device, browser, os, lang)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$day, $visitor, $now, $now, $path, $path, $channel, $source, $medium, $campaign, $own ? null : $refHost,
                 Locale::country(), $device, $browser, $os, preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $lang) ? substr($lang, 0, 10) : null]);
            $vid = (int) DB::pdo()->lastInsertId();
        }
        DB::run('INSERT INTO stats_views (visit_id, day, ts, path, kind) VALUES (?, ?, ?, ?, ?)', [$vid, $day, $now, $path, $status === 404 ? 'notfound' : self::kind($path)]);
        return (int) DB::pdo()->lastInsertId();
    }

    /** Time spent on a page, sent when the visitor leaves it (only this visitor's own views can be changed) */
    public static function leave(int $viewId, int $seconds): void
    {
        if ($viewId <= 0 || self::skip()) {
            return;
        }
        $seconds = max(0, min(1800, $seconds));
        DB::run('UPDATE stats_views v JOIN stats_visits s ON s.id = v.visit_id SET v.seconds = ?,
                   s.duration_s = GREATEST(s.duration_s, TIMESTAMPDIFF(SECOND, s.started_at, v.ts) + ?)
                 WHERE v.id = ? AND s.visitor = ? AND v.day >= UTC_DATE() - INTERVAL 1 DAY', [$seconds, $seconds, $viewId, self::visitor()]);
    }

    /** Something worth counting: a partner click, a sign-up, a review, a trip plan, a search, a comment */
    public static function event(string $name, ?string $value = null, ?string $path = null): void
    {
        try {
            if (self::skip()) {
                return;
            }
            $visit = DB::run('SELECT id FROM stats_visits WHERE visitor = ? AND day = UTC_DATE() ORDER BY id DESC LIMIT 1', [self::visitor()])->fetchColumn();
            if ($path === null) {
                $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
                $path = self::isOwn((string) self::host($ref)) ? self::cleanPath((string) parse_url($ref, PHP_URL_PATH)) : null;
            }
            DB::run('INSERT INTO stats_events (visit_id, day, ts, name, value, path) VALUES (?, UTC_DATE(), UTC_TIMESTAMP(), ?, ?, ?)',
                [$visit ?: null, mb_substr($name, 0, 24), $value !== null ? mb_substr($value, 0, 160) : null, $path]);
        } catch (\Throwable $e) {
            error_log('stats event: ' . $e->getMessage()); // never break the page for a statistic
        }
    }

    /* ---------------------------------------------------------------- helpers */
    /** Group pages and keep private parts out: trip tokens and query strings are never stored */
    private static function cleanPath(string $p): ?string
    {
        $p = '/' . trim($p, '/');
        if (preg_match('#^/(admin|api|media|assets|go|s|signout|reset|verify)(/|$)#', $p) || str_contains($p, '..')) {
            return null;
        }
        $p = (string) preg_replace('#^/trip/[A-Za-z0-9]+(/.*)?$#', '/trip/(a trip plan)', $p);
        return mb_substr(rawurldecode($p), 0, 255);
    }

    public static function kind(string $path): string
    {
        return match (true) {
            $path === '/' => 'home',
            str_starts_with($path, '/blog') => 'blog',
            str_starts_with($path, '/restaurants/') || str_ends_with($path, '/restaurants') => 'restaurant',
            str_starts_with($path, '/things-to-do') || str_ends_with($path, '/things-to-do') => 'thing',
            str_starts_with($path, '/destinations') => 'destination',
            str_starts_with($path, '/trip') || str_starts_with($path, '/plan') => 'planner',
            str_starts_with($path, '/search') => 'search',
            default => 'page',
        };
    }

    private static function host(string $url): ?string
    {
        $h = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
        if ($h === '') {
            return null;
        }
        return mb_substr((string) preg_replace('/^(www\.|m\.)/', '', $h), 0, 120);
    }

    private static function isOwn(string $host): bool
    {
        $mine = strtolower((string) preg_replace('/^www\./', '', explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]));
        $host = explode(':', $host)[0];
        return $host !== '' && ($host === $mine || str_ends_with($host, '.' . $mine));
    }

    /** @return array{0:string,1:?string,2:?string,3:?string} channel, source, medium, campaign */
    public static function attribute(?string $refHost, bool $own, array $q): array
    {
        $src = isset($q['utm_source']) ? mb_substr(strtolower(trim((string) $q['utm_source'])), 0, 120) : null;
        $med = isset($q['utm_medium']) ? mb_substr(strtolower(trim((string) $q['utm_medium'])), 0, 60) : null;
        $camp = isset($q['utm_campaign']) ? mb_substr(trim((string) $q['utm_campaign']), 0, 120) : null;
        if (!$src && (isset($q['gclid']) || isset($q['gbraid']) || isset($q['wbraid']))) {
            [$src, $med] = ['google', 'cpc'];
        } elseif (!$src && isset($q['msclkid'])) {
            [$src, $med] = ['bing', 'cpc'];
        } elseif (!$src && isset($q['fbclid']) && !$refHost) {
            [$src, $med] = ['facebook', 'social'];
        }
        $match = static function (?string $h, array $list): ?string {
            if ($h === null) {
                return null;
            }
            foreach ($list as $needle => $name) {
                if ($h === rtrim($needle, '.') || str_contains($h . '/', $needle) || str_ends_with($h, '.' . rtrim($needle, '.'))) {
                    return $name;
                }
            }
            return null;
        };
        if ($src) {
            $m = (string) $med;
            $channel = match (true) {
                in_array($m, ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_search', 'paid-search', 'sem'], true) => 'Paid search',
                in_array($m, ['paid_social', 'paidsocial', 'paid-social', 'social_paid', 'cpm_social'], true) => 'Paid social',
                in_array($m, ['display', 'banner', 'cpm', 'programmatic'], true) => 'Display',
                in_array($m, ['email', 'e-mail', 'newsletter', 'mail'], true) => 'Email',
                in_array($m, ['social', 'social-network', 'social-media', 'sm', 'organic_social'], true) || $match($src, self::SOCIAL) !== null => 'Social',
                in_array($m, ['affiliate', 'partner', 'referral'], true) => 'Referral',
                $match($src, self::SEARCH) !== null => 'Organic search',
                default => 'Campaigns',
            };
            return [$channel, $src, $med, $camp];
        }
        if ($refHost === null || $own) {
            return ['Direct', null, null, null];
        }
        foreach ([['Organic search', self::SEARCH], ['AI assistants', self::AI], ['Social', self::SOCIAL], ['Email', self::MAIL]] as [$ch, $list]) {
            if (($name = $match($refHost, $list)) !== null) {
                return [$ch, $name, null, null];
            }
        }
        return ['Referral', $refHost, null, null];
    }

    /** @return array{0:string,1:string,2:string} device, browser, operating system */
    public static function agent(string $ua, int $screen): array
    {
        $os = match (true) {
            (bool) preg_match('/iPhone|iPod/', $ua) => 'iOS',
            (bool) preg_match('/iPad/', $ua) || (str_contains($ua, 'Macintosh') && $screen > 0 && $screen <= 1366 && str_contains($ua, 'Mobile')) => 'iPadOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };
        $browser = match (true) {
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            (bool) preg_match('/Edg(A|iOS)?\//', $ua) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/', $ua) => 'Opera',
            str_contains($ua, 'YaBrowser') => 'Yandex',
            str_contains($ua, 'UCBrowser') => 'UC Browser',
            (bool) preg_match('/FBAN|FBAV|Instagram|Line\//', $ua) => 'In-app browser',
            (bool) preg_match('/Firefox|FxiOS/', $ua) => 'Firefox',
            (bool) preg_match('/Chrome|CriOS/', $ua) => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Other',
        };
        $device = match (true) {
            $os === 'iPadOS' || (bool) preg_match('/Tablet|Nexus (7|9|10)|SM-T|Kindle|Silk/', $ua) || ($os === 'Android' && !str_contains($ua, 'Mobile')) => 'Tablet',
            (bool) preg_match('/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone/', $ua) || ($screen > 0 && $screen < 700) => 'Mobile',
            default => 'Desktop',
        };
        return [$device, $browser, $os];
    }
}
