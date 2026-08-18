<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;

abstract class Controller
{
    /**
     * Validate incoming request against rules.
     * Throws ValidationException if validation fails.
     */
    protected function validate(Request $request, array $rules, array $customMessages = []): array
    {
        return Validator::validate($request->all(), $rules, $customMessages);
    }

    protected function json(bool $success, string $message, mixed $data = null, mixed $errors = null, int $statusCode = 200, array $meta = []): void
    {
        Response::json($success, $message, $data, $errors, $statusCode, $meta);
    }

    protected function success(string $message = 'Success', mixed $data = null, int $statusCode = 200, array $meta = []): void
    {
        Response::success($message, $data, $statusCode, $meta);
    }

    protected function created(string $message = 'Resource created', mixed $data = null, array $meta = []): void
    {
        Response::created($message, $data, $meta);
    }

    protected function error(string $message = 'Error', mixed $errors = null, int $statusCode = 400): void
    {
        Response::error($message, $errors, $statusCode);
    }

    protected function notFound(string $message = 'Resource not found'): void
    {
        Response::notFound($message);
    }

    protected function badRequest(string $message = 'Bad request', mixed $errors = null): void
    {
        Response::badRequest($message, $errors);
    }

    protected function unauthorized(string $message = 'Unauthorized'): void
    {
        Response::unauthorized($message);
    }

    protected function forbidden(string $message = 'Forbidden'): void
    {
        Response::forbidden($message);
    }
}
