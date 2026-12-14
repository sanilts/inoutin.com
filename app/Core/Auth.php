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

    /**
     * The Android app signs in with "Authorization: Bearer <token>" instead of a session cookie.
     * Tokens last 180 days from their last use; only a hash is stored.
     */
    public static function fromBearer(): ?array
    {
        $h = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        self::$loaded = true;
        self::$user = null;
        if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,100})$/', trim($h), $m)) {
            return null;
        }
        $row = DB::run('SELECT t.id AS token_id, u.id, u.email, u.display_name, u.role, u.email_verified_at, u.created_at
                          FROM app_tokens t JOIN users u ON u.id = t.user_id
                         WHERE t.token_hash = ? AND t.expires_at > UTC_TIMESTAMP()', [hash('sha256', $m[1], true)])->fetch();
        if (!$row) {
            return null;
        }
        DB::run('UPDATE app_tokens SET last_used_at = UTC_TIMESTAMP(), expires_at = UTC_TIMESTAMP() + INTERVAL 180 DAY WHERE id = ? AND (last_used_at IS NULL OR last_used_at < UTC_TIMESTAMP() - INTERVAL 1 HOUR)', [$row['token_id']]);
        self::$user = $row;
        return $row;
    }

    /** A new app sign-in token for a member (returned once, stored as a hash) */
    public static function issueToken(int $userId, string $device): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(36)), '+/', '-_'), '=');
        DB::run('INSERT INTO app_tokens (user_id, token_hash, device, expires_at) VALUES (?, ?, ?, UTC_TIMESTAMP() + INTERVAL 180 DAY)',
            [$userId, hash('sha256', $token, true), mb_substr($device, 0, 80)]);
        DB::run('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$userId]);
        return $token;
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
