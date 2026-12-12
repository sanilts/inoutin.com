<?php
declare(strict_types=1);

/*
 * Download every credited photo (destinations and things to do) once into storage/media,
 * so no visitor waits for Wikimedia. Top places of every country go first. Safe to stop and re-run:
 * photos already on disk are skipped.
 *
 * Run as the web user so the files belong to it:
 *   sudo -u www-data php bin/cache-photos.php            all missing photos
 *   sudo -u www-data php bin/cache-photos.php --limit=200
 *   sudo -u www-data php bin/cache-photos.php --large=500   also the big copies for banners, best known places first
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;

$opt = getopt('', ['limit:', 'pause:', 'large:']);
$limit = isset($opt['limit']) ? max(1, (int) $opt['limit']) : PHP_INT_MAX;
$pause = (int) round(1000000 * max(0.2, (float) ($opt['pause'] ?? 0.5)));
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);

$rows = DB::run(
    "SELECT * FROM (
       SELECT 'd' AS kind, d.id, d.image_file, d.rank_in_country AS rk, c.sitelinks FROM destinations d JOIN countries c ON c.id = d.country_id
       WHERE d.image_file IS NOT NULL AND d.image_license IS NOT NULL
       UNION ALL
       SELECT 'a', a.id, a.image_file, a.rank_in_country + 3, c.sitelinks FROM attractions a JOIN countries c ON c.id = a.country_id
       WHERE a.image_file IS NOT NULL AND a.image_license IS NOT NULL
     ) t ORDER BY rk, sitelinks DESC"
)->fetchAll();

$todo = array_values(array_filter($rows, static fn($r) => !is_file(STORAGE_PATH . "/media/{$r['kind']}/{$r['id']}.jpg")));
$log(count($rows) . ' credited photos, ' . (count($rows) - count($todo)) . ' already cached, ' . count($todo) . ' to download.');

$ok = 0;
$fail = 0;
$t0 = microtime(true);
foreach (array_slice($todo, 0, $limit) as $i => $r) {
    Commons::cachedThumb((int) $r['id'], $r['image_file'], $r['kind']) ? $ok++ : $fail++;
    if (($i + 1) % 100 === 0) {
        $log(sprintf('%d done, %d failed, %.1f minutes so far', $ok, $fail, (microtime(true) - $t0) / 60));
    }
    usleep($pause);
}
$log(sprintf('Finished: %d downloaded, %d failed (failed ones are retried on the next run). %.1f minutes.', $ok, $fail, (microtime(true) - $t0) / 60));

// big copies (1600px) for banners: the best known destinations and sights
$big = isset($opt['large']) ? max(0, (int) $opt['large']) : 0;
if ($big > 0) {
    $rows = DB::run(
        "SELECT * FROM (
           SELECT 'd' AS kind, id, image_file, sitelinks FROM destinations WHERE image_file IS NOT NULL AND image_license IS NOT NULL
           UNION ALL
           SELECT 'a', id, image_file, sitelinks FROM attractions WHERE image_file IS NOT NULL AND image_license IS NOT NULL
         ) t ORDER BY sitelinks DESC LIMIT " . $big
    )->fetchAll();
    $okL = 0;
    foreach ($rows as $r) {
        if (is_file(STORAGE_PATH . "/media/{$r['kind']}/{$r['id']}-l.jpg")) {
            continue;
        }
        Commons::cachedThumb((int) $r['id'], $r['image_file'], $r['kind'], true) && $okL++;
        usleep($pause);
    }
    $log("Big copies: {$okL} downloaded for the " . count($rows) . ' best known places.');
}
