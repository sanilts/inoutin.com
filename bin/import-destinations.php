<?php
declare(strict_types=1);

/*
 * Import countries and their top tourist destinations from Wikidata (CC0),
 * then photo credits from Wikimedia Commons.
 *
 *   php bin/import-destinations.php                    all countries, top 60 each (about 15 to 25 minutes)
 *   php bin/import-destinations.php --country=IN,LK    only these ISO codes
 *   php bin/import-destinations.php --limit=100        more per country
 *   php bin/import-destinations.php --countries-only   just the country list
 *   php bin/import-destinations.php --credits-only     just fill missing photo credits
 *
 * Safe to re-run: rows are updated in place, URLs (slugs) never change once created.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Commons;
use App\Services\Wikidata;

$opt = getopt('', ['country:', 'limit:', 'countries-only', 'credits-only']);
$limit = max(5, min(300, (int) ($opt['limit'] ?? 60)));
$only = isset($opt['country']) ? array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country'])))) : [];
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);

/* ------------------------------------------------------------ countries */
if (!isset($opt['credits-only'])) {
    $log('Fetching countries and territories from Wikidata...');
    $rows = Wikidata::sparql(Wikidata::countriesQuery());
    if ($rows === null) {
        fwrite(STDERR, "Could not reach Wikidata. Nothing changed.\n");
        exit(1);
    }
    $countries = Wikidata::parseCountries($rows);
    $used = [];
    foreach (DB::run('SELECT iso2, slug FROM countries')->fetchAll() as $r) {
        $used[$r['slug']] = $r['iso2'];
    }
    foreach ($countries as $c) {
        $existing = DB::run('SELECT slug FROM countries WHERE iso2 = ?', [$c['iso2']])->fetchColumn();
        $slug = $existing ?: slugify($c['name']);
        if (!$existing && isset($used[$slug]) && $used[$slug] !== $c['iso2']) {
            $slug .= '-' . strtolower($c['iso2']);
        }
        $used[$slug] = $c['iso2'];
        DB::run(
            'INSERT INTO countries (qid, iso2, name, slug, continent, capital, lat, lon, sitelinks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE qid = VALUES(qid), name = VALUES(name), continent = VALUES(continent),
               capital = VALUES(capital), lat = VALUES(lat), lon = VALUES(lon), sitelinks = VALUES(sitelinks)',
            [$c['qid'], $c['iso2'], $c['name'], $slug, $c['continent'], $c['capital'], $c['lat'], $c['lon'], $c['sitelinks']]
        );
    }
    $log(count($countries) . ' countries and territories saved.');
}

/* ------------------------------------------------------------ destinations */
if (!isset($opt['countries-only']) && !isset($opt['credits-only'])) {
    $sql = 'SELECT id, qid, iso2, name FROM countries' . ($only ? ' WHERE iso2 IN (' . implode(',', array_fill(0, count($only), '?')) . ')' : '') . ' ORDER BY sitelinks DESC';
    $list = DB::run($sql, $only)->fetchAll();
    $n = count($list);
    $total = 0;
    foreach ($list as $i => $c) {
        $rows = Wikidata::sparql(Wikidata::destinationsQuery($c['qid'], $limit));
        if ($rows === null) {
            $log(sprintf('%3d/%d %s: query failed, skipped (re-run with --country=%s)', $i + 1, $n, $c['name'], $c['iso2']));
            continue;
        }
        $dests = Wikidata::parseDestinations($rows);
        $slugs = [];
        foreach (DB::run('SELECT qid, slug FROM destinations WHERE country_id = ?', [$c['id']])->fetchAll() as $r) {
            $slugs[$r['slug']] = $r['qid'];
        }
        $rank = 0;
        foreach ($dests as $d) {
            $prev = DB::run('SELECT id, country_id, slug, image_file FROM destinations WHERE qid = ?', [$d['qid']])->fetch();
            if ($prev && (int) $prev['country_id'] !== (int) $c['id']) {
                continue; // already listed under another country (places on a border)
            }
            $rank++;
            $slug = $prev['slug'] ?? slugify($d['name']);
            if (!$prev && isset($slugs[$slug]) && $slugs[$slug] !== $d['qid']) {
                $slug .= '-' . strtolower($d['qid']);
            }
            $slugs[$slug] = $d['qid'];
            if ($prev && $prev['image_file'] !== $d['image_file']) {
                @unlink(STORAGE_PATH . '/media/d/' . $prev['id'] . '.jpg');
            }
            DB::run(
                'INSERT INTO destinations (qid, country_id, name, slug, description, category, type_label, lat, lon, sitelinks, rank_in_country, wikivoyage_title, image_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   image_license = IF(image_file <=> VALUES(image_file), image_license, NULL),
                   image_author = IF(image_file <=> VALUES(image_file), image_author, NULL),
                   image_license_url = IF(image_file <=> VALUES(image_file), image_license_url, NULL),
                   image_file = VALUES(image_file), name = VALUES(name), description = VALUES(description),
                   category = VALUES(category), type_label = VALUES(type_label), lat = VALUES(lat), lon = VALUES(lon),
                   sitelinks = VALUES(sitelinks), rank_in_country = VALUES(rank_in_country), wikivoyage_title = VALUES(wikivoyage_title)',
                [$d['qid'], $c['id'], $d['name'], $slug, $d['description'], $d['category'], $d['type_label'], $d['lat'], $d['lon'], $d['sitelinks'], $rank, $d['voyage'], $d['image_file']]
            );
        }
        $count = (int) DB::run('SELECT COUNT(*) FROM destinations WHERE country_id = ?', [$c['id']])->fetchColumn();
        DB::run('UPDATE countries SET dest_count = ?, imported_at = UTC_TIMESTAMP() WHERE id = ?', [$count, $c['id']]);
        $total += $rank;
        $log(sprintf('%3d/%d %-32s %3d destinations', $i + 1, $n, mb_substr($c['name'], 0, 32), $rank));
        usleep(1500000); // be polite to the public query service
    }
    $log("{$total} destinations saved.");
}

/* ------------------------------------------------------------ photo credits */
if (!isset($opt['countries-only'])) {
    $files = DB::run('SELECT DISTINCT image_file FROM destinations WHERE image_file IS NOT NULL AND image_license IS NULL')->fetchAll(PDO::FETCH_COLUMN);
    if ($files) {
        $log('Fetching photo credits for ' . count($files) . ' photos from Wikimedia Commons...');
        foreach (array_chunk($files, 500) as $chunk) {
            foreach (Commons::credits($chunk) as $file => $cr) {
                DB::run('UPDATE destinations SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?',
                    [$cr['author'], $cr['license'] ?? 'see source', $cr['license_url'], $file]);
            }
        }
        // a photo with no readable licence is not shown
        $hidden = DB::run("UPDATE destinations SET image_file = NULL WHERE image_file IS NOT NULL AND (image_license IS NULL OR image_license = 'see source')")->rowCount();
        $log("Photo credits saved. {$hidden} photo(s) without a readable licence were dropped.");
    }
}

$log(sprintf('Done in %.1f minutes.', (microtime(true) - $t0) / 60));
