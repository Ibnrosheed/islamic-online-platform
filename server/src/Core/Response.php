<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    /**
     * Send standard structured JSON response.
     */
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

    public static function created(string $message = 'Resource created successfully', mixed $data = null, array $meta = []): void
    {
        self::json(true, $message, $data, null, 201, $meta);
    }

    public static function noContent(): void
    {
        http_response_code(204);
        exit;
    }

    public static function error(string $message = 'Error', mixed $errors = null, int $statusCode = 400): void
    {
        self::json(false, $message, null, $errors, $statusCode);
    }

    public static function badRequest(string $message = 'Bad Request', mixed $errors = null): void
    {
        self::error($message, $errors, 400);
    }

    public static function unauthorized(string $message = 'Unauthorized'): void
    {
        self::error($message, null, 401);
    }

    public static function forbidden(string $message = 'Forbidden'): void
    {
        self::error($message, null, 403);
    }

    public static function notFound(string $message = 'Resource not found'): void
    {
        self::error($message, null, 404);
    }

    public static function methodNotAllowed(string $message = 'Method Not Allowed', array $allowedMethods = []): void
    {
        if (!empty($allowedMethods)) {
            header('Allow: ' . implode(', ', $allowedMethods));
        }
        self::error($message, !empty($allowedMethods) ? ['allowed_methods' => $allowedMethods] : null, 405);
    }

    public static function conflict(string $message = 'Conflict', mixed $errors = null): void
    {
        self::error($message, $errors, 409);
    }

    public static function unprocessable(string $message = 'Validation failed', mixed $errors = null): void
    {
        self::error($message, $errors, 422);
    }

    public static function tooManyRequests(string $message = 'Too Many Requests', int $retryAfterSeconds = 60): void
    {
        header("Retry-After: {$retryAfterSeconds}");
        self::error($message, ['retry_after' => $retryAfterSeconds], 429);
    }

    public static function serverError(string $message = 'Internal server error', mixed $errors = null): void
    {
        self::error($message, $errors, 500);
    }
}
