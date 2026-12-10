<?php
declare(strict_types=1);

/*
 * Import things to do (attractions) for every country from Wikidata (CC0), file each one under
 * its nearest destination, then fetch photo credits from Wikimedia Commons.
 * Run bin/import-destinations.php first.
 *
 *   php bin/import-attractions.php                  all countries, top 250 each (about 30 to 45 minutes)
 *   php bin/import-attractions.php --country=IN,LK  only these ISO codes
 *   php bin/import-attractions.php --limit=400      more per country
 *   php bin/import-attractions.php --assign-only    only re-file attractions under destinations (no download)
 *   php bin/import-attractions.php --credits-only   only fill missing photo credits
 *
 * Safe to re-run: rows are updated in place and page URLs never change once created.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Wikidata;
use App\Services\WikidataAttractions;

$opt = getopt('', ['country:', 'limit:', 'assign-only', 'credits-only']);
$limit = max(10, min(600, (int) ($opt['limit'] ?? 250)));
$only = isset($opt['country']) ? array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country'])))) : [];
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);
$inList = $only ? ' AND iso2 IN (' . implode(',', array_fill(0, count($only), '?')) . ')' : '';
$countries = DB::run('SELECT id, qid, iso2, name FROM countries WHERE dest_count > 0' . $inList . ' ORDER BY sitelinks DESC', $only)->fetchAll();

/** Great-circle distance in km */
function km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($a)));
}

/**
 * File each attraction of a country under the closest destination: a town, park, island or beach
 * within 35 km first, otherwise the closest region within 100 km, otherwise none (country page only).
 */
function assign_destinations(int $countryId): void
{
    $dests = DB::run('SELECT id, lat, lon, category FROM destinations WHERE country_id = ? AND lat IS NOT NULL', [$countryId])->fetchAll();
    foreach (DB::run('SELECT id, lat, lon FROM attractions WHERE country_id = ? AND lat IS NOT NULL', [$countryId])->fetchAll() as $a) {
        $best = [null, INF];
        $wide = [null, INF];
        foreach ($dests as $d) {
            $dist = km((float) $a['lat'], (float) $a['lon'], (float) $d['lat'], (float) $d['lon']);
            if ($d['category'] !== 'regions' && $dist < $best[1]) {
                $best = [(int) $d['id'], $dist];
            }
            if ($dist < $wide[1]) {
                $wide = [(int) $d['id'], $dist];
            }
        }
        [$id, $dist] = $best[1] <= 35 ? $best : ($wide[1] <= 100 ? $wide : [null, null]);
        DB::run('UPDATE attractions SET destination_id = ?, distance_km = ? WHERE id = ?', [$id, $dist === null ? null : round($dist, 1), $a['id']]);
    }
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

/* ------------------------------------------------------------ download */
if (!isset($opt['assign-only']) && !isset($opt['credits-only'])) {
    $isDestination = array_flip(DB::run('SELECT qid FROM destinations')->fetchAll(PDO::FETCH_COLUMN));
    $n = count($countries);
    $total = 0;
    foreach ($countries as $i => $c) {
        $rows = Wikidata::sparql(WikidataAttractions::query($c['qid'], $limit));
        $how = '';
        if ($rows === null) {
            // big countries can time out on one combined query: ask per category instead
            $rows = [];
            foreach (array_keys(WikidataAttractions::TYPES) as $cat) {
                $part = Wikidata::sparql(WikidataAttractions::query($c['qid'], (int) ceil($limit / 3), $cat), 2);
                $rows = array_merge($rows, $part ?? []);
                usleep(1000000);
            }
            $how = ' (by category)';
        }
        $items = WikidataAttractions::parse($rows);
        usort($items, static fn($a, $b) => $b['sitelinks'] <=> $a['sitelinks']);
        $items = array_slice($items, 0, $limit);

        $slugs = [];
        foreach (DB::run('SELECT qid, slug FROM attractions WHERE country_id = ?', [$c['id']])->fetchAll() as $r) {
            $slugs[$r['slug']] = $r['qid'];
        }
        $saved = 0;
        foreach ($items as $a) {
            if (isset($isDestination[$a['qid']])) {
                continue; // already has its own destination page
            }
            $prev = DB::run('SELECT id, country_id, slug, image_file FROM attractions WHERE qid = ?', [$a['qid']])->fetch();
            if ($prev && (int) $prev['country_id'] !== (int) $c['id']) {
                continue; // on a border, already listed under the other country
            }
            $slug = $prev['slug'] ?? slugify($a['name']);
            if (!$prev && isset($slugs[$slug]) && $slugs[$slug] !== $a['qid']) {
                $slug .= '-' . strtolower($a['qid']);
            }
            $slugs[$slug] = $a['qid'];
            if ($prev && $prev['image_file'] !== $a['image_file']) {
                @unlink(STORAGE_PATH . '/media/a/' . $prev['id'] . '.jpg');
            }
            DB::run(
                'INSERT INTO attractions (qid, country_id, name, slug, description, category, type_label, heritage, lat, lon, sitelinks, wikipedia_title, website, image_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   image_license = IF(image_file <=> VALUES(image_file), image_license, NULL),
                   image_author = IF(image_file <=> VALUES(image_file), image_author, NULL),
                   image_license_url = IF(image_file <=> VALUES(image_file), image_license_url, NULL),
                   summary_fetched_at = IF(wikipedia_title <=> VALUES(wikipedia_title), summary_fetched_at, NULL),
                   image_file = VALUES(image_file), name = VALUES(name), description = VALUES(description),
                   category = VALUES(category), type_label = VALUES(type_label), heritage = VALUES(heritage),
                   lat = VALUES(lat), lon = VALUES(lon), sitelinks = VALUES(sitelinks),
                   wikipedia_title = VALUES(wikipedia_title), website = VALUES(website)',
                [$a['qid'], $c['id'], $a['name'], $slug, $a['description'], $a['category'], $a['type_label'], $a['heritage'],
                 $a['lat'], $a['lon'], $a['sitelinks'], $a['wikipedia'], $a['website'], $a['image_file']]
            );
            $saved++;
        }
        assign_destinations((int) $c['id']);
        $total += $saved;
        $log(sprintf('%3d/%d %-32s %4d things to do%s', $i + 1, $n, mb_substr($c['name'], 0, 32), $saved, $how));
        usleep(1500000); // be polite to the public query service
    }
    rerank_and_count();
    $log("{$total} things to do saved.");
}

if (isset($opt['assign-only'])) {
    foreach ($countries as $c) {
        assign_destinations((int) $c['id']);
    }
    rerank_and_count();
    $log('Things to do re-filed under destinations for ' . count($countries) . ' countries.');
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
