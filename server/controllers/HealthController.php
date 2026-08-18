<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Env;

class HealthController extends Controller
{
    public function check(Request $request): void
    {
        $dbStatus = Database::testServerConnection();

        $data = [
            'status' => 'healthy',
            'api' => [
                'name' => Env::get('APP_NAME', 'Islamic Online Learning Platform API'),
                'version' => 'v1',
                'environment' => Env::get('APP_ENV', 'development'),
                'serverTime' => gmdate('Y-m-d\TH:i:s\Z'),
                'phpVersion' => PHP_VERSION,
            ],
            'database' => [
                'type' => 'MySQL / PDO (InnoDB)',
                'connected' => $dbStatus['connected'],
                'serverVersion' => $dbStatus['version'],
                'message' => $dbStatus['message']
            ],
            'phase' => 'Phase 4 — Core PHP Backend Foundation & API Architecture'
        ];

        $this->success('Core PHP API Server is active and operational', $data);
    }
}
