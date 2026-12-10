<?php
declare(strict_types=1);

/*
 * Apply database/migrations/*.sql in filename order, once each.
 * Usage: php bin/migrate.php          (apply pending)
 *        php bin/migrate.php --status (list applied / pending)
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

$pdo = DB::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    migration  VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

$applied = array_flip($pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));
$files   = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

if (in_array('--status', $argv, true)) {
    foreach ($files as $f) {
        $name = basename($f);
        echo (isset($applied[$name]) ? '[applied] ' : '[pending] ') . $name . PHP_EOL;
    }
    exit(0);
}

$count = 0;
foreach ($files as $f) {
    $name = basename($f);
    if (isset($applied[$name])) {
        continue;
    }
    $sql = (string) file_get_contents($f);
    // split on semicolons at line ends (keep migrations to plain statements, no procedures)
    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)), static fn($s) => $s !== '' && !preg_match('/^(--[^\n]*\n?)+$/', $s));
    try {
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
        DB::run('INSERT INTO schema_migrations (migration) VALUES (?)', [$name]);
        echo "applied  {$name}" . PHP_EOL;
        $count++;
    } catch (Throwable $e) {
        fwrite(STDERR, "FAILED   {$name}: " . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}
echo $count === 0 ? 'nothing to migrate' . PHP_EOL : "{$count} migration(s) applied" . PHP_EOL;
