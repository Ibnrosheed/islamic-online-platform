<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\TestController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

/** @var Router $router */

// API Root Information
$router->get('/api', function (Request $request) {
    Response::success('Islamic Online Learning Platform REST API Foundation (Core PHP)', [
        'currentVersion' => 'v1',
        'endpoints' => [
            'health' => '/api/v1/health',
            'test' => '/api/v1/test'
        ],
        'documentation' => 'See /documentation/api/api_specification.md'
    ]);
});

// API v1 Versioned Routes Group
$router->group('/api/v1', function (Router $group) {
    // Health Check Endpoint
    $group->get('/health', [HealthController::class, 'check']);

    // Development Test Endpoints
    $group->get('/test', [TestController::class, 'index']);
    $group->post('/test', [TestController::class, 'echoPayload']);
});

// Backwards-compatible aliases
$router->get('/api/health', [HealthController::class, 'check']);
