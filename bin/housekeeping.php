<?php
declare(strict_types=1);

/*
 * Daily clean-up, run by cron (see README):
 *  - reviews rejected or removed more than 180 days ago are deleted (retention period in the privacy notice)
 *  - used or expired email links, and sign-in attempt records older than a day, are deleted
 *  - trip plans nobody kept are deleted after 30 days; Viator listings older than a day are dropped
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

$r = DB::run("DELETE FROM reviews WHERE status IN ('rejected', 'removed') AND moderated_at < UTC_TIMESTAMP() - INTERVAL 180 DAY")->rowCount();
$t = DB::run('DELETE FROM user_tokens WHERE used_at IS NOT NULL OR expires_at < UTC_TIMESTAMP()')->rowCount();
$a = DB::run('DELETE FROM auth_attempts WHERE created_at < UTC_TIMESTAMP() - INTERVAL 1 DAY')->rowCount();
$p = 0;
$keep = array_flip(DB::run('SELECT token FROM trips')->fetchAll(PDO::FETCH_COLUMN)); // facts behind a trip's overview stay while the trip does
foreach (glob(STORAGE_PATH . '/plans/*.txt') ?: [] as $f) {
    if (!isset($keep[basename($f, '.txt')]) && filemtime($f) < time() - 86400 && @unlink($f)) {
        $p++;
    }
}
$trips = DB::run('DELETE FROM trips WHERE saved_at IS NULL AND created_at < UTC_TIMESTAMP() - INTERVAL 30 DAY')->rowCount();
DB::run('DELETE FROM app_tokens WHERE expires_at < UTC_TIMESTAMP()'); // app sign-ins unused for 180 days
$idle = \App\Repos\SpamAccounts::purgeStale(14); // unconfirmed sign-ups with nothing written or saved
$bl = STORAGE_PATH . '/logs/bots.log';
if (is_file($bl)) { // keep 30 days of blocked bot attempts
    $cut = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
    $keep = array_filter((array) file($bl), static fn($l) => substr((string) $l, 0, 19) >= $cut);
    file_put_contents($bl, implode('', $keep), LOCK_EX);
}
// Viator copies are kept under a day, as Viator asks
DB::run('DELETE FROM viator_lists WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 1 DAY');
DB::run('DELETE FROM viator_products WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 2 DAY');
DB::run('DELETE FROM viator_prices WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 2 DAY');
DB::run('DELETE FROM visitor_geo WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 30 DAY');
foreach (glob(STORAGE_PATH . '/media/v/*.jpg') ?: [] as $f) {
    if (filemtime($f) < time() - 14 * 86400) {
        @unlink($f);
    }
}
DB::run('DELETE FROM route_cache WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 30 DAY');
DB::run('DELETE FROM route_usage WHERE day < UTC_DATE() - INTERVAL 90 DAY');
// visit statistics 25 months, console activity 1 year, declined blog comments 180 days
DB::run('DELETE FROM stats_views WHERE day < UTC_DATE() - INTERVAL 25 MONTH');
DB::run('DELETE FROM stats_events WHERE day < UTC_DATE() - INTERVAL 25 MONTH');
DB::run('DELETE FROM stats_visits WHERE day < UTC_DATE() - INTERVAL 25 MONTH');
DB::run('DELETE FROM console_log WHERE created_at < UTC_TIMESTAMP() - INTERVAL 1 YEAR');
DB::run("DELETE FROM post_comments WHERE status = 'declined' AND decided_at < UTC_TIMESTAMP() - INTERVAL 180 DAY");
DB::run('DELETE FROM gsc_rows WHERE day < UTC_DATE() - INTERVAL 17 MONTH');
echo gmdate('c') . " housekeeping: {$r} old declined reviews, {$t} email links, {$a} sign-in records, {$p} old plans, {$trips} unkept trips, {$idle} unconfirmed idle accounts deleted\n";
