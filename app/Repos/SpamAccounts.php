<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\DB;
use App\Services\BotGuard;

/**
 * Sign-ups made by bots: never confirmed, nothing written or saved, and a machine-made name or a dotted Gmail address.
 * Only plain members are ever touched; writers, editors and admins are left alone.
 */
final class SpamAccounts
{
    /** Members who never confirmed their email and have no reviews, comments or saved trips */
    private const IDLE = "u.role = 'member' AND u.email_verified_at IS NULL
        AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id = u.id)
        AND NOT EXISTS (SELECT 1 FROM post_comments c WHERE c.user_id = u.id)
        AND NOT EXISTS (SELECT 1 FROM trips t WHERE t.user_id = u.id AND t.saved_at IS NOT NULL)";

    /** @return list<array{id:int, email:string, display_name:string, created_at:string, why:string}> */
    public static function suspects(int $max = 5000): array
    {
        $out = [];
        foreach (DB::run('SELECT u.id, u.email, u.display_name, u.created_at FROM users u WHERE ' . self::IDLE . ' ORDER BY u.id DESC LIMIT ' . (int) $max)->fetchAll() as $u) {
            $why = self::why($u);
            if ($why !== '') {
                $out[] = $u + ['why' => $why];
            }
        }
        return $out;
    }

    public static function why(array $u): string
    {
        $w = [];
        if (BotGuard::randomName((string) $u['display_name'])) {
            $w[] = 'random name';
        }
        if (BotGuard::dottedGmail((string) $u['email'])) {
            $w[] = 'dotted Gmail';
        }
        return implode(', ', $w);
    }

    /** Deletes the given accounts if they are still idle, unconfirmed members. Returns how many went. */
    public static function delete(array $ids): int
    {
        $n = 0;
        foreach (array_chunk(array_values(array_unique(array_map('intval', $ids))), 200) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $n += DB::run("DELETE u FROM users u WHERE u.id IN ({$in}) AND " . self::IDLE, $chunk)->rowCount();
        }
        return $n;
    }

    /** Housekeeping: unconfirmed members with nothing written or saved are removed after this many days */
    public static function purgeStale(int $days = 14): int
    {
        return DB::run('DELETE u FROM users u WHERE ' . self::IDLE . ' AND u.created_at < UTC_TIMESTAMP() - INTERVAL ' . (int) $days . ' DAY')->rowCount();
    }
}
