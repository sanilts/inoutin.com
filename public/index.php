<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$router = new App\Core\Router();
$reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if (is_console()) {
    // console.inoutin.com: only the console, never search-indexed
    header('X-Robots-Tag: noindex, nofollow');
    require APP_PATH . '/routes-console.php';
} else {
    // once console.inoutin.com is live (CONSOLE_URL in .env), old /admin addresses move there
    $consoleUrl = rtrim((string) env('CONSOLE_URL', ''), '/');
    if ($consoleUrl !== '' && preg_match('#^/admin(/|$)#', $reqPath)) {
        $q = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
        header('Location: ' . $consoleUrl . (substr($reqPath, 6) ?: '/') . ($q !== '' ? '?' . $q : ''), true, 301);
        exit;
    }
    require APP_PATH . '/routes.php';
    require APP_PATH . '/routes-console.php'; // served under /admin until then
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (env('APP_DEBUG', 'false') === 'true') {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        App\Core\View::render('errors/500', ['title' => 'Something went wrong']);
    }
}
