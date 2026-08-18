<?php
declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class BadRequestException extends AppException
{
    public function __construct(string $message = 'Bad request', mixed $errors = null)
    {
        parent::__construct($message, 400, $errors);
    }
}

class UnauthorizedException extends AppException
{
    public function __construct(string $message = 'Unauthorized access')
    {
        parent::__construct($message, 401);
    }
}

class ForbiddenException extends AppException
{
    public function __construct(string $message = 'Access forbidden')
    {
        parent::__construct($message, 403);
    }
}

class ConflictException extends AppException
{
    public function __construct(string $message = 'Resource conflict', mixed $errors = null)
    {
        parent::__construct($message, 409, $errors);
    }
}

class DatabaseException extends AppException
{
    public function __construct(string $message = 'A database error occurred', ?Throwable $previous = null)
    {
        parent::__construct($message, 500, null, $previous);
    }
}
