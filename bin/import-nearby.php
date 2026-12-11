<?php
declare(strict_types=1);

/*
 * More things to do around each destination: parks, gardens, markets, museums, temples, forts, viewpoints,
 * beaches and other sights within a short distance, including less famous ones the country-wide import
 * leaves out. One small Wikidata (CC0) query per destination, best-known destinations first.
 *
 *   php bin/import-nearby.php                  the next 300 destinations not done in the last 90 days
 *   php bin/import-nearby.php --batch=1000     more at once (about 2 seconds each)
 *   php bin/import-nearby.php --country=IN     only destinations in these countries
 *   php bin/import-nearby.php --dest=34        one destination (its id), even if done recently
 *   php bin/import-nearby.php --keep=40        most places to add per destination (default 30)
 *
 * Run nightly by cron until every destination is done; then it only refreshes old ones.
 * Safe to re-run: places are matched by their Wikidata id and page addresses never change.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Wikidata;
use App\Services\WikidataAttractions as WA;

$opt = getopt('', ['batch:', 'country:', 'dest:', 'keep:']);
$batch = max(1, min(5000, (int) ($opt['batch'] ?? 300)));
$keep = max(5, min(100, (int) ($opt['keep'] ?? 30)));
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);

$lock = fopen(STORAGE_PATH . '/import-nearby.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    $log('Another run is still going; stopping.');
    exit(0);
}

$countryQid = [];
foreach (DB::run('SELECT id, qid, iso2 FROM countries')->fetchAll() as $c) {
    $countryQid[$c['qid']] = (int) $c['id'];
}
$isDest = array_flip(DB::run('SELECT qid FROM destinations')->fetchAll(PDO::FETCH_COLUMN));

$where = ["d.category <> 'regions'", 'd.lat IS NOT NULL'];
$args = [];
if (isset($opt['dest'])) {
    $where[] = 'd.id = ?';
    $args[] = (int) $opt['dest'];
} else {
    $where[] = '(d.nearby_at IS NULL OR d.nearby_at < UTC_TIMESTAMP() - INTERVAL 90 DAY)';
}
if (isset($opt['country'])) {
    $codes = array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country']))));
    if ($codes) {
        $where[] = 'c.iso2 IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
        $args = array_merge($args, $codes);
    }
}
$dests = DB::run('SELECT d.id, d.qid, d.name, d.category, d.lat, d.lon, d.country_id FROM destinations d JOIN countries c ON c.id = d.country_id
                  WHERE ' . implode(' AND ', $where) . ' ORDER BY d.nearby_at IS NOT NULL, d.sitelinks DESC LIMIT ' . $batch, $args)->fetchAll();
if (!$dests) {
    $log('Nothing to do: every destination was done in the last 90 days.');
    exit(0);
}
$log('Looking around ' . count($dests) . ' destinations...');

$km = static function (float $a, float $b, float $c, float $d): float {
    $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($x)));
};
$added = 0;
$moved = 0;
$failed = 0;
foreach ($dests as $n => $d) {
    $radius = $d['category'] === 'cities' ? 12.0 : 7.0;
    $rows = Wikidata::sparql(WA::nearbyQuery($d['qid'], (float) $d['lat'], (float) $d['lon'], $radius), 2);
    if ($rows === null) {
        $failed++;
        continue; // tried again on the next run
    }
    // one entry per place, with the highest-priority type it has
    $items = [];
    foreach ($rows as $r) {
        $q = Wikidata::qid($r['item']['value'] ?? '');
        $type = Wikidata::qid($r['type']['value'] ?? '');
        $info = WA::classInfo($type);
        $name = (string) ($r['name']['value'] ?? '');
        if ($q === '' || !$info || $name === '' || preg_match('/^Q\d+$/', $name) || isset($isDest[$q])) {
            continue;
        }
        $sl = (int) ($r['sitelinks']['value'] ?? 0);
        $whs = !empty($r['whs']['value']);
        if ($sl < WA::nearbyMin($type) && !$whs) {
            continue;
        }
        if (isset($items[$q]) && $items[$q]['prio'] <= $info[2]) {
            $items[$q]['labels'][] = $info[1];
            continue;
        }
        $pt = Wikidata::point($r['coords']['value'] ?? '');
        if ($pt['lat'] === null) {
            continue;
        }
        $img = (string) ($r['img']['value'] ?? '');
        $site = (string) ($r['website']['value'] ?? '');
        $items[$q] = [
            'qid' => $q, 'prio' => $info[2], 'category' => $info[0], 'labels' => array_merge([$info[1]], $items[$q]['labels'] ?? []),
            'country' => $countryQid[Wikidata::qid($r['country']['value'] ?? '')] ?? (int) $d['country_id'],
            'name' => mb_substr($name, 0, 190), 'sitelinks' => $sl, 'heritage' => $whs ? 1 : 0,
            'description' => isset($r['description']['value']) ? mb_substr($r['description']['value'], 0, 255) : null,
            'wikipedia' => isset($r['wp']['value']) ? mb_substr($r['wp']['value'], 0, 255) : null,
            'website' => preg_match('~^https?://~i', $site) && strlen($site) <= 255 ? $site : null,
            'image_file' => $img !== '' ? mb_substr(rawurldecode(basename(parse_url($img, PHP_URL_PATH) ?: '')), 0, 255) : null,
            'km' => round($km((float) $d['lat'], (float) $d['lon'], $pt['lat'], $pt['lon']), 1),
        ] + $pt;
    }
    // the best known first, and only places in this destination's country
    $items = array_values(array_filter($items, static fn($i) => $i['country'] === (int) $d['country_id']));
    usort($items, static fn($a, $b) => [$b['heritage'], $b['sitelinks'], -$b['km']] <=> [$a['heritage'], $a['sitelinks'], -$a['km']]);
    $items = array_slice($items, 0, $keep);

    foreach ($items as $it) {
        $prev = DB::run('SELECT id, destination_id, distance_km FROM attractions WHERE qid = ?', [$it['qid']])->fetch();
        $label = mb_substr(implode(', ', array_slice(array_unique($it['labels']), 0, 2)), 0, 190);
        if ($prev) {
            // already listed: file it here only if this destination is closer than where it is now
            if ($prev['destination_id'] === null || ($prev['distance_km'] !== null && (float) $prev['distance_km'] > $it['km'] + 0.5)) {
                DB::run('UPDATE attractions SET destination_id = ?, distance_km = ? WHERE id = ?', [$d['id'], $it['km'], $prev['id']]);
                $moved++;
            }
            continue;
        }
        $slug = slugify($it['name']);
        if (DB::run('SELECT 1 FROM attractions WHERE country_id = ? AND slug = ?', [$it['country'], $slug])->fetchColumn()) {
            $slug .= '-' . strtolower($it['qid']);
        }
        DB::run('INSERT IGNORE INTO attractions (qid, country_id, destination_id, distance_km, name, slug, description, category, type_label, heritage, lat, lon, sitelinks, wikipedia_title, website, image_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $it['qid'], $it['country'], $d['id'], $it['km'], $it['name'], $slug, $it['description'], $it['category'], $label ?: null,
            $it['heritage'], $it['lat'], $it['lon'], $it['sitelinks'], $it['wikipedia'], $it['website'], $it['image_file'],
        ]);
        $added++;
    }
    DB::run('UPDATE destinations SET nearby_at = UTC_TIMESTAMP() WHERE id = ?', [$d['id']]);
    if (($n + 1) % 25 === 0) {
        $log(sprintf('  %d of %d destinations, %d places added so far', $n + 1, count($dests), $added));
    }
    if (!getenv('IMPORT_FIXTURES')) {
        usleep(1200000); // be polite to the public query service
    }
}
$log("{$added} new things to do added, {$moved} filed under a closer destination" . ($failed ? ", {$failed} destinations to retry next time" : '') . '.');

// ranks and counts
DB::run('UPDATE attractions a JOIN (
           SELECT id, ROW_NUMBER() OVER (PARTITION BY country_id ORDER BY sitelinks * (5 + heritage) DESC, id) AS rc,
                  ROW_NUMBER() OVER (PARTITION BY destination_id ORDER BY sitelinks * (5 + heritage) DESC, id) AS rd
           FROM attractions
         ) r ON r.id = a.id SET a.rank_in_country = r.rc, a.rank_in_dest = r.rd');
DB::run('UPDATE countries c SET attr_count = (SELECT COUNT(*) FROM attractions a WHERE a.country_id = c.id)');
DB::run('UPDATE destinations d SET attr_count = (SELECT COUNT(*) FROM attractions a WHERE a.destination_id = d.id)');

// photo credits for the new photos (a photo is shown only with its author and licence)
$files = DB::run('SELECT DISTINCT image_file FROM attractions WHERE image_file IS NOT NULL AND image_license IS NULL')->fetchAll(PDO::FETCH_COLUMN);
if ($files) {
    $credited = 0;
    foreach (array_chunk($files, 500) as $chunk) {
        foreach (Commons::credits($chunk) as $file => $cr) {
            if ($cr['license'] === null) {
                DB::run('UPDATE attractions SET image_file = NULL WHERE image_file = ?', [$file]);
                continue;
            }
            DB::run('UPDATE attractions SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?',
                [$cr['author'], $cr['license'], $cr['license_url'], $file]);
            $credited++;
        }
    }
    $log("Photo credits saved for {$credited} photos.");
}
$left = (int) DB::run("SELECT COUNT(*) FROM destinations WHERE category <> 'regions' AND lat IS NOT NULL AND nearby_at IS NULL")->fetchColumn();
$log(sprintf('Done in %.1f minutes. %d destinations not looked at yet.', (microtime(true) - $t0) / 60, $left));
