<?php
declare(strict_types=1);

/*
 * Daily clean-up, run by cron (see README):
 *  - reviews rejected or removed more than 180 days ago are deleted (retention period in the privacy notice)
 *  - used or expired email links, and sign-in attempt records older than a day, are deleted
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
foreach (glob(STORAGE_PATH . '/plans/*.txt') ?: [] as $f) {
    if (filemtime($f) < time() - 86400 && @unlink($f)) {
        $p++;
    }
}
DB::run('DELETE FROM route_cache WHERE fetched_at < UTC_TIMESTAMP() - INTERVAL 30 DAY');
DB::run('DELETE FROM route_usage WHERE day < UTC_DATE() - INTERVAL 90 DAY');
echo gmdate('c') . " housekeeping: {$r} old declined reviews, {$t} email links, {$a} sign-in records, {$p} old plans deleted\n";
