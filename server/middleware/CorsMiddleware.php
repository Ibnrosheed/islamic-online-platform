<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Helpers\Env;

class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $request): void
    {
        self::handle();
    }

    public static function handle(): void
    {
        $allowedOriginsStr = (string) Env::get('ALLOWED_ORIGINS', 'http://localhost:5173,http://localhost:3000,http://127.0.0.1:5173');
        $allowedOrigins = array_map('trim', explode(',', $allowedOriginsStr));
        
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array($origin, $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
        } elseif (Env::get('APP_ENV', 'development') === 'development' && empty($origin)) {
            // Development CLI or direct access
            header('Access-Control-Allow-Origin: *');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight OPTIONS request
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (strtoupper($method) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
