<?php
declare(strict_types=1);

/*
 * Restaurants and cafes around each destination, from OpenStreetMap (ODbL), in one of two ways:
 *   --extract  (recommended) a whole country at a time from its Geofabrik download, filtered with osmium
 *              (apt install osmium-tool). Minutes per country, no busy servers.
 *   default    one Overpass query per destination, best-known first, with pauses as the public servers ask.
 *
 *   php bin/import-restaurants.php --extract                  the next 6 countries not done in the last 30 days
 *   php bin/import-restaurants.php --extract --countries=20   more countries at once
 *   php bin/import-restaurants.php --extract --country=IN,LK  these countries now, all their destinations
 *
 * Restaurants with a Wikidata entry get their fame (sitelinks), short description and a credited photo from there.
 *
 *   php bin/import-restaurants.php                 the next 200 destinations not done in the last 60 days
 *   php bin/import-restaurants.php --batch=500     more at once (about 5 seconds each)
 *   php bin/import-restaurants.php --country=IN    only destinations in these countries
 *   php bin/import-restaurants.php --dest=34       one destination (its id), even if done recently
 *   php bin/import-restaurants.php --keep=60       most restaurants to list per destination (default 60 for cities, 30 otherwise)
 *   php bin/import-restaurants.php --force         redo destinations even if done in the last 60 days
 *
 * Safe to re-run: restaurants are matched by their OpenStreetMap id and page addresses never change.
 * Restaurants that disappear from OpenStreetMap are removed after 180 days, unless travellers have reviewed them.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Overpass;
use App\Services\Wikidata;

$opt = getopt('', ['batch:', 'country:', 'dest:', 'keep:', 'force', 'extract', 'countries:']);
$extract = isset($opt['extract']);
$batch = max(1, min(5000, (int) ($opt['batch'] ?? 200)));
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);

$lock = fopen(STORAGE_PATH . '/import-restaurants.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    $log('Another run is still going; stopping.');
    exit(0);
}

// rivers, mountain ranges, parks and regions have no real centre to eat near; towns, beaches, islands and sights do
const EAT_CATS = "'cities', 'beaches', 'islands', 'sights'";
$where = ['d.category IN (' . EAT_CATS . ')', 'd.lat IS NOT NULL'];
$args = [];
if ($extract) {
    if (!\App\Services\OsmExtract::available()) {
        $log('osmium is not installed. Install it with: apt install -y osmium-tool');
        exit(1);
    }
    if (!isset($opt['country'])) {
        // the countries whose download is oldest (never done first), biggest first
        $codes = DB::run('SELECT c.iso2 FROM countries c WHERE c.iso2 IS NOT NULL AND (c.rest_at IS NULL OR c.rest_at < UTC_TIMESTAMP() - INTERVAL 30 DAY)
                            AND EXISTS (SELECT 1 FROM destinations d WHERE d.country_id = c.id AND d.category IN (' . EAT_CATS . '))
                          ORDER BY c.rest_at IS NOT NULL, c.rest_at, c.dest_count DESC LIMIT ' . max(1, min(250, (int) ($opt['countries'] ?? 6))))->fetchAll(PDO::FETCH_COLUMN);
        if (!$codes) {
            $log('Nothing to do: every country was done in the last 30 days.');
            exit(0);
        }
        $opt['country'] = implode(',', $codes);
    }
    $batch = 100000; // every destination in those countries
} elseif (isset($opt['dest'])) {
    $where[] = 'd.id = ?';
    $args[] = (int) $opt['dest'];
} elseif (!isset($opt['force'])) {
    $where[] = '(d.rest_at IS NULL OR d.rest_at < UTC_TIMESTAMP() - INTERVAL 60 DAY)';
}
if (isset($opt['country'])) {
    $codes = array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country']))));
    if ($codes) {
        $where[] = 'c.iso2 IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
        $args = array_merge($args, $codes);
    }
}
$dests = DB::run('SELECT d.id, d.name, d.slug, d.category, d.lat, d.lon, d.country_id, c.iso2 FROM destinations d JOIN countries c ON c.id = d.country_id
                  WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . ($extract ? 'c.dest_count DESC, c.id, ' : '') . 'd.rest_at IS NOT NULL, d.sitelinks DESC LIMIT ' . $batch, $args)->fetchAll();
if (!$dests) {
    $log($extract ? 'Nothing to do: no towns, beaches, islands or sights in those countries.' : 'Nothing to do: every destination was done in the last 60 days.');
    exit(0);
}
$log('Looking for restaurants around ' . count($dests) . ' destinations...');

$km = static function (float $a, float $b, float $c, float $d): float {
    $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($x)));
};
$cols = ['name', 'kind', 'cuisine', 'diet', 'address', 'phone', 'website', 'opening_hours', 'reservation', 'outdoor_seating', 'wheelchair', 'lat', 'lon', 'qid'];
$added = $updated = $moved = $failed = $pruned = 0;
$grid = null;
$gridCc = null;
$countryOk = [];

// a country is marked done as soon as its last destination is through, so an interrupted run resumes where it stopped
$markCountry = static function (?int $cid) use (&$countryOk): void {
    if ($cid !== null && !empty($countryOk[$cid])) {
        DB::run('UPDATE countries SET rest_at = UTC_TIMESTAMP() WHERE id = ?', [$cid]);
        unset($countryOk[$cid]);
    }
};
$errors = 0;
$gridCid = null;

foreach ($dests as $n => $d) {
  try {
    $city = $d['category'] === 'cities';
    $keep = isset($opt['keep']) ? max(5, min(200, (int) $opt['keep'])) : ($city ? 60 : 30);
    if ($extract) {
        if ($gridCc !== $d['iso2']) {
            $markCountry($gridCid);
            $gridCc = $d['iso2'];
            $gridCid = (int) $d['country_id'];
            $grid = null; // free the last country's restaurants before loading the next
            $t = microtime(true);
            $log("{$d['iso2']}: getting the country's restaurants...");
            $got = \App\Services\OsmExtract::countryGrid((string) $d['iso2'], $log);
            $grid = $got[0] ?? null;
            $countryOk[$d['country_id']] = $got !== null;
            if ($got !== null) {
                $log(sprintf('%s: %d restaurants and cafes in OpenStreetMap (%.0f s, %d MB memory)', $d['iso2'], $got[1], microtime(true) - $t, memory_get_peak_usage(true) / 1048576));
            }
            unset($got);
        }
        $els = $grid === null ? null : \App\Services\OsmExtract::near($grid, (float) $d['lat'], (float) $d['lon'], $city ? 4000 : 2500);
    } else {
        $els = Overpass::eateries((int) $d['id'], (float) $d['lat'], (float) $d['lon'], $city ? 4000 : 2500);
    }
    if ($els === null) {
        if (!$extract) { // a failed country was already reported once
            $log("  {$d['name']} (id {$d['id']}): no complete answer, left as it was");
        }
        $failed++;
        continue; // tried again on the next run
    }
    $rows = [];
    foreach ($els as $el) {
        $r = Overpass::row($el);
        if ($r === null) {
            continue;
        }
        $r['km'] = round($km((float) $d['lat'], (float) $d['lon'], $r['lat'], $r['lon']), 1);
        $r['score'] = Overpass::score($r);
        $rows[$r['osm_type'] . $r['osm_id']] = $r;
    }
    // the same Wikidata id on several places is a chain or a mistake, not fame
    $seen = array_count_values(array_filter(array_column($rows, 'qid')));
    foreach ($rows as &$r) {
        if ($r['qid'] && $seen[$r['qid']] > 1) {
            $r['qid'] = null;
            $r['score'] -= 10;
        }
    }
    unset($r);

    // fame and photos from Wikidata for the few that have an entry
    $qids = array_values(array_unique(array_filter(array_column($rows, 'qid'))));
    $wd = [];
    foreach (array_chunk($qids, 80) as $chunk) {
        $q = "#inoutin restaurants\nSELECT ?item ?sitelinks ?img ?description WHERE { VALUES ?item { wd:" . implode(' wd:', $chunk) . " }
               ?item wikibase:sitelinks ?sitelinks. OPTIONAL { ?item wdt:P18 ?img } OPTIONAL { ?item schema:description ?description FILTER(LANG(?description) = 'en') } }";
        foreach (Wikidata::sparql($q, 2) ?? [] as $b) {
            $id = Wikidata::qid($b['item']['value'] ?? '');
            $img = (string) ($b['img']['value'] ?? '');
            $wd[$id] = [
                'sitelinks' => (int) ($b['sitelinks']['value'] ?? 0),
                'description' => isset($b['description']['value']) ? mb_substr($b['description']['value'], 0, 255) : null,
                'image_file' => $img !== '' ? mb_substr(rawurldecode(basename(parse_url($img, PHP_URL_PATH) ?: '')), 0, 255) : null,
            ];
        }
    }
    foreach ($rows as &$r) {
        $w = $r['qid'] ? ($wd[$r['qid']] ?? null) : null;
        $r['sitelinks'] = $w['sitelinks'] ?? 0;
        $r['description'] = $w['description'] ?? null;
        $r['image_file'] = $r['image_file'] ?? ($w['image_file'] ?? null);
        $r['base'] = $r['score'] + min(30, $r['sitelinks']) * 2;   // what we know and how famous it is
        $r['score'] = $r['base'] - intdiv((int) $r['km'], 3);       // a little lower the further from the centre
    }
    unset($r);

    // already listed ones stay listed (and are refreshed); new ones only if they are among the best here
    $existing = [];
    foreach (DB::run('SELECT id, osm_type, osm_id, destination_id, distance_km, image_file FROM restaurants WHERE ' .
        ($rows ? '(osm_type, osm_id) IN (' . implode(',', array_fill(0, count($rows), '(?, ?)')) . ')' : '0'),
        array_merge(...array_map(static fn($r) => [$r['osm_type'], $r['osm_id']], array_values($rows)) ?: [[]]))->fetchAll() as $e) {
        $existing[$e['osm_type'] . $e['osm_id']] = $e;
    }
    uasort($rows, static fn($a, $b) => $b['score'] <=> $a['score']);
    // the best $keep worth a page are listed here; weaker ones listed before and never reviewed make way for them
    $best = array_slice(array_keys(array_filter($rows, static fn($r) => $r['base'] >= 4)), 0, $keep);
    $bestSet = array_flip($best);

    foreach ($rows as $key => $r) {
        $vals = array_map(static fn($c) => $r[$c], $cols);
        if (isset($existing[$key])) {
            $e = $existing[$key];
            $here = $e['destination_id'] === null || (int) $e['destination_id'] === (int) $d['id'] || (float) $e['distance_km'] > $r['km'] + 0.5;
            $moved += $here && (int) $e['destination_id'] !== (int) $d['id'] ? 1 : 0;
            // a changed photo loses its old credit (set before the photo itself: MySQL applies SET left to right)
            DB::run('UPDATE restaurants SET ' . implode(', ', array_map(static fn($c) => "{$c} = ?", $cols)) . ', sitelinks = ?, description = ?, seen_at = UTC_TIMESTAMP(),
                       image_author = IF(image_file <=> ?, image_author, NULL), image_license = IF(image_file <=> ?, image_license, NULL),
                       image_license_url = IF(image_file <=> ?, image_license_url, NULL), image_file = ?'
                . ($here ? ', destination_id = ?, distance_km = ?, score = ?' : '') . ' WHERE id = ?',
                array_merge($vals, [$r['sitelinks'], $r['description'], $r['image_file'], $r['image_file'], $r['image_file'], $r['image_file']],
                    $here ? [$d['id'], $r['km'], $r['score']] : [], [$e['id']]));
            $updated++;
            continue;
        }
        if (!isset($bestSet[$key])) {
            continue; // not among the best here, or not enough known about it to be worth a page
        }
        $slug = slugify($r['name']);
        foreach ([$slug, substr($slug . '-' . $d['slug'], 0, 180), substr($slug, 0, 150) . '-' . $r['osm_type'] . $r['osm_id']] as $try) {
            if (!DB::run('SELECT 1 FROM restaurants WHERE country_id = ? AND slug = ?', [$d['country_id'], $try])->fetchColumn()) {
                break;
            }
        }
        DB::run('INSERT IGNORE INTO restaurants (osm_type, osm_id, country_id, destination_id, distance_km, slug, sitelinks, description, image_file, score, '
            . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, 10 + count($cols), '?')) . ')',
            array_merge([$r['osm_type'], $r['osm_id'], $d['country_id'], $d['id'], $r['km'], $try, $r['sitelinks'], $r['description'], $r['image_file'], $r['score']], $vals));
        $added++;
    }
    $drop = DB::run('SELECT id, osm_type, osm_id FROM restaurants WHERE destination_id = ? AND rating_count = 0', [$d['id']])->fetchAll();
    $dropIds = array_column(array_filter($drop, static fn($x) => !isset($bestSet[$x['osm_type'] . $x['osm_id']])), 'id');
    if ($dropIds && count($best) >= min(10, $keep)) { // only when this answer was a full one
        $pruned += DB::run('DELETE FROM restaurants WHERE id IN (' . implode(',', array_map('intval', $dropIds)) . ')')->rowCount();
    }
    DB::run('UPDATE destinations SET rest_at = UTC_TIMESTAMP() WHERE id = ?', [$d['id']]);
    if (($n + 1) % 25 === 0) {
        $log(sprintf('  %d of %d destinations, %d restaurants added so far', $n + 1, count($dests), $added));
    }
    if (!getenv('IMPORT_FIXTURES')) {
        $extract ? usleep($qids ? 300000 : 0) : sleep(4); // be polite to the public servers
    }
  } catch (\Throwable $e) {
    // one bad record or a dropped database connection must not stop the whole run
    $errors++;
    $log("  {$d['name']} (id {$d['id']}): skipped after an error: " . mb_substr($e->getMessage(), 0, 200));
    if ($errors > 50) {
        $log('Too many errors; stopping. Destinations not reached are picked up next run.');
        break;
    }
  }
}
$markCountry($gridCid);
$log("{$added} restaurants added, {$updated} refreshed, {$pruned} weaker ones replaced, {$moved} filed under a closer destination" . ($failed ? ", {$failed} destinations to retry next time" : '') . ($errors ? ", {$errors} skipped after errors" : '') . '.');


// listed earlier under a river, range, park or region: removed unless reviewed
$off = DB::run('DELETE r FROM restaurants r JOIN destinations d ON d.id = r.destination_id WHERE d.category NOT IN (' . EAT_CATS . ') AND r.rating_count = 0')->rowCount();
if ($off) {
    $log("{$off} restaurants filed under rivers, mountain ranges, parks or regions removed.");
}

// closed for good: gone from OpenStreetMap for half a year and never reviewed
$gone = DB::run('DELETE FROM restaurants WHERE seen_at < UTC_TIMESTAMP() - INTERVAL 180 DAY AND rating_count = 0')->rowCount();
if ($gone) {
    $log("{$gone} restaurants no longer on OpenStreetMap removed.");
}

// ranks (travellers' reviews count most, then fame and how much we know) and counts
DB::run('UPDATE restaurants r JOIN (
           SELECT id, ROW_NUMBER() OVER (PARTITION BY destination_id ORDER BY score + LEAST(rating_count, 20) * COALESCE(rating_avg, 0) DESC, id) AS rd FROM restaurants
         ) x ON x.id = r.id SET r.rank_in_dest = x.rd');
DB::run('UPDATE destinations d SET rest_count = (SELECT COUNT(*) FROM restaurants r WHERE r.destination_id = d.id)');

// photo credits (a photo is shown only with its author and licence)
$files = DB::run('SELECT DISTINCT image_file FROM restaurants WHERE image_file IS NOT NULL AND image_license IS NULL')->fetchAll(PDO::FETCH_COLUMN);
if ($files) {
    $credited = 0;
    foreach (array_chunk($files, 500) as $chunk) {
        $cr = Commons::credits($chunk);
        foreach ($chunk as $file) {
            $c = $cr[$file] ?? null;
            if (!$c || $c['license'] === null) {
                DB::run('UPDATE restaurants SET image_file = NULL WHERE image_file = ?', [$file]);
                continue;
            }
            DB::run('UPDATE restaurants SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?', [$c['author'], $c['license'], $c['license_url'], $file]);
            $credited++;
        }
    }
    $log("Photo credits saved for {$credited} photos.");
}
$left = (int) DB::run('SELECT COUNT(*) FROM destinations WHERE category IN (' . EAT_CATS . ') AND lat IS NOT NULL AND rest_at IS NULL')->fetchColumn();
$log(sprintf('Done in %.1f minutes. %d destinations not looked at yet.', (microtime(true) - $t0) / 60, $left));
