<?php
declare(strict_types=1);

/*
 * Import things to do (attractions) from Wikidata (CC0), file each one under its nearest
 * destination, then fetch photo credits from Wikimedia Commons. Run bin/import-destinations.php first.
 *
 *   php bin/import-attractions.php                  everything (about 15 to 30 minutes)
 *   php bin/import-attractions.php --country=IN,LK  save only these countries (still downloads all types)
 *   php bin/import-attractions.php --limit=400      keep more per country (default 250)
 *   php bin/import-attractions.php --refresh        download again even if today's download is saved
 *   php bin/import-attractions.php --assign-only    only re-file saved attractions under destinations
 *   php bin/import-attractions.php --credits-only   only fill missing photo credits
 *
 * Each type's download is saved in storage/import for 24 hours, so a stopped run picks up where it left off.
 * Safe to re-run: rows are updated in place and page URLs never change once created.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Wikidata;
use App\Services\WikidataAttractions as WA;

ini_set('memory_limit', '1024M');
$opt = getopt('', ['country:', 'limit:', 'refresh', 'assign-only', 'credits-only']);
$limit = max(10, min(1000, (int) ($opt['limit'] ?? 250)));
$only = isset($opt['country']) ? array_flip(array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country']))))) : [];
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);

/* ------------------------------------------------------------ places lookup */
$countries = [];   // id => row
$byQid = [];       // country qid => id
foreach (DB::run('SELECT id, qid, iso2, name FROM countries')->fetchAll() as $c) {
    $countries[(int) $c['id']] = $c;
    $byQid[$c['qid']] = (int) $c['id'];
}
$destQids = [];
$grid = [];        // "lat|lon" 1 degree cells => destinations
foreach (DB::run('SELECT id, qid, country_id, lat, lon, category FROM destinations WHERE lat IS NOT NULL')->fetchAll() as $d) {
    $destQids[$d['qid']] = true;
    $grid[(int) floor((float) $d['lat']) . '|' . (int) floor((float) $d['lon'])][] = [(int) $d['id'], (int) $d['country_id'], (float) $d['lat'], (float) $d['lon'], $d['category'] === 'regions'];
}

function km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($a)));
}

/**
 * Nearest destination for a point. Returns [destination id or null, country id, km or null].
 * Order: a town, park, island or beach within 35 km in the item's own country; a much closer one
 * across a border within 10 km (Hong Kong places that Wikidata files under China); any place in its
 * own country within 100 km; any place within 35 km elsewhere (overseas territories); otherwise none.
 */
function nearest(array $grid, float $lat, float $lon, ?int $countryId): array
{
    $same = $any = $wideSame = [null, null, INF];
    $la = (int) floor($lat);
    $lo = (int) floor($lon);
    for ($i = $la - 1; $i <= $la + 1; $i++) {
        for ($j = $lo - 2; $j <= $lo + 2; $j++) {
            foreach ($grid[$i . '|' . (($j + 540) % 360 - 180)] ?? [] as [$id, $cid, $dlat, $dlon, $isRegion]) {
                $k = km($lat, $lon, $dlat, $dlon);
                if ($cid === $countryId && $k < $wideSame[2]) {
                    $wideSame = [$id, $cid, $k];
                }
                if ($isRegion) {
                    continue;
                }
                if ($cid === $countryId && $k < $same[2]) {
                    $same = [$id, $cid, $k];
                }
                if ($k < $any[2]) {
                    $any = [$id, $cid, $k];
                }
            }
        }
    }
    if ($any[0] && $any[1] !== $countryId && $any[2] <= 10 && $same[2] > 3 * $any[2]) {
        $pick = $any;
    } elseif ($same[2] <= 35) {
        $pick = $same;
    } elseif ($wideSame[2] <= 100) {
        $pick = $wideSame;
    } elseif ($any[2] <= 35) {
        $pick = $any;
    } else {
        return [null, $countryId, null];
    }
    return [$pick[0], $pick[1], round($pick[2], 1)];
}

function rerank_and_count(): void
{
    DB::run('UPDATE attractions a JOIN (
               SELECT id, ROW_NUMBER() OVER (PARTITION BY country_id ORDER BY sitelinks * (2 + heritage) DESC, id) AS rc,
                      ROW_NUMBER() OVER (PARTITION BY destination_id ORDER BY sitelinks * (2 + heritage) DESC, id) AS rd
               FROM attractions
             ) r ON r.id = a.id SET a.rank_in_country = r.rc, a.rank_in_dest = r.rd');
    DB::run('UPDATE countries c SET attr_count = (SELECT COUNT(*) FROM attractions a WHERE a.country_id = c.id)');
    DB::run('UPDATE destinations d SET attr_count = (SELECT COUNT(*) FROM attractions a WHERE a.destination_id = d.id)');
}

/* ------------------------------------------------------------ download, one query per type */
if (!isset($opt['assign-only']) && !isset($opt['credits-only'])) {
    $cacheDir = STORAGE_PATH . '/import';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0775, true);
    }
    $all = [];
    $plan = WA::plan();
    foreach ($plan as $n => [$type, $cat, $label, $min]) {
        $file = "{$cacheDir}/attr-{$type}.json";
        $fresh = is_file($file) && filemtime($file) > time() - 86400 && !isset($opt['refresh']) && !getenv('IMPORT_FIXTURES');
        $rows = $fresh ? json_decode((string) file_get_contents($file), true) : null;
        $note = $fresh ? ' (saved earlier today)' : '';
        if ($rows === null) {
            $rows = Wikidata::sparql(WA::query($type, $min), 2);
            if ($rows === null) { // too heavy: ask again for only the better known ones
                $min = max($min * 2, 8);
                $rows = Wikidata::sparql(WA::query($type, $min), 2);
                $note = " (only {$min}+ Wikipedia editions)";
            }
            if ($rows === null) {
                $log(sprintf('%2d/%d %-24s failed, skipped (re-run later to retry)', $n + 1, count($plan), $label));
                continue;
            }
            file_put_contents($file, json_encode($rows));
            usleep(1500000); // be polite to the public query service
        }
        $items = WA::parse($rows, $cat, $label);
        WA::merge($all, $items);
        $log(sprintf('%2d/%d %-24s %6d found%s', $n + 1, count($plan), $label, count($items), $note));
    }
    $log(count($all) . ' unique places found worldwide. Sorting into countries and destinations...');

    // file each item under a country and destination, then keep the best known per country
    $perCountry = [];
    foreach ($all as $q => $a) {
        if (isset($destQids[$q]) || $a['lat'] === null) {
            continue; // already has its own destination page, or no position
        }
        [$destId, $cid, $dist] = nearest($grid, (float) $a['lat'], (float) $a['lon'], $byQid[$a['country_qid']] ?? null);
        if ($cid === null || !isset($countries[$cid])) {
            continue;
        }
        $a['destination_id'] = $destId;
        $a['distance_km'] = $dist;
        $a['score'] = $a['sitelinks'] * (2 + $a['heritage']);
        $perCountry[$cid][] = $a;
    }
    unset($all);

    $total = 0;
    foreach ($perCountry as $cid => $items) {
        if ($only && !isset($only[$countries[$cid]['iso2']])) {
            continue;
        }
        usort($items, static fn($x, $y) => $y['score'] <=> $x['score']);
        $items = array_slice($items, 0, $limit);
        $slugs = [];
        foreach (DB::run('SELECT qid, slug FROM attractions WHERE country_id = ?', [$cid])->fetchAll() as $r) {
            $slugs[$r['slug']] = $r['qid'];
        }
        foreach ($items as $a) {
            $prev = DB::run('SELECT id, country_id, slug, image_file FROM attractions WHERE qid = ?', [$a['qid']])->fetch();
            $moving = $prev && (int) $prev['country_id'] !== $cid;
            $slug = ($prev && !$moving) ? $prev['slug'] : slugify($a['name']);
            if ((!$prev || $moving) && isset($slugs[$slug]) && $slugs[$slug] !== $a['qid']) {
                $slug .= '-' . strtolower($a['qid']);
            }
            $slugs[$slug] = $a['qid'];
            if ($moving) {
                DB::run('UPDATE attractions SET country_id = ?, slug = ? WHERE id = ?', [$cid, $slug, $prev['id']]);
            }
            if ($prev && $prev['image_file'] !== $a['image_file']) {
                @unlink(STORAGE_PATH . '/media/a/' . $prev['id'] . '.jpg');
            }
            $typeLabel = $a['labels'] ? mb_substr(implode(', ', array_slice($a['labels'], 0, 2)), 0, 190) : null;
            DB::run(
                'INSERT INTO attractions (qid, country_id, destination_id, distance_km, name, slug, description, category, type_label, heritage, lat, lon, sitelinks, wikipedia_title, website, image_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   image_license = IF(image_file <=> VALUES(image_file), image_license, NULL),
                   image_author = IF(image_file <=> VALUES(image_file), image_author, NULL),
                   image_license_url = IF(image_file <=> VALUES(image_file), image_license_url, NULL),
                   summary_fetched_at = IF(wikipedia_title <=> VALUES(wikipedia_title), summary_fetched_at, NULL),
                   image_file = VALUES(image_file), destination_id = VALUES(destination_id), distance_km = VALUES(distance_km),
                   name = VALUES(name), description = VALUES(description), category = VALUES(category), type_label = VALUES(type_label),
                   heritage = VALUES(heritage), lat = VALUES(lat), lon = VALUES(lon), sitelinks = VALUES(sitelinks),
                   wikipedia_title = VALUES(wikipedia_title), website = VALUES(website)',
                [$a['qid'], $cid, $a['destination_id'], $a['distance_km'], $a['name'], $slug, $a['description'], $a['category'], $typeLabel,
                 $a['heritage'], $a['lat'], $a['lon'], $a['sitelinks'], $a['wikipedia'], $a['website'], $a['image_file']]
            );
            $total++;
        }
    }
    rerank_and_count();
    $log("{$total} things to do saved across " . count($perCountry) . ' countries.');
}

/* ------------------------------------------------------------ re-file only */
if (isset($opt['assign-only'])) {
    foreach (DB::run('SELECT id, country_id, lat, lon FROM attractions WHERE lat IS NOT NULL')->fetchAll() as $a) {
        [$destId, $cid, $dist] = nearest($grid, (float) $a['lat'], (float) $a['lon'], (int) $a['country_id']);
        DB::run('UPDATE attractions SET destination_id = ?, distance_km = ? WHERE id = ?', [$destId, $dist, $a['id']]);
    }
    rerank_and_count();
    $log('Things to do re-filed under destinations.');
}

/* ------------------------------------------------------------ photo credits */
if (!isset($opt['assign-only'])) {
    $files = DB::run('SELECT DISTINCT image_file FROM attractions WHERE image_file IS NOT NULL AND image_license IS NULL')->fetchAll(PDO::FETCH_COLUMN);
    if ($files) {
        $log('Fetching photo credits for ' . count($files) . ' photos from Wikimedia Commons...');
        $credited = 0;
        $hidden = 0;
        foreach (array_chunk($files, 500) as $chunk) {
            foreach (Commons::credits($chunk) as $file => $cr) {
                if ($cr['license'] === null) {
                    $hidden += DB::run('UPDATE attractions SET image_file = NULL WHERE image_file = ?', [$file])->rowCount();
                    continue;
                }
                DB::run('UPDATE attractions SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?',
                    [$cr['author'], $cr['license'], $cr['license_url'], $file]);
                $credited++;
            }
        }
        $log("Photo credits saved for {$credited} photos. {$hidden} without a readable licence were dropped.");
    }
}

$log(sprintf('Done in %.1f minutes.', (microtime(true) - $t0) / 60));
