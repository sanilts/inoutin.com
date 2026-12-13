<?php
declare(strict_types=1);

namespace App\Controllers\Console;

use App\Core\DB;
use App\Core\Gate;
use App\Core\Session;
use App\Core\View;
use App\Repos\StatsReport as R;
use App\Services\Settings;

/** Reports: visitors (our own cookieless analytics), Google search (Search Console) and partner clicks */
final class AnalyticsController
{
    /** Period and filters from the address, shared by every report */
    private function scope(): array
    {
        $range = (string) ($_GET['range'] ?? '28d');
        [$from, $to, $label] = R::period($range, $_GET['from'] ?? null, $_GET['to'] ?? null);
        $f = [];
        foreach (array_keys(R::FILTERS) as $k) {
            if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
                $f[$k] = mb_substr($_GET[$k], 0, 255);
            }
        }
        [$pf, $pt] = R::previous($from, $to);
        return [$range, $from, $to, $label, $f, $pf, $pt];
    }

    public function index(): void
    {
        Gate::require('reports');
        [$range, $from, $to, $label, $f, $pf, $pt] = $this->scope();
        $metric = in_array($_GET['metric'] ?? '', ['visitors', 'visits', 'pageviews', 'bounce', 'duration'], true) ? (string) $_GET['metric'] : 'visitors';
        $dims = ['channel', 'source', 'campaign', 'country', 'device', 'browser', 'os', 'lang'];
        $data = ['summary' => R::summary($from, $to, $f), 'before' => R::summary($pf, $pt, $f),
            'series' => R::series($from, $to, $f, $metric), 'seriesBefore' => R::series($pf, $pt, $f, $metric)];
        foreach ($dims as $d) {
            $data['by'][$d] = R::breakdown($d, $from, $to, $f, $d === 'source' ? 12 : 10);
        }
        $data['partnerByChannel'] = R::partnerBy('channel', $from, $to, $f);
        $data['partnerBySource'] = R::partnerBy('source', $from, $to, $f);
        $data['pages'] = R::pages($from, $to, $f, 15);
        $data['blog'] = R::pages($from, $to, $f, 10, 'blog');
        $data['entry'] = R::ends('entry', $from, $to, $f);
        $data['exit'] = R::ends('exit', $from, $to, $f);
        $data['goals'] = R::goals($from, $to, $f);
        $data['searches'] = R::eventValues('search', $from, $to, $f);
        $data['partnerPages'] = R::eventValues('partner', $from, $to, $f, 10, true);
        $data['notfound'] = R::pages($from, $to, $f, 10, null, true);
        $data['kinds'] = DB::run("SELECT kind, COUNT(*) n FROM stats_views WHERE day BETWEEN ? AND ? GROUP BY kind", [$from, $to])->fetchAll(\PDO::FETCH_KEY_PAIR);
        View::render('console/analytics', $data + ['title' => 'Visitors | Console', 'robots' => 'noindex, nofollow', 'flash' => Session::takeFlash(),
            'range' => $range, 'from' => $from, 'to' => $to, 'label' => $label, 'f' => $f, 'metric' => $metric]);
    }

    /** GET analytics/live : the live view (JSON with ?json=1, refreshed every 10 seconds) */
    public function live(): void
    {
        Gate::require('reports');
        if (!empty($_GET['json'])) {
            View::json(R::live());
            return;
        }
        View::render('console/live', ['title' => 'Live | Console', 'robots' => 'noindex, nofollow', 'live' => R::live()]);
    }

    /** GET analytics/export?table=pages : the current report's table as CSV */
    public function export(): void
    {
        Gate::require('reports');
        [, $from, $to, , $f] = $this->scope();
        $t = (string) ($_GET['table'] ?? 'pages');
        $rows = match (true) {
            $t === 'pages' => R::pages($from, $to, $f, 5000),
            $t === 'entry', $t === 'exit' => R::ends($t, $from, $to, $f, 5000),
            $t === 'notfound' => R::pages($from, $to, $f, 5000, null, true),
            $t === 'searches' => R::eventValues('search', $from, $to, $f, 5000),
            $t === 'daily' => array_map(static fn($p) => ['day' => $p[0], 'visitors' => $p[1]], R::series($from, $to, $f, 'visitors')['points']),
            isset(R::FILTERS[$t]) && $t !== 'page' && $t !== 'entry' => R::breakdown($t, $from, $to, $f, 5000),
            default => [],
        };
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inoutin-' . preg_replace('/[^a-z]/', '', $t) . "-{$from}-to-{$to}.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // Excel reads UTF-8 with this mark
        if ($rows) {
            fputcsv($out, array_keys($rows[0]), ',', '"', '');
            foreach ($rows as $r) {
                // neutralise spreadsheet formulas in text cells
                fputcsv($out, array_map(static fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r), ',', '"', '');
            }
        }
        fclose($out);
    }

    /* ---------------------------------------------------------------- Google Search Console */
    public function search(): void
    {
        Gate::require('reports');
        [$range, $from, $to, $label] = $this->scope();
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = trim((string) ($_GET['p'] ?? ''));
        $w = 'day BETWEEN ? AND ?';
        $a = [$from, $to];
        if ($q !== '') {
            $w .= ' AND query = ?';
            $a[] = $q;
        }
        if ($page !== '') {
            $w .= ' AND page = ?';
            $a[] = $page;
        }
        $tot = static function (string $w, array $a): array {
            return DB::run("SELECT COALESCE(SUM(clicks), 0) clicks, COALESCE(SUM(impressions), 0) impressions,
                              COALESCE(SUM(position * impressions) / NULLIF(SUM(impressions), 0), 0) AS position FROM gsc_rows WHERE {$w}", $a)->fetch();
        };
        [$pf, $pt] = R::previous($from, $to);
        $aPrev = $a;
        $aPrev[0] = $pf;
        $aPrev[1] = $pt;
        $group = static function (string $col, string $w, array $a, int $limit, string $order = 'clicks DESC, impressions DESC') {
            return DB::run("SELECT {$col} AS name, SUM(clicks) clicks, SUM(impressions) impressions, SUM(clicks) / NULLIF(SUM(impressions), 0) AS ctr,
                              SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position FROM gsc_rows WHERE {$w} GROUP BY {$col} ORDER BY {$order} LIMIT {$limit}", $a)->fetchAll();
        };
        $daily = [];
        foreach (DB::run("SELECT day, SUM(clicks) c, SUM(impressions) i FROM gsc_rows WHERE {$w} GROUP BY day", $a)->fetchAll() as $r) {
            $daily[$r['day']] = [(int) $r['c'], (int) $r['i']];
        }
        $points = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
            $points[] = [date('j M', $t), $daily[date('Y-m-d', $t)][0] ?? 0, $daily[date('Y-m-d', $t)][1] ?? 0];
        }
        $last = DB::run('SELECT MAX(day) FROM gsc_rows')->fetchColumn();
        View::render('console/search-console', [
            'title' => 'Google search | Console', 'robots' => 'noindex, nofollow',
            'range' => $range, 'from' => $from, 'to' => $to, 'label' => $label, 'q' => $q, 'p' => $page,
            'tot' => $tot($w, $a), 'before' => $tot($w, $aPrev), 'points' => $points,
            'queries' => $q === '' ? $group('query', $w, $a, 25) : [],
            'pages' => $page === '' ? $group('page', $w, $a, 20) : [],
            'countries' => $group('country', $w, $a, 10), 'devices' => $group('device', $w, $a, 5),
            // close to page one and seen a lot, but rarely clicked: improve these titles and pages first
            'chances' => $q === '' ? DB::run("SELECT query AS name, SUM(clicks) clicks, SUM(impressions) impressions, SUM(clicks) / NULLIF(SUM(impressions), 0) ctr,
                                     SUM(position * impressions) / NULLIF(SUM(impressions), 0) position FROM gsc_rows WHERE {$w} GROUP BY query
                                     HAVING impressions >= 20 AND position BETWEEN 4 AND 20 ORDER BY impressions DESC LIMIT 15", $a)->fetchAll() : [],
            'last' => $last, 'configured' => Settings::isSet('gsc_service_account'),
        ]);
    }

    /* ---------------------------------------------------------------- partner clicks */
    public function partners(): void
    {
        Gate::require('reports');
        [$range, $from, $to, $label, $f, $pf, $pt] = $this->scope();
        $w = 'pc.created_at >= ? AND pc.created_at < ? + INTERVAL 1 DAY';
        $a = [$from, $to];
        $byPartner = DB::run("SELECT p.name, p.kind, COUNT(*) n FROM partner_clicks pc JOIN partners p ON p.id = pc.partner_id WHERE {$w} GROUP BY p.id ORDER BY n DESC", $a)->fetchAll();
        $bySource = DB::run("SELECT pc.source AS name, COUNT(*) n FROM partner_clicks pc WHERE {$w} GROUP BY pc.source ORDER BY n DESC LIMIT 12", $a)->fetchAll();
        $bySubject = DB::run("SELECT pc.subject_type, pc.subject_id, COUNT(*) n,
                                COALESCE(d.name, at.name, r.name) AS name,
                                CASE WHEN d.id IS NOT NULL THEN CONCAT('/destinations/', cd.slug, '/', d.slug)
                                     WHEN at.id IS NOT NULL THEN CONCAT('/things-to-do/', ca.slug, '/', at.slug)
                                     WHEN r.id IS NOT NULL THEN CONCAT('/restaurants/', cr.slug, '/', r.slug) END AS url
                              FROM partner_clicks pc
                              LEFT JOIN destinations d ON pc.subject_type IN ('destination', 'trip') AND d.id = pc.subject_id LEFT JOIN countries cd ON cd.id = d.country_id
                              LEFT JOIN attractions at ON pc.subject_type = 'attraction' AND at.id = pc.subject_id LEFT JOIN countries ca ON ca.id = at.country_id
                              LEFT JOIN restaurants r ON pc.subject_type = 'restaurant' AND r.id = pc.subject_id LEFT JOIN countries cr ON cr.id = r.country_id
                              WHERE {$w} AND pc.subject_id IS NOT NULL GROUP BY pc.subject_type, pc.subject_id ORDER BY n DESC LIMIT 15", $a)->fetchAll();
        $daily = [];
        foreach (DB::run("SELECT DATE(pc.created_at) d, COUNT(*) n FROM partner_clicks pc WHERE {$w} GROUP BY d", $a)->fetchAll() as $r) {
            $daily[$r['d']] = (int) $r['n'];
        }
        $points = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
            $points[] = [date('j M', $t), $daily[date('Y-m-d', $t)] ?? 0];
        }
        $total = array_sum(array_column($byPartner, 'n'));
        $before = (int) DB::run("SELECT COUNT(*) FROM partner_clicks pc WHERE {$w}", [$pf, $pt])->fetchColumn();
        View::render('console/partner-clicks', [
            'title' => 'Partner clicks | Console', 'robots' => 'noindex, nofollow',
            'range' => $range, 'from' => $from, 'to' => $to, 'label' => $label, 'f' => [],
            'byPartner' => $byPartner, 'bySource' => $bySource, 'bySubject' => $bySubject, 'points' => $points, 'total' => $total, 'before' => $before,
            'byChannel' => R::partnerBy('channel', $from, $to, []), 'byPage' => R::eventValues('partner', $from, $to, [], 15, true),
            'visits' => R::summary($from, $to, [])['visits'],
        ]);
    }
}
