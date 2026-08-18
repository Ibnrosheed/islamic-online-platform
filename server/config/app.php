<?php
declare(strict_types=1);

use App\Helpers\Env;

return [
    'name' => Env::get('APP_NAME', 'Islamic Online Learning Platform'),
    'env' => Env::get('APP_ENV', 'development'),
    'debug' => (bool) Env::get('APP_DEBUG', true),
    'url' => Env::get('APP_URL', 'http://localhost:8000'),
    'timezone' => 'UTC',
    'version' => '1.0.0',
    'api_prefix' => '/api/v1',
];
