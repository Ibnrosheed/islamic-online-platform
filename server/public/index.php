<?php
declare(strict_types=1);

/**
 * Islamic Online Learning Platform — Core PHP API Entry Point
 */

// Register Autoloader
require_once __DIR__ . '/../src/Core/Autoloader.php';
\App\Core\Autoloader::register(__DIR__ . '/..');

use App\Core\Application;

// Bootstrap and execute application
$app = Application::bootstrap(dirname(__DIR__));
$app->run();
