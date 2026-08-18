<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Exceptions\ForbiddenException;
use App\Helpers\Env;

class TestController extends Controller
{
    /**
     * GET /api/v1/test
     * Minimal development test endpoint.
     */
    public function index(Request $request): void
    {
        $this->ensureDevelopmentOnly();

        $data = [
            'message' => 'API v1 development test endpoint is operational.',
            'echo' => [
                'method' => $request->getMethod(),
                'path' => $request->getPath(),
                'ip' => $request->getClientIp(),
                'queryParams' => $request->getQueryParams(),
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z')
            ],
            'info' => 'This endpoint is available exclusively in development environment.'
        ];

        $this->success('Test endpoint reached successfully', $data);
    }

    /**
     * POST /api/v1/test
     * Tests request body parsing and validation.
     */
    public function echoPayload(Request $request): void
    {
        $this->ensureDevelopmentOnly();

        $validated = $this->validate($request, [
            'name' => 'required|string|min:2|max:50',
            'email' => 'required|email',
            'role' => 'required|in:SUPER_ADMIN,ADMIN,TEACHER,STUDENT'
        ]);

        $this->created('Payload validated successfully', [
            'received' => $validated,
            'clientIp' => $request->getClientIp()
        ]);
    }

    private function ensureDevelopmentOnly(): void
    {
        if (Env::get('APP_ENV', 'development') !== 'development') {
            throw new ForbiddenException('Development test endpoints are disabled in production mode.');
        }
    }
}
