<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Env;
use App\Helpers\Response;

class HealthController
{
    public function check(): void
    {
        $dbStatus = Database::testServerConnection();

        $data = [
            'status' => 'healthy',
            'app' => [
                'name' => Env::get('APP_NAME', 'Islamic Online Learning Platform'),
                'environment' => Env::get('APP_ENV', 'development'),
                'phpVersion' => PHP_VERSION,
                'serverTime' => gmdate('Y-m-d H:i:s T')
            ],
            'database' => [
                'type' => 'MySQL / PDO',
                'connected' => $dbStatus['connected'],
                'serverVersion' => $dbStatus['version'],
                'message' => $dbStatus['message']
            ],
            'phase' => 'Phase 2 — Project Setup & Environment Verification'
        ];

        Response::success('Core PHP API Server is active and operational', $data);
    }
}
