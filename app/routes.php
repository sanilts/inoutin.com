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

$router->get('/search', [App\Controllers\SearchController::class, 'index']);
$router->get('/robots.txt', [App\Controllers\SeoController::class, 'robots']);
$router->get('/sitemap.xml', [App\Controllers\SeoController::class, 'index']);
$router->get('/sitemaps/{name}.xml', [App\Controllers\SeoController::class, 'file']);
$router->get('/plan', [App\Controllers\TripController::class, 'builder']);
$router->get('/plan/nearby', [PlanController::class, 'index']);
$router->get('/api/destinations/search', [App\Controllers\TripController::class, 'search']);
$router->post('/api/trip', [App\Controllers\TripController::class, 'create']);
$router->get('/trip/{token}', [App\Controllers\TripController::class, 'show']);
$router->get('/trip/{token}/calendar.ics', [App\Controllers\TripController::class, 'calendar']);
$router->post('/api/trip/{token}/edit', [App\Controllers\TripController::class, 'edit']);
$router->post('/api/trip/{token}/save', [App\Controllers\TripController::class, 'save']);
$router->post('/api/trip/{token}/delete', [App\Controllers\TripController::class, 'delete']);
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
$router->get('/destinations/{country}/{place}/restaurants', [App\Controllers\RestaurantsController::class, 'place']);
$router->get('/restaurants/{country}/{slug}', [App\Controllers\RestaurantsController::class, 'show']);
$router->get('/restaurants/{country}/{slug}/review', [ReviewController::class, 'restaurantForm']);
$router->post('/restaurants/{country}/{slug}/review', [ReviewController::class, 'restaurantSave']);
$router->get('/media/r/{id}', [App\Controllers\RestaurantsController::class, 'media']);
$router->get('/media/d/{id}', [DestinationsController::class, 'media']);
$router->get('/media/a/{id}', [ThingsController::class, 'media']);
$router->get('/media/v/{code}', [App\Controllers\ToursController::class, 'media']);
$router->get('/api/tours', [App\Controllers\ToursController::class, 'api']);

// things to do: reviews
$router->get('/things-to-do/{country}/{slug}/review', [ReviewController::class, 'form']);
$router->post('/things-to-do/{country}/{slug}/review', [ReviewController::class, 'save']);
$router->get('/destinations/{country}/{place}/review', [App\Controllers\ReviewController::class, 'destinationForm']);
$router->post('/destinations/{country}/{place}/review', [App\Controllers\ReviewController::class, 'destinationSave']);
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
$router->get('/credits', [PageController::class, 'credits']);
$router->get('/delete-account', [PageController::class, 'deleteAccount']);
$router->post('/locale', [App\Controllers\LocaleController::class, 'save']);

// blog
$router->get('/blog', [App\Controllers\BlogController::class, 'index']);
$router->get('/blog/feed.xml', [App\Controllers\BlogController::class, 'feed']);
$router->get('/blog/category/{slug}', [App\Controllers\BlogController::class, 'category']);
$router->get('/blog/tag/{slug}', [App\Controllers\BlogController::class, 'tag']);
$router->get('/blog/{slug}', [App\Controllers\BlogController::class, 'show']);
$router->post('/blog/{slug}/comment', [App\Controllers\BlogController::class, 'comment']);
$router->get('/media/b/{file}', [App\Controllers\BlogController::class, 'media']);

// cookieless visitor counting
$router->post('/s', [App\Controllers\StatsController::class, 'hit']);

// flights (Travelpayouts Aviasales)
$router->get('/flights', [App\Controllers\FlightsController::class, 'index']);
$router->get('/api/flights/places', [App\Controllers\FlightsController::class, 'places']);
$router->get('/api/flights/calendar', [App\Controllers\FlightsController::class, 'calendar']);
$router->get('/api/flights/popular', [App\Controllers\FlightsController::class, 'popular']);

// affiliate click-outs
$router->get('/go/{partner}', [App\Controllers\GoController::class, 'go']);
$router->post('/go/{partner}', [App\Controllers\GoController::class, 'confirmed']);

// inoutin Android app (JSON, bearer-token sign-in): see AppApiController
(static function ($router): void {
    $A = App\Controllers\AppApiController::class;
    $p = '/api/app/v1';
    foreach ([
        ['get', '/config', 'config'], ['get', '/home', 'home'], ['get', '/search', 'search'],
        ['get', '/countries', 'countries'], ['get', '/countries/{slug}', 'country'],
        ['get', '/destinations/{id}', 'destination'], ['get', '/destinations/{id}/things', 'destinationThings'], ['get', '/destinations/{id}/restaurants', 'destinationRestaurants'],
        ['get', '/things/{id}', 'thing'], ['get', '/restaurants/{id}', 'restaurant'],
        ['get', '/reviews', 'reviews'], ['post', '/reviews', 'saveReview'], ['post', '/reviews/{id}/delete', 'deleteReview'],
        ['post', '/reviews/{id}/helpful', 'helpful'], ['post', '/reviews/{id}/report', 'report'],
        ['post', '/trips', 'buildTrip'], ['get', '/trips/{token}', 'trip'], ['post', '/trips/{token}/edit', 'editTrip'],
        ['post', '/trips/{token}/save', 'saveTrip'], ['post', '/trips/{token}/delete', 'deleteTrip'], ['post', '/dayout', 'dayOut'],
        ['get', '/blog', 'blog'], ['get', '/blog/{slug}', 'post'],
        ['post', '/auth/signin', 'signin'], ['post', '/auth/signup', 'signup'], ['post', '/auth/forgot', 'forgot'], ['post', '/auth/signout', 'signout'],
        ['get', '/me', 'me'], ['get', '/me/trips', 'myTrips'], ['get', '/me/reviews', 'myReviews'], ['post', '/me/name', 'setName'],
        ['post', '/me/password', 'setPassword'], ['post', '/me/resend', 'resend'], ['post', '/me/delete', 'deleteAccount'],
    ] as [$m, $path, $fn]) {
        $router->{$m}($p . $path, [$A, $fn]);
    }
})($router);
