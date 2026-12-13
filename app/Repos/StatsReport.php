<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/**
 * Reads for the console's Visitors report. A period is [from, to] (UTC dates, inclusive); filters narrow every
 * number on the page to the same slice, so they always agree. "Visitors" adds up each day's distinct visitors,
 * because a visitor id only lasts one day (that is what keeps it anonymous).
 */
final class StatsReport
{
    /** Filters a report can take: query key => [column, label] (page is special: visits that viewed it) */
    public const FILTERS = [
        'channel' => ['v.channel', 'Channel'], 'source' => ['v.source', 'Source'], 'campaign' => ['v.campaign', 'Campaign'],
        'country' => ['v.country', 'Country'], 'device' => ['v.device', 'Device'], 'browser' => ['v.browser', 'Browser'],
        'os' => ['v.os', 'Operating system'], 'entry' => ['v.entry_path', 'Entry page'], 'lang' => ['v.lang', 'Language'],
        'page' => [null, 'Page'],
    ];

    public const RANGES = ['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '28d' => 'Last 28 days', '90d' => 'Last 90 days', '12m' => 'Last 12 months'];

    /** @return array{0:string,1:string,2:string} from, to, label */
    public static function period(string $range, ?string $from = null, ?string $to = null): array
    {
        $today = gmdate('Y-m-d');
        $ok = static fn(?string $d) => $d !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        if ($range === 'custom' && $ok($from) && $ok($to)) {
            [$a, $b] = $from <= $to ? [$from, $to] : [$to, $from];
            $b = min($b, $today);
            return [$a, $b, date('j M Y', strtotime($a)) . ' to ' . date('j M Y', strtotime($b))];
        }
        return match ($range) {
            'today' => [$today, $today, 'Today'],
            'yesterday' => [gmdate('Y-m-d', strtotime('-1 day')), gmdate('Y-m-d', strtotime('-1 day')), 'Yesterday'],
            '28d' => [gmdate('Y-m-d', strtotime('-27 days')), $today, 'Last 28 days'],
            '90d' => [gmdate('Y-m-d', strtotime('-89 days')), $today, 'Last 90 days'],
            '12m' => [gmdate('Y-m-d', strtotime('-364 days')), $today, 'Last 12 months'],
            default => [gmdate('Y-m-d', strtotime('-6 days')), $today, 'Last 7 days'],
        };
    }

    /** The same length of time just before */
    public static function previous(string $from, string $to): array
    {
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        return [gmdate('Y-m-d', strtotime($from . " -{$days} days")), gmdate('Y-m-d', strtotime($from . ' -1 day'))];
    }

    /** @return array{0:string,1:array} WHERE for visits (alias v) */
    private static function where(string $from, string $to, array $f): array
    {
        $sql = 'v.day BETWEEN ? AND ?';
        $args = [$from, $to];
        foreach ($f as $k => $val) {
            if (!isset(self::FILTERS[$k]) || $val === null || $val === '') {
                continue;
            }
            if ($k === 'page') {
                $sql .= ' AND EXISTS (SELECT 1 FROM stats_views pv WHERE pv.visit_id = v.id AND pv.path = ?)';
            } elseif ($val === '(none)') {
                $sql .= ' AND ' . self::FILTERS[$k][0] . ' IS NULL';
                continue;
            } else {
                $sql .= ' AND ' . self::FILTERS[$k][0] . ' = ?';
            }
            $args[] = (string) $val;
        }
        return [$sql, $args];
    }

    public static function summary(string $from, string $to, array $f): array
    {
        [$w, $a] = self::where($from, $to, $f);
        $s = DB::run("SELECT COUNT(DISTINCT v.day, v.visitor) AS visitors, COUNT(*) AS visits, COALESCE(SUM(v.pageviews), 0) AS pageviews,
                             COALESCE(AVG(v.pageviews = 1), 0) AS bounce, COALESCE(AVG(v.duration_s), 0) AS duration
                      FROM stats_visits v WHERE {$w}", $a)->fetch();
        $g = DB::run("SELECT COUNT(*) AS clicks, COUNT(DISTINCT e.visit_id) AS converting FROM stats_events e JOIN stats_visits v ON v.id = e.visit_id
                      WHERE e.name = 'partner' AND {$w}", $a)->fetch();
        $s['partner'] = (int) $g['clicks'];
        $s['conversion'] = (int) $s['visits'] > 0 ? (int) $g['converting'] / (int) $s['visits'] : 0;
        $s['per_visit'] = (int) $s['visits'] > 0 ? (int) $s['pageviews'] / (int) $s['visits'] : 0;
        return $s;
    }

    /** Points for the chart: by hour for a single day, by day up to 90 days, by month beyond */
    public static function series(string $from, string $to, array $f, string $metric): array
    {
        [$w, $a] = self::where($from, $to, $f);
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        $bucket = $days === 1 ? 'hour' : ($days > 120 ? 'month' : 'day');
        $key = match ($bucket) { 'hour' => 'HOUR(v.started_at)', 'month' => "DATE_FORMAT(v.day, '%Y-%m')", default => 'v.day' };
        $val = match ($metric) {
            'pageviews' => 'SUM(v.pageviews)', 'visits' => 'COUNT(*)', 'duration' => 'ROUND(AVG(v.duration_s))',
            'bounce' => 'ROUND(AVG(v.pageviews = 1) * 100)', default => 'COUNT(DISTINCT v.day, v.visitor)',
        };
        $got = [];
        foreach (DB::run("SELECT {$key} AS k, {$val} AS n FROM stats_visits v WHERE {$w} GROUP BY k", $a)->fetchAll() as $r) {
            $got[(string) $r['k']] = (float) $r['n'];
        }
        $out = [];
        if ($bucket === 'hour') {
            for ($h = 0; $h < 24; $h++) {
                $out[] = [sprintf('%02d:00', $h), $got[(string) $h] ?? 0];
            }
        } elseif ($bucket === 'month') {
            for ($t = strtotime(substr($from, 0, 7) . '-01'); $t <= strtotime($to); $t = strtotime('+1 month', $t)) {
                $out[] = [date('M Y', $t), $got[date('Y-m', $t)] ?? 0];
            }
        } else {
            for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
                $out[] = [date('j M', $t), $got[date('Y-m-d', $t)] ?? 0];
            }
        }
        return ['bucket' => $bucket, 'points' => $out];
    }

    /** Top values of a visit field: name, visitors, visits, bounce, partner clicks */
    public static function breakdown(string $dim, string $from, string $to, array $f, int $limit = 10): array
    {
        $col = self::FILTERS[$dim][0] ?? null;
        if ($col === null) {
            return [];
        }
        [$w, $a] = self::where($from, $to, $f);
        return DB::run("SELECT {$col} AS name, COUNT(DISTINCT v.day, v.visitor) AS visitors, COUNT(*) AS visits, AVG(v.pageviews = 1) AS bounce, AVG(v.duration_s) AS duration
                        FROM stats_visits v WHERE {$w} GROUP BY {$col} ORDER BY visitors DESC, visits DESC LIMIT " . (int) $limit, $a)->fetchAll();
    }

    /** Partner clicks per value of a visit field, for the conversion column */
    public static function partnerBy(string $dim, string $from, string $to, array $f): array
    {
        $col = self::FILTERS[$dim][0] ?? null;
        if ($col === null) {
            return [];
        }
        [$w, $a] = self::where($from, $to, $f);
        $out = [];
        foreach (DB::run("SELECT {$col} AS name, COUNT(*) n FROM stats_events e JOIN stats_visits v ON v.id = e.visit_id WHERE e.name = 'partner' AND {$w} GROUP BY {$col}", $a)->fetchAll() as $r) {
            $out[(string) $r['name']] = (int) $r['n'];
        }
        return $out;
    }

    /** Top pages: views, visitors, average time on page */
    public static function pages(string $from, string $to, array $f, int $limit = 10, ?string $kind = null, bool $notFound = false): array
    {
        [$w, $a] = self::where($from, $to, $f);
        $k = '';
        if ($notFound) {
            $k = " AND pv.kind = 'notfound'";
        } elseif ($kind !== null) {
            $k = ' AND pv.kind = ?';
            $a[] = $kind;
        } else {
            $k = " AND pv.kind <> 'notfound'";
        }
        return DB::run("SELECT pv.path AS name, COUNT(*) AS views, COUNT(DISTINCT v.day, v.visitor) AS visitors, AVG(NULLIF(pv.seconds, 0)) AS seconds,
                               SUM(v.entry_path = pv.path AND pv.ts = v.started_at) AS entries
                        FROM stats_views pv JOIN stats_visits v ON v.id = pv.visit_id WHERE {$w}{$k}
                        GROUP BY pv.path ORDER BY views DESC LIMIT " . (int) $limit, $a)->fetchAll();
    }

    /** Entry or exit pages */
    public static function ends(string $which, string $from, string $to, array $f, int $limit = 10): array
    {
        $col = $which === 'exit' ? 'v.exit_path' : 'v.entry_path';
        [$w, $a] = self::where($from, $to, $f);
        return DB::run("SELECT {$col} AS name, COUNT(*) AS visits, COUNT(DISTINCT v.day, v.visitor) AS visitors, AVG(v.pageviews = 1) AS bounce
                        FROM stats_visits v WHERE {$w} GROUP BY {$col} ORDER BY visits DESC LIMIT " . (int) $limit, $a)->fetchAll();
    }

    /** Counts of goal events (partner clicks, sign-ups, reviews, trips, searches, comments) */
    public static function goals(string $from, string $to, array $f): array
    {
        [$w, $a] = self::where($from, $to, $f);
        $out = [];
        foreach (DB::run("SELECT e.name, COUNT(*) AS n, COUNT(DISTINCT e.visit_id) AS visits FROM stats_events e JOIN stats_visits v ON v.id = e.visit_id
                          WHERE {$w} GROUP BY e.name", $a)->fetchAll() as $r) {
            $out[$r['name']] = ['n' => (int) $r['n'], 'visits' => (int) $r['visits']];
        }
        return $out;
    }

    /** Values of one event (partners clicked, search terms), or the pages where it happened */
    public static function eventValues(string $name, string $from, string $to, array $f, int $limit = 10, bool $byPage = false): array
    {
        [$w, $a] = self::where($from, $to, $f);
        $col = $byPage ? 'e.path' : 'e.value';
        return DB::run("SELECT COALESCE({$col}, '(unknown)') AS name, COUNT(*) AS n, COUNT(DISTINCT e.visit_id) AS visits FROM stats_events e JOIN stats_visits v ON v.id = e.visit_id
                        WHERE e.name = ? AND {$w} GROUP BY {$col} ORDER BY n DESC LIMIT " . (int) $limit, array_merge([$name], $a))->fetchAll();
    }

    /** Who is on the site in the last 5 minutes */
    public static function live(): array
    {
        $visits = DB::run('SELECT v.id, v.channel, v.source, v.country, v.device, v.last_at,
                             (SELECT pv.path FROM stats_views pv WHERE pv.visit_id = v.id ORDER BY pv.id DESC LIMIT 1) AS page
                           FROM stats_visits v WHERE v.last_at > UTC_TIMESTAMP() - INTERVAL 5 MINUTE ORDER BY v.last_at DESC LIMIT 300')->fetchAll();
        $count = static function (array $rows, string $k): array {
            $c = [];
            foreach ($rows as $r) {
                $n = (string) ($r[$k] ?? '') ?: '(none)';
                $c[$n] = ($c[$n] ?? 0) + 1;
            }
            arsort($c);
            return array_slice($c, 0, 10, true);
        };
        $views30 = DB::run('SELECT DATE_FORMAT(ts, "%H:%i") AS m, COUNT(*) n FROM stats_views WHERE ts > UTC_TIMESTAMP() - INTERVAL 30 MINUTE GROUP BY m ORDER BY m')->fetchAll();
        $countries = [];
        foreach ($count($visits, 'country') as $cc => $n) {
            $countries[$cc === '(none)' ? 'Unknown' : (\App\Services\Locale::countryName($cc) ?? $cc)] = $n;
        }
        return ['now' => count($visits), 'pages' => $count($visits, 'page'), 'sources' => $count($visits, 'channel'), 'countries' => $countries,
            'devices' => $count($visits, 'device'), 'minutes' => $views30];
    }
}
