<?php
declare(strict_types=1);

/*
 * Keep a local copy of Viator's destination list (Viator asks partners to store it and refresh weekly)
 * and match it to our countries and destinations.
 * Usage: php bin/viator-sync.php          (fetch, store, match)
 *        php bin/viator-sync.php --match  (match again from the stored copy, no API call)
 * Run weekly by cron, for example: 20 3 * * 1 www-data php /var/www/inoutin.com/bin/viator-sync.php
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;
use App\Services\Viator;

if (!in_array('--match', $argv, true)) {
    if (!App\Services\Settings::isSet('viator_api_key')) {
        fwrite(STDERR, "No Viator key saved yet (Admin, Integrations, Viator).\n");
        exit(1);
    }
    $rows = Viator::fetchDestinations();
    if (!$rows) {
        fwrite(STDERR, "Viator did not return destinations. See the PHP error log for the reason.\n");
        exit(1);
    }
    $pdo = DB::pdo();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('REPLACE INTO viator_destinations (viator_id, name, type, parent_id, lookup_id, lat, lon, currency, time_zone, country_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)');
    foreach ($rows as $r) {
        $stmt->execute([$r['id'], mb_substr($r['name'], 0, 190), $r['type'] ? mb_substr((string) $r['type'], 0, 30) : null, $r['parent'] ?: null,
            $r['lookup'] ? mb_substr((string) $r['lookup'], 0, 120) : null,
            is_numeric($r['lat']) ? $r['lat'] : null, is_numeric($r['lon']) ? $r['lon'] : null, $r['currency'] ? substr((string) $r['currency'], 0, 3) : null,
        is_string($r['tz'] ?? null) && in_array($r['tz'], DateTimeZone::listIdentifiers(), true) ? $r['tz'] : null]);
    }
    $ids = array_column($rows, 'id');
    // drop destinations Viator no longer lists
    DB::run('CREATE TEMPORARY TABLE vkeep (id INT UNSIGNED PRIMARY KEY)');
    foreach (array_chunk($ids, 1000) as $chunk) {
        DB::run('INSERT IGNORE INTO vkeep (id) VALUES ' . implode(',', array_fill(0, count($chunk), '(?)')), $chunk);
    }
    DB::run('DELETE v FROM viator_destinations v LEFT JOIN vkeep k ON k.id = v.viator_id WHERE k.id IS NULL');
    $pdo->commit();
    echo 'stored ' . count($rows) . " Viator destinations\n";
}

/* ---------------------------------------------------------------- matching */

$norm = static function (string $s): string {
    $s = mb_strtolower($s);
    if (function_exists('transliterator_transliterate')) {
        $s = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
    }
    $s = preg_replace('/\b(city|town|province|state|region|district|island|islands|the)\b/', ' ', $s);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', (string) $s));
};
$km = static function (float $a, float $b, float $c, float $d): float {
    $x = sin(deg2rad($c - $a) / 2) ** 2 + cos(deg2rad($a)) * cos(deg2rad($c)) * sin(deg2rad($d - $b) / 2) ** 2;
    return 6371 * 2 * asin(min(1, sqrt($x)));
};

$v = DB::run('SELECT viator_id, name, type, parent_id, lat, lon FROM viator_destinations')->fetchAll();
$byId = array_column($v, null, 'viator_id');

// countries: Viator's COUNTRY entries matched by name
$alias = ['usa' => 'united states', 'united states of america' => 'united states', 'uk' => 'united kingdom', 'great britain' => 'united kingdom',
    'czech republic' => 'czechia', 'turkiye' => 'turkey', 'ivory coast' => 'cote d ivoire', 'south korea' => 'korea', 'republic of korea' => 'korea',
    'people s republic of china' => 'china', 'russian federation' => 'russia', 'the netherlands' => 'netherlands', 'holland' => 'netherlands',
    'myanmar burma' => 'myanmar', 'burma' => 'myanmar', 'swaziland' => 'eswatini', 'macedonia' => 'north macedonia', 'east timor' => 'timor leste'];
$fix = static fn(string $n) => $alias[$n] ?? $n;
$ours = [];
foreach (DB::run('SELECT id, name FROM countries')->fetchAll() as $c) {
    $ours[$fix($norm($c['name']))] = (int) $c['id'];
}
DB::run('UPDATE countries SET viator_id = NULL');
$vCountry = []; // viator country id => our country id
foreach ($v as $r) {
    if ($r['type'] === 'COUNTRY' && isset($ours[$fix($norm($r['name']))])) {
        $vCountry[(int) $r['viator_id']] = $ours[$fix($norm($r['name']))];
        DB::run('UPDATE countries SET viator_id = ? WHERE id = ? AND viator_id IS NULL', [(int) $r['viator_id'], $ours[$fix($norm($r['name']))]]);
    }
}
// each Viator destination's country, by walking up its parents
$countryOf = static function (int $id) use (&$byId, $vCountry): ?int {
    for ($i = 0; $i < 12 && isset($byId[$id]); $i++) {
        if (isset($vCountry[$id])) {
            return $vCountry[$id];
        }
        $id = (int) $byId[$id]['parent_id'];
    }
    return null;
};
$perCountry = [];
foreach ($v as $r) {
    $cid = $countryOf((int) $r['viator_id']);
    if ($cid !== null) {
        DB::run('UPDATE viator_destinations SET country_id = ? WHERE viator_id = ?', [$cid, (int) $r['viator_id']]);
        if ($r['type'] !== 'COUNTRY') {
            $perCountry[$cid][] = $r;
        }
    }
}

// our destinations: same name in the same country (and not far apart), else the nearest Viator town within 15 km
DB::run('UPDATE destinations SET viator_id = NULL');
$matched = 0;
$total = 0;
foreach (DB::run('SELECT id, country_id, name, lat, lon FROM destinations')->fetchAll() as $d) {
    $total++;
    $list = $perCountry[(int) $d['country_id']] ?? [];
    if (!$list) {
        continue;
    }
    $n = $norm($d['name']);
    $best = null;
    $bestScore = PHP_FLOAT_MAX;
    foreach ($list as $r) {
        $dist = ($d['lat'] !== null && $r['lat'] !== null) ? $km((float) $d['lat'], (float) $d['lon'], (float) $r['lat'], (float) $r['lon']) : null;
        $same = $norm($r['name']) === $n;
        if ($same && ($dist === null || $dist < 120)) {
            $score = $dist ?? 0;
        } elseif ($dist !== null && $dist < 15 && in_array($r['type'], ['CITY', 'TOWN', 'VILLAGE', 'ISLAND', 'NATIONAL_PARK', 'NEIGHBORHOOD'], true)) {
            $score = 1000 + $dist;
        } else {
            continue;
        }
        if ($score < $bestScore) {
            $bestScore = $score;
            $best = $r;
        }
    }
    if ($best) {
        DB::run('UPDATE destinations SET viator_id = ? WHERE id = ?', [(int) $best['viator_id'], (int) $d['id']]);
        $matched++;
    }
}
echo 'countries matched: ' . count($vCountry) . "\n";
echo "destinations matched: {$matched} of {$total}\n";
