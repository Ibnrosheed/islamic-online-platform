<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\HealthController;
use App\Controllers\TestController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthenticationMiddleware;

/** @var Router $router */

// API Root Information
$router->get('/api', function (Request $request) {
    Response::success('Islamic Online Learning Platform REST API Foundation (Core PHP)', [
        'currentVersion' => 'v1',
        'endpoints' => [
            'health' => '/api/v1/health',
            'auth' => [
                'register' => 'POST /api/v1/auth/register',
                'login' => 'POST /api/v1/auth/login',
                'refresh' => 'POST /api/v1/auth/refresh',
                'logout' => 'POST /api/v1/auth/logout',
                'me' => 'GET /api/v1/auth/me',
                'changePassword' => 'POST /api/v1/auth/change-password',
                'forgotPassword' => 'POST /api/v1/auth/forgot-password',
                'resetPassword' => 'POST /api/v1/auth/reset-password',
                'verifyEmail' => 'POST /api/v1/auth/verify-email',
                'resendVerification' => 'POST /api/v1/auth/resend-verification',
            ],
            'test' => '/api/v1/test'
        ],
        'documentation' => 'See /documentation/api/api_specification.md'
    ]);
});

// API v1 Versioned Routes Group
$router->group('/api/v1', function (Router $group) {
    // Health Check Endpoint
    $group->get('/health', [HealthController::class, 'check']);

    // Authentication Endpoints Group
    $group->group('/auth', function (Router $auth) {
        // Public Authentication Endpoints
        $auth->post('/register', [AuthController::class, 'register']);
        $auth->post('/login', [AuthController::class, 'login']);
        $auth->post('/refresh', [AuthController::class, 'refresh']);
        $auth->post('/logout', [AuthController::class, 'logout']);
        $auth->post('/forgot-password', [AuthController::class, 'forgotPassword']);
        $auth->post('/reset-password', [AuthController::class, 'resetPassword']);
        $auth->post('/verify-email', [AuthController::class, 'verifyEmail']);
        $auth->post('/resend-verification', [AuthController::class, 'resendVerification']);

        // Protected Authentication Endpoints (Requires Valid JWT Bearer Token)
        $auth->get('/me', [AuthController::class, 'me'], [AuthenticationMiddleware::class]);
        $auth->post('/change-password', [AuthController::class, 'changePassword'], [AuthenticationMiddleware::class]);
    });

    // Development Test Endpoints
    $group->get('/test', [TestController::class, 'index']);
    $group->post('/test', [TestController::class, 'echoPayload']);
});

// Backwards-compatible aliases
$router->get('/api/health', [HealthController::class, 'check']);
