<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DestinationsController;
use App\Controllers\GeoController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\PlanController;
use App\Controllers\ReviewController;
use App\Controllers\ThingsController;

/** @var App\Core\Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);

$router->get('/plan', [PlanController::class, 'index']);
$router->post('/api/plan', [PlanController::class, 'api']);
$router->post('/api/plan/summary', [PlanController::class, 'summary']);

$router->get('/api/geo/search', [GeoController::class, 'search']);
$router->get('/api/geo/reverse', [GeoController::class, 'reverse']);

$router->get('/destinations', [DestinationsController::class, 'index']);
$router->get('/destinations/{country}', [DestinationsController::class, 'country']);
$router->get('/destinations/{country}/things-to-do', [ThingsController::class, 'country']);
$router->get('/destinations/{country}/{place}', [DestinationsController::class, 'show']);
$router->get('/destinations/{country}/{place}/things-to-do', [ThingsController::class, 'place']);
$router->get('/things-to-do/{country}/{slug}', [ThingsController::class, 'show']);
$router->get('/media/d/{id}', [DestinationsController::class, 'media']);
$router->get('/media/a/{id}', [ThingsController::class, 'media']);

// things to do: reviews
$router->get('/things-to-do/{country}/{slug}/review', [ReviewController::class, 'form']);
$router->post('/things-to-do/{country}/{slug}/review', [ReviewController::class, 'save']);
$router->post('/reviews/{id}/delete', [ReviewController::class, 'delete']);
$router->post('/reviews/{id}/helpful', [ReviewController::class, 'helpful']);
$router->post('/reviews/{id}/report', [ReviewController::class, 'report']);

// accounts
$router->get('/signup', [AuthController::class, 'signupForm']);
$router->post('/signup', [AuthController::class, 'signup']);
$router->get('/signin', [AuthController::class, 'signinForm']);
$router->post('/signin', [AuthController::class, 'signin']);
$router->post('/signout', [AuthController::class, 'signout']);
$router->get('/verify', [AuthController::class, 'verify']);
$router->get('/forgot', [AuthController::class, 'forgotForm']);
$router->post('/forgot', [AuthController::class, 'forgot']);
$router->get('/reset', [AuthController::class, 'resetForm']);
$router->post('/reset', [AuthController::class, 'reset']);
$router->get('/account', [AuthController::class, 'account']);
$router->post('/account/resend', [AuthController::class, 'resend']);
$router->post('/account/name', [AuthController::class, 'updateName']);
$router->post('/account/password', [AuthController::class, 'updatePassword']);
$router->get('/account/export', [AuthController::class, 'export']);
$router->post('/account/delete', [AuthController::class, 'delete']);

// policies
$router->get('/privacy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/review-guidelines', [PageController::class, 'guidelines']);

// admin
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/reviews', [AdminController::class, 'reviews']);
$router->post('/admin/reviews/{id}', [AdminController::class, 'decide']);
$router->get('/admin/settings', [AdminController::class, 'settings']);
$router->post('/admin/settings/test-mail', [AdminController::class, 'testMail']);
$router->post('/admin/settings/test-ai', [AdminController::class, 'testAi']);
$router->post('/admin/settings/test-routes', [AdminController::class, 'testRoutes']);
$router->post('/admin/settings/{group}', [AdminController::class, 'saveSettings']);
$router->get('/admin/members', [AdminController::class, 'members']);
$router->get('/admin/partners', [AdminController::class, 'partners']);
$router->post('/admin/partners/add', [AdminController::class, 'addPartner']);
$router->post('/admin/partners/{slug}', [AdminController::class, 'savePartner']);

// affiliate click-outs
$router->get('/go/{partner}', [App\Controllers\GoController::class, 'go']);
