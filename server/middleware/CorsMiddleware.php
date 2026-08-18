<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Env;

class CorsMiddleware
{
    public static function handle(): void
    {
        $allowedOriginsStr = (string) Env::get('ALLOWED_ORIGINS', 'http://localhost:5173,http://localhost:3000');
        $allowedOrigins = array_map('trim', explode(',', $allowedOriginsStr));
        
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array($origin, $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
        } elseif (Env::get('APP_ENV') === 'development' && empty($origin)) {
            header('Access-Control-Allow-Origin: *');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight OPTIONS request
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
