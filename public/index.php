<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$router = new App\Core\Router();
require APP_PATH . '/routes.php';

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
