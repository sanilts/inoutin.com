<?php
declare(strict_types=1);

namespace App\Core;

/** The signed-in member, if any */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        if (Session::resume() && !empty($_SESSION['uid'])) {
            $u = DB::run('SELECT id, email, display_name, role, email_verified_at, created_at FROM users WHERE id = ?', [(int) $_SESSION['uid']])->fetch();
            self::$user = $u ?: null;
            if (!$u) {
                unset($_SESSION['uid']);
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return isset(self::user()['id']) ? (int) self::user()['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login(int $userId): void
    {
        Session::regenerate();
        $_SESSION['uid'] = $userId;
        self::$loaded = false;
        DB::run('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$userId]);
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }

    /** Send visitors who are not signed in to the sign-in page, then back here */
    public static function requireUser(): ?array
    {
        $u = self::user();
        if (!$u) {
            redirect('/signin?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '/')));
        }
        return $u;
    }
}
