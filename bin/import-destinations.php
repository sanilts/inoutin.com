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
 *   php bin/import-destinations.php --cleanup          only remove non-places (languages and so on) already saved
 *   php bin/import-destinations.php --fix-small        only the extra pass for territories and city-states
 *                                                      with fewer than 5 places (runs by itself after a full import)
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

$opt = getopt('', ['country:', 'limit:', 'countries-only', 'credits-only', 'fix-small', 'cleanup']);
$limit = max(5, min(300, (int) ($opt['limit'] ?? 60)));
$only = isset($opt['country']) ? array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['country'])))) : [];
$t0 = microtime(true);
$log = static fn(string $m) => print('[' . gmdate('H:i:s') . "] {$m}" . PHP_EOL);
$fixOnly = isset($opt['fix-small']);

/**
 * Save destinations for one country. Returns how many were saved.
 * $move = false: a place already listed under another country stays there (places on a border).
 * $move = true:  it moves here (a territory taking back its own places from the parent country).
 */
function save_destinations(array $c, array $dests, bool $move): int
{
    $slugs = [];
    foreach (DB::run('SELECT qid, slug FROM destinations WHERE country_id = ?', [$c['id']])->fetchAll() as $r) {
        $slugs[$r['slug']] = $r['qid'];
    }
    $saved = 0;
    foreach ($dests as $d) {
        $prev = DB::run('SELECT id, country_id, slug, image_file FROM destinations WHERE qid = ?', [$d['qid']])->fetch();
        $moving = $prev && (int) $prev['country_id'] !== (int) $c['id'];
        if ($moving && !$move) {
            continue;
        }
        $saved++;
        $slug = ($prev && !$moving) ? $prev['slug'] : slugify($d['name']);
        if ((!$prev || $moving) && isset($slugs[$slug]) && $slugs[$slug] !== $d['qid']) {
            $slug .= '-' . strtolower($d['qid']);
        }
        $slugs[$slug] = $d['qid'];
        if ($moving) {
            DB::run('UPDATE destinations SET country_id = ?, slug = ? WHERE id = ?', [$c['id'], $slug, $prev['id']]);
        }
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
               sitelinks = VALUES(sitelinks), wikivoyage_title = VALUES(wikivoyage_title)',
            [$d['qid'], $c['id'], $d['name'], $slug, $d['description'], $d['category'], $d['type_label'], $d['lat'], $d['lon'], $d['sitelinks'], 9999, $d['voyage'], $d['image_file']]
        );
    }
    return $saved;
}

/** Ranks follow notability (sitelinks) inside each country; counts are recomputed after places move */
function rerank_and_count(): void
{
    DB::run('UPDATE destinations d JOIN (
               SELECT id, ROW_NUMBER() OVER (PARTITION BY country_id ORDER BY sitelinks DESC, id) AS rn FROM destinations
             ) r ON r.id = d.id SET d.rank_in_country = r.rn');
    DB::run('UPDATE countries c SET dest_count = (SELECT COUNT(*) FROM destinations d WHERE d.country_id = c.id)');
}

/** Remove saved rows that are not places to visit (language phrasebooks, cuisines...). Returns how many. */
function cleanup_destinations(): int
{
    $gone = 0;
    foreach (DB::run('SELECT id, wikivoyage_title, type_label FROM destinations')->fetchAll() as $d) {
        if (Wikidata::isNotPlace((string) $d['wikivoyage_title'], (string) $d['type_label'])) {
            DB::run('DELETE FROM destinations WHERE id = ?', [$d['id']]);
            @unlink(STORAGE_PATH . '/media/d/' . $d['id'] . '.jpg');
            $gone++;
        }
    }
    return $gone;
}

$removed = cleanup_destinations();
if ($removed > 0) {
    rerank_and_count();
    $log("Removed {$removed} entries that are not places to visit (languages, cuisines and similar).");
}
if (isset($opt['cleanup'])) {
    $log('Done.');
    exit(0);
}

/* ------------------------------------------------------------ countries */
if (!isset($opt['credits-only']) && !$fixOnly) {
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
        $slug = $c['slug'] ?? ($existing ?: slugify($c['name']));
        if ($slug !== $existing && isset($used[$slug]) && $used[$slug] !== $c['iso2']) {
            $slug .= '-' . strtolower($c['iso2']);
        }
        $used[$slug] = $c['iso2'];
        DB::run(
            'INSERT INTO countries (qid, iso2, name, slug, continent, capital, lat, lon, sitelinks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE qid = VALUES(qid), name = VALUES(name), slug = VALUES(slug), continent = VALUES(continent),
               capital = VALUES(capital), lat = VALUES(lat), lon = VALUES(lon), sitelinks = VALUES(sitelinks)',
            [$c['qid'], $c['iso2'], $c['name'], $slug, $c['continent'], $c['capital'], $c['lat'], $c['lon'], $c['sitelinks']]
        );
    }
    $log(count($countries) . ' countries and territories saved.');
}

/* ------------------------------------------------------------ destinations */
$inList = $only ? ' AND iso2 IN (' . implode(',', array_fill(0, count($only), '?')) . ')' : '';
if (!isset($opt['countries-only']) && !isset($opt['credits-only']) && !$fixOnly) {
    $list = DB::run('SELECT id, qid, iso2, name FROM countries WHERE 1' . $inList . ' ORDER BY sitelinks DESC', $only)->fetchAll();
    $n = count($list);
    $total = 0;
    foreach ($list as $i => $c) {
        $rows = Wikidata::sparql(Wikidata::destinationsQuery($c['qid'], $limit));
        if ($rows === null) {
            $log(sprintf('%3d/%d %s: query failed, skipped (re-run with --country=%s)', $i + 1, $n, $c['name'], $c['iso2']));
            continue;
        }
        $saved = save_destinations($c, Wikidata::parseDestinations($rows), false);
        DB::run('UPDATE countries SET imported_at = UTC_TIMESTAMP() WHERE id = ?', [$c['id']]);
        $total += $saved;
        $log(sprintf('%3d/%d %-32s %3d destinations', $i + 1, $n, mb_substr($c['name'], 0, 32), $saved));
        usleep(1500000); // be polite to the public query service
    }
    rerank_and_count();
    $log("{$total} destinations saved.");
}

/* ------------------------------------------------------------ territories and city-states */
// Hong Kong, Monaco, Reunion and friends: their places often name the parent country, so the normal
// query finds almost nothing. Look inside the territory instead, and list the territory itself if needed.
if (!isset($opt['countries-only']) && !isset($opt['credits-only'])) {
    $small = DB::run('SELECT id, qid, iso2, name, dest_count FROM countries WHERE dest_count < 5' . $inList . ' ORDER BY sitelinks DESC', $only)->fetchAll();
    if ($small) {
        $log('Second pass for ' . count($small) . ' territories and small countries...');
        foreach ($small as $i => $c) {
            $added = 0;
            $rows = Wikidata::sparql(Wikidata::destinationsQuery($c['qid'], $limit, 'deep'));
            if ($rows !== null) {
                $added += save_destinations($c, Wikidata::parseDestinations($rows), true);
            }
            $now = (int) DB::run('SELECT COUNT(*) FROM destinations WHERE country_id = ?', [$c['id']])->fetchColumn();
            if ($now < 3) {
                usleep(800000);
                $self = Wikidata::sparql(Wikidata::destinationsQuery($c['qid'], 1, 'self'));
                if ($self) {
                    $added += save_destinations($c, Wikidata::parseDestinations($self), true);
                }
                $now = (int) DB::run('SELECT COUNT(*) FROM destinations WHERE country_id = ?', [$c['id']])->fetchColumn();
            }
            DB::run('UPDATE countries SET dest_count = ? WHERE id = ?', [$now, $c['id']]);
            $log(sprintf('%3d/%d %-32s %3d -> %3d', $i + 1, count($small), mb_substr($c['name'], 0, 32), (int) $c['dest_count'], $now));
            usleep(1500000);
        }
        rerank_and_count();
    }
}

/* ------------------------------------------------------------ photo credits */
if (!isset($opt['countries-only'])) {
    $files = DB::run('SELECT DISTINCT image_file FROM destinations WHERE image_file IS NOT NULL AND image_license IS NULL')->fetchAll(PDO::FETCH_COLUMN);
    if ($files) {
        $log('Fetching photo credits for ' . count($files) . ' photos from Wikimedia Commons...');
        $credited = 0;
        $hidden = 0;
        foreach (array_chunk($files, 500) as $chunk) {
            foreach (Commons::credits($chunk) as $file => $cr) {
                if ($cr['license'] === null) {
                    // Commons answered but shows no licence: do not show this photo
                    $hidden += DB::run('UPDATE destinations SET image_file = NULL WHERE image_file = ?', [$file])->rowCount();
                    continue;
                }
                DB::run('UPDATE destinations SET image_author = ?, image_license = ?, image_license_url = ? WHERE image_file = ?',
                    [$cr['author'], $cr['license'], $cr['license_url'], $file]);
                $credited++;
            }
        }
        // files Commons did not answer for (network trouble) keep their place and are retried on the next run
        $log("Photo credits saved for {$credited} photos. {$hidden} without a readable licence were dropped.");
    }
}

$log(sprintf('Done in %.1f minutes.', (microtime(true) - $t0) / 60));
