<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Simple attempt counter for sign-in, sign-up and reset forms (keys are hashed) */
final class Throttle
{
    public static function tooMany(string $action, string $key, int $max, int $minutes): bool
    {
        $n = (int) DB::run('SELECT COUNT(*) FROM auth_attempts WHERE action = ? AND key_hash = ? AND created_at > UTC_TIMESTAMP() - INTERVAL ? MINUTE',
            [$action, hash('sha256', $key), $minutes])->fetchColumn();
        return $n >= $max;
    }

    public static function hit(string $action, string $key): void
    {
        DB::run('INSERT INTO auth_attempts (action, key_hash) VALUES (?, ?)', [$action, hash('sha256', $key)]);
    }

    public static function clear(string $action, string $key): void
    {
        DB::run('DELETE FROM auth_attempts WHERE action = ? AND key_hash = ?', [$action, hash('sha256', $key)]);
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
