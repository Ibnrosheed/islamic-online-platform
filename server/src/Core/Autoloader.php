<?php
declare(strict_types=1);

namespace App\Core;

class Autoloader
{
    private static string $baseDir;

    public static function register(string $baseDir): void
    {
        self::$baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        spl_autoload_register(function (string $class) {
            $prefix = 'App\\';
            $len = strlen($prefix);

            if (strncmp($prefix, $class, $len) !== 0) {
                return;
            }

            $relativeClass = substr($class, $len);
            $file = self::$baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (file_exists($file)) {
                require_once $file;
                return;
            }

            // Fallback: Check mapped root directories (config, controllers, helpers, middleware, models, services, validators)
            $parts = explode('\\', $relativeClass);
            if (count($parts) >= 2) {
                $dir = strtolower($parts[0]);
                $subPath = implode(DIRECTORY_SEPARATOR, array_slice($parts, 1));
                $altFile = self::$baseDir . '..' . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . $subPath . '.php';
                if (file_exists($altFile)) {
                    require_once $altFile;
                }
            }
        });
    }
}
