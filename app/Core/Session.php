<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PHP sessions, started only when needed (a signed-in member or a form), so ordinary page
 * views set no cookie. The one cookie is strictly necessary (sign-in and form protection).
 * Sessions live in storage/sessions with our own clean-up, because Ubuntu's cron job would
 * otherwise delete them after 24 minutes.
 */
final class Session
{
    public const COOKIE = 'inoutin_sid';
    private const LIFETIME = 2592000; // 30 days

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = STORAGE_PATH . '/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        session_save_path($dir);
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(self::COOKIE);
        session_set_cookie_params([
            'lifetime' => self::LIFETIME,
            'path'     => '/',
            'secure'   => str_starts_with((string) env('APP_URL', ''), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** Start only if the visitor already has a session cookie */
    public static function resume(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }
        if (empty($_COOKIE[self::COOKIE])) {
            return false;
        }
        self::start();
        return true;
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        if (!self::resume()) {
            return;
        }
        $_SESSION = [];
        setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }

    public static function csrf(): string
    {
        self::start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrf()) . '">';
    }

    public static function checkCsrf(): bool
    {
        return self::resume() && !empty($_SESSION['csrf']) && is_string($_POST['_csrf'] ?? null)
            && hash_equals($_SESSION['csrf'], $_POST['_csrf']);
    }

    /** One-time message shown on the next page */
    /** $extra: optional data for the next page, for example an undo button (['undo' => id]) */
    public static function flash(string $message, string $kind = 'ok', array $extra = []): void
    {
        self::start();
        $_SESSION['flash'] = $extra ? [$kind, $message, $extra] : [$kind, $message];
    }

    public static function takeFlash(): ?array
    {
        if (!self::resume() || empty($_SESSION['flash'])) {
            return null;
        }
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
}
