<?php
declare(strict_types=1);

namespace App\Core;

class Logger
{
    private static string $logDir = __DIR__ . '/../../storage/logs';

    private static array $sensitiveKeys = [
        'password',
        'password_hash',
        'password_confirmation',
        'token',
        'authorization',
        'secret',
        'api_key',
        'card_number',
        'cvv',
    ];

    public static function setLogDir(string $dir): void
    {
        self::$logDir = rtrim($dir, '/\\');
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context, 'app.log');
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('DEBUG', $message, $context, 'app.log');
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context, 'app.log');
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context, 'error.log');
    }

    public static function security(string $message, array $context = []): void
    {
        self::log('SECURITY', $message, $context, 'security.log');
    }

    public static function log(string $level, string $message, array $context = [], string $filename = 'app.log'): void
    {
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0755, true);
        }

        $sanitizedContext = self::sanitize($context);
        $contextStr = !empty($sanitizedContext) ? ' | Context: ' . json_encode($sanitizedContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $logLine = sprintf(
            "[%s] [%s] [IP:%s] %s%s\n",
            gmdate('Y-m-d H:i:s T'),
            strtoupper($level),
            $ip,
            $message,
            $contextStr
        );

        @file_put_contents(self::$logDir . '/' . $filename, $logLine, FILE_APPEND | LOCK_EX);
    }

    private static function sanitize(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::$sensitiveKeys, true)) {
                $sanitized[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
}
