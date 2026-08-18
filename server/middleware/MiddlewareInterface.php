<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;

interface MiddlewareInterface
{
    /**
     * Process an incoming request.
     * Throw an exception or call Response helpers if the request should be halted.
     */
    public function process(Request $request): void;
}
