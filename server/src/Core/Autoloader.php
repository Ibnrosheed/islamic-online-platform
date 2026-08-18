<?php
declare(strict_types=1);

namespace App\Core;

class Autoloader
{
    private static string $serverRoot;

    public static function register(string $serverRoot): void
    {
        self::$serverRoot = rtrim($serverRoot, '/\\') . DIRECTORY_SEPARATOR;

        spl_autoload_register(function (string $class) {
            $prefix = 'App\\';
            $len = strlen($prefix);

            if (strncmp($prefix, $class, $len) !== 0) {
                return;
            }

            $relativeClass = substr($class, $len);
            $parts = explode('\\', $relativeClass);

            if (count($parts) === 0) {
                return;
            }

            // 1. Direct match in server/src/Core or server/src/...
            $fileInSrc = self::$serverRoot . 'src' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
            if (file_exists($fileInSrc)) {
                require_once $fileInSrc;
                return;
            }

            // 2. Mapped root directory (e.g. App\Controllers\HealthController -> server/controllers/HealthController.php)
            $section = strtolower($parts[0]);
            $subPath = implode(DIRECTORY_SEPARATOR, array_slice($parts, 1));
            $fileInRoot = self::$serverRoot . $section . DIRECTORY_SEPARATOR . $subPath . '.php';
            if (file_exists($fileInRoot)) {
                require_once $fileInRoot;
                return;
            }

            // 3. Fallback for PascalCase directories if needed (e.g. server/Exceptions, server/Middleware)
            $fileInRootDirect = self::$serverRoot . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
            if (file_exists($fileInRootDirect)) {
                require_once $fileInRootDirect;
                return;
            }
        });
    }
}
