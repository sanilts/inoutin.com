<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/** Who did what in the console (kept a year; see bin/housekeeping.php) */
final class Activity
{
    public static function log(string $action, ?string $subject = null, ?string $detail = null): void
    {
        try {
            DB::run('INSERT INTO console_log (user_id, action, subject, detail) VALUES (?, ?, ?, ?)',
                [Auth::id(), mb_substr($action, 0, 40), $subject !== null ? mb_substr($subject, 0, 200) : null, $detail !== null ? mb_substr($detail, 0, 500) : null]);
        } catch (\Throwable $e) {
            error_log('activity log: ' . $e->getMessage()); // never block the action itself
        }
    }

    public static function recent(int $limit = 200, int $offset = 0): array
    {
        return DB::run('SELECT l.*, u.display_name, u.email FROM console_log l LEFT JOIN users u ON u.id = l.user_id
                        ORDER BY l.id DESC LIMIT ' . max(1, min(500, $limit)) . ' OFFSET ' . max(0, $offset))->fetchAll();
    }
}
