<?php
declare(strict_types=1);

// Error reporting configuration for development vs production
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Errors handled via JSON or logged

// Set default timezone
date_default_timezone_set('UTC');

// Register Autoloader
require_once __DIR__ . '/../src/Core/Autoloader.php';
\App\Core\Autoloader::register(__DIR__ . '/../src');

use App\Core\Router;
use App\Helpers\Env;
use App\Helpers\Response;
use App\Middleware\CorsMiddleware;

// Load Environment Configuration
Env::load(__DIR__ . '/../.env');
if (!file_exists(__DIR__ . '/../.env')) {
    Env::load(__DIR__ . '/../.env.example');
}

// Global Exception Handler
set_exception_handler(function (Throwable $e) {
    $isDev = Env::get('APP_ENV', 'development') === 'development';
    
    // Log error to storage/logs
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logMsg = sprintf("[%s] %s in %s:%d\nStack trace:\n%s\n\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @file_put_contents($logDir . '/error.log', $logMsg, FILE_APPEND);

    $errorDetails = $isDev ? [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ] : null;

    Response::serverError('An internal server error occurred', $errorDetails);
});

// Handle CORS
CorsMiddleware::handle();

// Initialize Router
$router = new Router();

// Load Routes
require_once __DIR__ . '/../routes/api.php';

// Dispatch Request
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($requestMethod, $requestUri);
