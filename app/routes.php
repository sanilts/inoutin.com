<?php
declare(strict_types=1);

use App\Controllers\DestinationsController;
use App\Controllers\GeoController;
use App\Controllers\HomeController;
use App\Controllers\PlanController;

/** @var App\Core\Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);

$router->get('/plan', [PlanController::class, 'index']);

$router->get('/api/geo/search', [GeoController::class, 'search']);
$router->get('/api/geo/reverse', [GeoController::class, 'reverse']);

$router->get('/destinations', [DestinationsController::class, 'index']);
$router->get('/destinations/{country}', [DestinationsController::class, 'country']);
$router->get('/destinations/{country}/{place}', [DestinationsController::class, 'show']);
$router->get('/media/d/{id}', [DestinationsController::class, 'media']);
