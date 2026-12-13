<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;

/** Permanent (301) redirects for addresses that moved: added automatically when a blog post's address changes, or by hand */
final class Redirects
{
    /** Called when no page matches: send the visitor on if this address moved. True if a redirect was sent. */
    public static function follow(string $path): bool
    {
        try {
            $r = DB::run('SELECT id, to_path FROM redirects WHERE from_path = ?', [self::norm($path)])->fetch();
        } catch (\Throwable $e) {
            return false; // table not there yet (before the migration)
        }
        if (!$r) {
            return false;
        }
        DB::run('UPDATE redirects SET hits = hits + 1, last_hit_at = UTC_TIMESTAMP() WHERE id = ?', [$r['id']]);
        header('Location: ' . $r['to_path'], true, 301);
        return true;
    }

    /** Add or update one; a chain (A to B, then B to C) is collapsed so every old address goes straight to the newest */
    public static function add(string $from, string $to, bool $auto, ?int $by): ?string
    {
        $from = self::norm($from);
        $to = trim($to);
        if (!str_starts_with($from, '/') || $from === '/' || !(str_starts_with($to, '/') || preg_match('#^https://#', $to))) {
            return 'The old address must start with / and the new one with / or https://.';
        }
        if ($from === self::norm($to)) {
            return 'The old and new addresses are the same.';
        }
        DB::run('INSERT INTO redirects (from_path, to_path, auto, created_by) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE to_path = VALUES(to_path), auto = VALUES(auto)', [$from, $to, $auto ? 1 : 0, $by]);
        DB::run('UPDATE redirects SET to_path = ? WHERE to_path = ?', [$to, $from]);
        DB::run('DELETE FROM redirects WHERE from_path = ?', [self::norm($to)]); // the new address is a live page again
        return null;
    }

    public static function delete(int $id): void
    {
        DB::run('DELETE FROM redirects WHERE id = ?', [$id]);
    }

    public static function all(): array
    {
        return DB::run('SELECT r.*, u.display_name FROM redirects r LEFT JOIN users u ON u.id = r.created_by ORDER BY r.created_at DESC LIMIT 1000')->fetchAll();
    }

    private static function norm(string $p): string
    {
        $p = '/' . trim((string) parse_url(trim($p), PHP_URL_PATH), '/');
        return mb_substr($p, 0, 255);
    }
}
