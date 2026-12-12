<?php
declare(strict_types=1);

/*
 * Tell inoutin which restaurants a table-booking partner can take bookings for, once that partner has approved you.
 * Reads a CSV file with three columns: restaurant, partner, ref
 *   restaurant  inoutin restaurant id, or its page address (https://inoutin.com/restaurants/india/karims or /restaurants/india/karims)
 *   partner     opentable or thefork (the partner's short name under Admin, Partners)
 *   ref         the partner's id for it: an OpenTable restaurant id (from their Directory API), or the end of the
 *               TheFork address (for example le-comptoir-r12345). An empty ref removes the link.
 *
 *   php bin/restaurant-links.php links.csv            save them
 *   php bin/restaurant-links.php links.csv --dry      only check the file
 * Safe to re-run: a restaurant has at most one ref per partner, and the newest one wins.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

$file = $argv[1] ?? '';
$dry = in_array('--dry', $argv, true);
if ($file === '' || !is_readable($file)) {
    fwrite(STDERR, "Usage: php bin/restaurant-links.php links.csv [--dry]\n");
    exit(1);
}
$partners = [];
foreach (DB::run("SELECT id, slug FROM partners WHERE kind = 'dining'")->fetchAll() as $p) {
    $partners[$p['slug']] = (int) $p['id'];
}
$fh = fopen($file, 'r');
$line = 0;
$saved = $removed = $bad = 0;
while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
    $line++;
    if (count($row) < 3 || ($line === 1 && strtolower(trim((string) $row[0])) === 'restaurant')) {
        continue; // header or blank line
    }
    [$who, $partner, $ref] = array_map(static fn($v) => trim((string) $v), array_slice($row, 0, 3));
    $rid = null;
    if (ctype_digit($who)) {
        $rid = DB::run('SELECT id FROM restaurants WHERE id = ?', [(int) $who])->fetchColumn() ?: null;
    } elseif (preg_match('~/restaurants/([a-z0-9-]+)/([a-z0-9-]+)~', $who, $m)) {
        $rid = DB::run('SELECT r.id FROM restaurants r JOIN countries c ON c.id = r.country_id WHERE c.slug = ? AND r.slug = ?', [$m[1], $m[2]])->fetchColumn() ?: null;
    }
    $pid = $partners[strtolower($partner)] ?? null;
    if (!$rid || !$pid || ($ref !== '' && !preg_match('/^[A-Za-z0-9._~-]{1,200}$/', $ref))) {
        fwrite(STDERR, "line {$line}: skipped (" . (!$rid ? 'restaurant not found' : (!$pid ? 'unknown partner' : 'ref has characters that are not allowed')) . ")\n");
        $bad++;
        continue;
    }
    if ($dry) {
        $ref === '' ? $removed++ : $saved++;
        continue;
    }
    if ($ref === '') {
        DB::run('DELETE FROM restaurant_partner_refs WHERE restaurant_id = ? AND partner_id = ?', [$rid, $pid]);
        $removed++;
    } else {
        DB::run('INSERT INTO restaurant_partner_refs (restaurant_id, partner_id, ref) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE ref = VALUES(ref)', [$rid, $pid, $ref]);
        $saved++;
    }
}
echo ($dry ? 'Checked: ' : '') . "{$saved} booking links " . ($dry ? 'ready' : 'saved') . ", {$removed} " . ($dry ? 'to remove' : 'removed') . ", {$bad} lines skipped.\n";
