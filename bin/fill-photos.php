<?php
declare(strict_types=1);

/*
 * Find photos for destinations and things to do that show no picture.
 *
 *  1. Photos we already know but could not show yet: fetch the author and licence from Wikimedia Commons
 *     (a photo is only shown with its credit).
 *  2. Places with no photo: ask Wikidata for another free picture of the place
 *     (main image, view, night view, panorama, interior, Wikivoyage banner).
 *  3. Things to do still without one: use the lead picture of the English Wikipedia article,
 *     but only when that picture is on Wikimedia Commons with a free licence.
 *
 * Safe to stop and re-run. Then run bin/cache-photos.php to download the new photos.
 *
 *   sudo -u www-data php bin/fill-photos.php              everything
 *   sudo -u www-data php bin/fill-photos.php --limit=2000 at most 2000 places per step
 *   sudo -u www-data php bin/fill-photos.php --dry        count only, change nothing
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Http;
use App\Services\Wikidata;

$opt = getopt('', ['limit:', 'dry']);
$limit = isset($opt['limit']) ? max(1, (int) $opt['limit']) : 1000000;
$dry = isset($opt['dry']);
// maps, flags, logos and the like look wrong as a travel photo
const NOT_A_PHOTO = '/\b(map|maps|locator|location|flag|logo|seal|coat of arms|emblem|crest|diagram|plan|satellite|orthographic|globe)\b|\.svg$/i';
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);
$t0 = microtime(true);
$tables = ['destinations' => 'destinations', 'attractions' => 'things to do'];

$counts = static function () use ($tables, $log): void {
    foreach ($tables as $t => $label) {
        $r = DB::run("SELECT COUNT(*) total, SUM(image_file IS NOT NULL AND image_license IS NOT NULL) shown,
                             SUM(image_file IS NOT NULL AND image_license IS NULL) uncredited, SUM(image_file IS NULL) none FROM {$t}")->fetch();
        $log(sprintf('%s: %d in all, %d with a photo, %d waiting for a credit, %d with no photo', ucfirst($label),
            $r['total'], $r['shown'], $r['uncredited'], $r['none']));
    }
};

/** Save credits for photos that have none yet. Photos Commons says have no free licence are dropped. */
$credit = static function (string $table) use ($limit, $dry, $log): int {
    $files = DB::run("SELECT DISTINCT image_file FROM {$table} WHERE image_file IS NOT NULL AND image_license IS NULL LIMIT " . (int) $limit)
        ->fetchAll(PDO::FETCH_COLUMN);
    if (!$files || $dry) {
        return 0;
    }
    $ok = 0;
    foreach (array_chunk($files, 50) as $chunk) {
        foreach (Commons::credits($chunk) as $file => $cr) {
            if ($cr['license'] === null) {
                DB::run("UPDATE {$table} SET image_file = NULL WHERE image_file = ? AND image_license IS NULL", [$file]);
                continue;
            }
            $ok += DB::run("UPDATE {$table} SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?",
                [$cr['author'], $cr['license'], $cr['license_url'], $file])->rowCount();
        }
    }
    $log("  {$table}: credits saved for {$ok} rows");
    return $ok;
};

/** A plain Commons file name from a Wikidata image value (a Special:FilePath URL) */
$fileName = static function (string $uri): ?string {
    $name = rawurldecode((string) preg_replace('~^.*/Special:FilePath/~', '', $uri));
    $name = str_replace('_', ' ', $name);
    return $name !== '' && preg_match('/\.(jpe?g|png|webp|tiff?)$/i', $name) && !preg_match(NOT_A_PHOTO, $name) ? mb_substr($name, 0, 255) : null;
};

$log($dry ? 'Dry run: counting only.' : 'Finding photos.');
$counts();

// 1. credits for photos we already have
$log('Step 1: credits for known photos');
foreach (array_keys($tables) as $t) {
    $credit($t);
}

// 2. other free pictures from Wikidata
$log('Step 2: other pictures of the place on Wikidata');
foreach (array_keys($tables) as $t) {
    $rows = DB::run("SELECT id, qid FROM {$t} WHERE image_file IS NULL AND qid REGEXP '^Q[0-9]+$' ORDER BY id LIMIT " . (int) $limit)->fetchAll();
    $found = 0;
    foreach (array_chunk($rows, 150) as $chunk) {
        $values = implode(' ', array_map(static fn($r) => 'wd:' . $r['qid'], $chunk));
        $q = "#inoutin photos\nSELECT ?item ?p18 ?view ?night ?pano ?inside ?banner WHERE { VALUES ?item { {$values} }
              OPTIONAL { ?item wdt:P18 ?p18 } OPTIONAL { ?item wdt:P8517 ?view } OPTIONAL { ?item wdt:P3451 ?night }
              OPTIONAL { ?item wdt:P4291 ?pano } OPTIONAL { ?item wdt:P5775 ?inside } OPTIONAL { ?item wdt:P948 ?banner } }";
        $res = Wikidata::sparql($q);
        if ($res === null) {
            $log('  Wikidata did not answer; try again later.');
            break;
        }
        $pick = [];
        foreach ($res as $b) {
            $qid = Wikidata::qid($b['item']['value']);
            if (isset($pick[$qid])) {
                continue;
            }
            foreach (['p18', 'view', 'night', 'pano', 'inside', 'banner'] as $k) {
                if (!empty($b[$k]['value']) && ($f = $fileName($b[$k]['value']))) {
                    $pick[$qid] = $f;
                    break;
                }
            }
        }
        foreach ($chunk as $r) {
            if (isset($pick[$r['qid']])) {
                $found++;
                if (!$dry) {
                    DB::run("UPDATE {$t} SET image_file = ?, image_author = NULL, image_license = NULL, image_license_url = NULL WHERE id = ? AND image_file IS NULL", [$pick[$r['qid']], $r['id']]);
                }
            }
        }
        if (!getenv('IMPORT_FIXTURES')) {
            sleep(1);
        }
    }
    $log("  {$t}: " . count($rows) . " without a photo, {$found} pictures found");
    $credit($t);
}

// 3. lead pictures of English Wikipedia articles (things to do), only free Commons files
$log('Step 3: Wikipedia lead pictures for things to do');
$rows = DB::run("SELECT id, wikipedia_title FROM attractions WHERE image_file IS NULL AND wikipedia_title IS NOT NULL AND wikipedia_title <> '' ORDER BY rank_in_country LIMIT " . (int) $limit)->fetchAll();
$found = 0;
foreach (array_chunk($rows, 50) as $chunk) {
    $byTitle = [];
    foreach ($chunk as $r) {
        $byTitle[str_replace('_', ' ', $r['wikipedia_title'])][] = (int) $r['id'];
    }
    $fixture = getenv('IMPORT_FIXTURES') ? getenv('IMPORT_FIXTURES') . '/pageimages.json' : null;
    $data = $fixture ? json_decode((string) @file_get_contents($fixture), true) : Http::json('https://en.wikipedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'redirects' => 1,
        'prop' => 'pageimages', 'piprop' => 'name', 'titles' => implode('|', array_keys($byTitle)),
    ]));
    if (!is_array($data)) {
        $log('  Wikipedia did not answer; try again later.');
        break;
    }
    // follow redirects and normalised titles back to our titles
    $map = [];
    foreach (array_merge($data['query']['normalized'] ?? [], $data['query']['redirects'] ?? []) as $n) {
        $map[$n['to']] = $map[$n['from']] ?? $n['from'];
    }
    foreach ($data['query']['pages'] ?? [] as $pg) {
        $file = isset($pg['pageimage']) ? str_replace('_', ' ', (string) $pg['pageimage']) : '';
        $ours = $map[$pg['title'] ?? ''] ?? ($pg['title'] ?? '');
        if ($file === '' || !isset($byTitle[$ours]) || !preg_match('/\.(jpe?g|png|webp|tiff?)$/i', $file) || preg_match(NOT_A_PHOTO, $file)) {
            continue;
        }
        foreach ($byTitle[$ours] as $id) {
            if (!$dry) {
                DB::run('UPDATE attractions SET image_file = ?, image_author = NULL, image_license = NULL, image_license_url = NULL WHERE id = ? AND image_file IS NULL', [mb_substr($file, 0, 255), $id]);
            }
            $found++;
        }
    }
    if (!$fixture) {
        usleep(500000);
    }
}
$log('  attractions: ' . count($rows) . " without a photo, {$found} Wikipedia pictures found");
// only pictures that are on Commons with a free licence get a credit; the rest are dropped again
$credit('attractions');

if (!$dry) {
    \App\Services\NavMenu::forget();
}
$counts();
$log(sprintf('Done in %.1f minutes. Now run bin/cache-photos.php to download the new photos.', (microtime(true) - $t0) / 60));
