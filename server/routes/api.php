<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Core\Router;
use App\Helpers\Response;

/** @var Router $router */

// Public Health & Status Route
$router->get('/api/health', [HealthController::class, 'check']);

// API Root Status Route
$router->get('/api', function () {
    Response::success('Islamic Online Learning Platform REST API v1 (Core PHP)');
});
