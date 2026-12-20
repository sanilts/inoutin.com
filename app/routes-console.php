<?php
declare(strict_types=1);

/*
 * The console: console.inoutin.com (every path below as it is), or the same pages under /admin on the main site
 * until console.inoutin.com is set up. Links inside the console are made with cu().
 */

use App\Controllers\AdminController;
use App\Controllers\Console\AnalyticsController;
use App\Controllers\Console\BlogController;
use App\Controllers\Console\ConsoleController;

/** @var App\Core\Router $router */
$P = is_console() ? '' : '/admin';

if (is_console()) {
    // sign in and out on the console's own address (its own cookie, separate from the public site)
    $router->get('/signin', [ConsoleController::class, 'signinForm']);
    $router->post('/signin', [ConsoleController::class, 'signin']);
    $router->post('/signout', [ConsoleController::class, 'signout']);
    $router->get('/media/b/{file}', [App\Controllers\BlogController::class, 'media']);
    $router->get('/robots.txt', [ConsoleController::class, 'robots']);
}

$router->get($P . '/', [AdminController::class, 'dashboard']);

// blog
$router->get($P . '/blog', [BlogController::class, 'posts']);
$router->get($P . '/blog/new', [BlogController::class, 'create']);
$router->get($P . '/blog/{id}/edit', [BlogController::class, 'edit']);
$router->post($P . '/blog/save', [BlogController::class, 'save']);
$router->post($P . '/blog/{id}/delete', [BlogController::class, 'delete']);
$router->post($P . '/blog/{id}/restore', [BlogController::class, 'restore']);
$router->post($P . '/blog/{id}/destroy', [BlogController::class, 'destroy']);
$router->post($P . '/blog/{id}/duplicate', [BlogController::class, 'duplicate']);
$router->post($P . '/blog/bulk', [BlogController::class, 'bulk']);
$router->post($P . '/blog/empty-trash', [BlogController::class, 'emptyTrash']);
$router->post($P . '/blog/upload', [BlogController::class, 'upload']);
$router->post($P . '/blog/ai-image', [BlogController::class, 'aiImage']);
$router->post($P . '/blog/ai', [BlogController::class, 'ai']);
$router->get($P . '/blog/places', [BlogController::class, 'places']);
$router->get($P . '/blog/terms', [BlogController::class, 'terms']);
$router->post($P . '/blog/terms', [BlogController::class, 'saveTerm']);
$router->get($P . '/blog/comments', [BlogController::class, 'comments']);
$router->post($P . '/blog/comments/{id}', [BlogController::class, 'decideComment']);

// reports
$router->get($P . '/analytics', [AnalyticsController::class, 'index']);
$router->get($P . '/analytics/live', [AnalyticsController::class, 'live']);
$router->get($P . '/analytics/export', [AnalyticsController::class, 'export']);
$router->get($P . '/search-console', [AnalyticsController::class, 'search']);
$router->get($P . '/partner-clicks', [AnalyticsController::class, 'partners']);

// site
$router->get($P . '/health', [ConsoleController::class, 'health']);
$router->get($P . '/redirects', [ConsoleController::class, 'redirects']);
$router->post($P . '/redirects', [ConsoleController::class, 'saveRedirect']);
$router->get($P . '/activity', [ConsoleController::class, 'activity']);

// moderation, integrations, partners, members (from the old /admin)
$router->get($P . '/reviews', [AdminController::class, 'reviews']);
$router->post($P . '/reviews/{id}', [AdminController::class, 'decide']);
$router->get($P . '/settings', [AdminController::class, 'settings']);
$router->post($P . '/settings/test-mail', [AdminController::class, 'testMail']);
$router->post($P . '/settings/test-ai', [AdminController::class, 'testAi']);
$router->post($P . '/settings/test-routes', [AdminController::class, 'testRoutes']);
$router->post($P . '/settings/test-viator', [AdminController::class, 'testViator']);
$router->post($P . '/settings/test-ipzentra', [AdminController::class, 'testIpzentra']);
$router->post($P . '/settings/test-bouncebell', [AdminController::class, 'testBounceBell']);
$router->post($P . '/settings/test-search-console', [AdminController::class, 'testSearchConsole']);
$router->post($P . '/settings/test-flights', [AdminController::class, 'testFlights']);
$router->post($P . '/partners/check-travelpayouts', [AdminController::class, 'checkTravelpayouts']);
$router->post($P . '/settings/{group}', [AdminController::class, 'saveSettings']);
$router->get($P . '/members', [AdminController::class, 'members']);
$router->post($P . '/members/spam', [AdminController::class, 'deleteSpam']);
$router->post($P . '/members/{id}/role', [AdminController::class, 'setRole']);
$router->get($P . '/partners', [AdminController::class, 'partners']);
$router->post($P . '/partners/add', [AdminController::class, 'addPartner']);
$router->post($P . '/partners/{slug}', [AdminController::class, 'savePartner']);
$router->post($P . '/partners/{slug}/test', [AdminController::class, 'testPartner']);
