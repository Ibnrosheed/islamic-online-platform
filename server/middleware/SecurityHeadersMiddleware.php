<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(Request $request): void
    {
        self::handle();
    }

    public static function handle(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }
}
