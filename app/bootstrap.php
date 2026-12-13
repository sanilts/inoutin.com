<?php
declare(strict_types=1);

/*
 * inoutin.com bootstrap: paths, .env, error handling, autoloader.
 * Plain PHP 8.1+, no Composer.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

/* ---------- .env loader (KEY=VALUE, # comments, optional quotes) ---------- */
(function (): void {
    $file = BASE_PATH . '/.env';
    if (!is_readable($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
})();

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null) ? $default : (string) $value;
}

/* ---------- errors ---------- */
date_default_timezone_set('UTC');
$debug = env('APP_DEBUG', 'false') === 'true';
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
if (is_dir(STORAGE_PATH . '/logs') && is_writable(STORAGE_PATH . '/logs')) {
    ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
}

/* ---------- autoloader: App\Foo\Bar -> app/Foo/Bar.php ---------- */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/* ---------- small helpers ---------- */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- console (console.inoutin.com, or /admin until that is set up) ---------- */
/** True when this request came in on the console host */
function is_console(): bool
{
    $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
    return str_starts_with($host, 'console.');
}

/** A console page address: /blog on console.inoutin.com, /admin/blog while the console lives on the main site */
function cu(string $path = '/'): string
{
    $base = is_console() ? '' : '/admin';
    if ($path === '' || $path === '/') {
        return $base === '' ? '/' : $base;
    }
    return $base . $path;
}

/** The start of every console address: '' on console.inoutin.com, '/admin' on the main site */
function cb(): string
{
    return is_console() ? '' : '/admin';
}

/** The public site's address for a path, for links from the console (APP_URL in .env) */
function site_url(string $path = '/'): string
{
    $base = rtrim((string) env('APP_URL', ''), '/');
    return ($base !== '' && is_console()) ? $base . $path : $path;
}

/** Where people reach the console: CONSOLE_URL in .env once console.inoutin.com is live, otherwise /admin */
function console_home(): string
{
    $c = rtrim((string) env('CONSOLE_URL', ''), '/');
    return $c !== '' ? $c . '/' : '/admin';
}

/** Redirect and stop. Only same-site paths are allowed. */
function redirect(string $path, int $code = 303): never
{
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        $path = '/';
    }
    header('Location: ' . $path, true, $code);
    exit;
}

/** A same-site "next" path from the query string, or $default */
function safe_next(?string $next, string $default = '/'): string
{
    $next = (string) $next;
    return (str_starts_with($next, '/') && !str_starts_with($next, '//') && !str_contains($next, "\\")) ? $next : $default;
}

function slugify(string $text): string
{
    $t = $text;
    if (function_exists('transliterator_transliterate')) {
        $t = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $t);
    } else {
        $t = strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t));
    }
    $t = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
    return $t !== '' ? substr($t, 0, 120) : 'place';
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/' . ltrim($path, '/');
    $version = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return '/' . ltrim($path, '/') . '?v=' . $version;
}

/**
 * src and srcset for a photo shown wide (banners, the photo viewer): phones get the normal copy,
 * wide screens the 1600px one. $src is a /media/d/.. or /media/a/.. address.
 */
function wide_img(string $src): string
{
    if (!preg_match('~^/media/[ad]/\d+$~', $src)) {
        return 'src="' . e($src) . '"';
    }
    return 'src="' . e($src) . '?s=l" srcset="' . e($src) . ' 720w, ' . e($src) . '?s=l 1600w" sizes="(max-width: 700px) 100vw, 100vw"';
}
