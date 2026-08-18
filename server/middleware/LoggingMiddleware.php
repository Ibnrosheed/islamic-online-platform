<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Logger;
use App\Core\Request;

class LoggingMiddleware implements MiddlewareInterface
{
    public function process(Request $request): void
    {
        Logger::info("Incoming Request: {$request->getMethod()} {$request->getPath()}", [
            'method' => $request->getMethod(),
            'path' => $request->getPath(),
            'ip' => $request->getClientIp(),
            'user_agent' => substr($request->getUserAgent(), 0, 100)
        ]);
    }
}
