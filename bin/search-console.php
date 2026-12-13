<?php
declare(strict_types=1);

/*
 * Imports Google Search Console data (searches, pages, countries, devices) into the console's Google search report.
 * Google's figures settle two to three days late, so each run refreshes the last 5 days.
 *
 *   php bin/search-console.php              the last 5 days (nightly cron)
 *   php bin/search-console.php --days=480   go back up to 16 months (first run)
 * Safe to re-run: each day is replaced as a whole.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\SearchConsole;
use App\Services\Settings;

$opt = getopt('', ['days:']);
$days = max(1, min(490, (int) ($opt['days'] ?? 5)));
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);
if (!Settings::isSet('gsc_service_account')) {
    $log('No Search Console key saved (console, Integrations, Google Search Console data). Nothing to do.');
    exit(0);
}
$total = 0;
for ($i = $days + 1; $i >= 2; $i--) { // today and yesterday are never ready
    $date = gmdate('Y-m-d', strtotime("-{$i} days"));
    $r = SearchConsole::day($date);
    if (!$r['ok']) {
        $log("{$date}: {$r['error']}");
        exit(1);
    }
    DB::pdo()->beginTransaction();
    DB::run('DELETE FROM gsc_rows WHERE day = ?', [$date]);
    foreach ($r['rows'] as $row) {
        [$q, $page, $country, $device] = array_map('strval', $row['keys'] ?? ['', '', '', '']);
        $q = mb_substr($q, 0, 255);
        $page = mb_substr($page, 0, 255);
        $country = substr(strtolower($country), 0, 3);
        $device = substr(strtolower($device), 0, 8);
        DB::run('INSERT INTO gsc_rows (day, query, page, country, device, clicks, impressions, position, qhash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE clicks = clicks + VALUES(clicks), impressions = impressions + VALUES(impressions)',
            [$date, $q, $page, $country, $device, (int) $row['clicks'], (int) $row['impressions'], round((float) $row['position'], 2),
             md5("{$q}\n{$page}\n{$country}\n{$device}", true)]);
    }
    DB::pdo()->commit();
    $total += count($r['rows']);
    if ($days > 10 && $i % 30 === 0) {
        $log("  up to {$date}, {$total} rows so far");
    }
}
$log("Search Console: {$total} rows for {$days} days imported.");
