<?php
declare(strict_types=1);

namespace App\Helpers;

class Response
{
    public static function json(
        bool $success,
        string $message,
        mixed $data = null,
        mixed $errors = null,
        int $statusCode = 200,
        array $meta = []
    ): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');

        $payload = [
            'success' => $success,
            'statusCode' => $statusCode,
            'message' => $message,
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z')
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if (!empty($meta)) {
            $payload['meta'] = $meta;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(string $message = 'Success', mixed $data = null, int $statusCode = 200, array $meta = []): void
    {
        self::json(true, $message, $data, null, $statusCode, $meta);
    }

    public static function error(string $message = 'Error', mixed $errors = null, int $statusCode = 400): void
    {
        self::json(false, $message, null, $errors, $statusCode);
    }

    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error($message, null, 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): void
    {
        self::error($message, null, 401);
    }

    public static function forbidden(string $message = 'Forbidden'): void
    {
        self::error($message, null, 403);
    }

    public static function serverError(string $message = 'Internal server error', mixed $errors = null): void
    {
        self::error($message, $errors, 500);
    }
}
