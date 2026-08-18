<?php
declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

class AppException extends Exception
{
    protected int $statusCode = 500;
    protected mixed $errors = null;

    public function __construct(string $message = 'An application error occurred', int $statusCode = 500, mixed $errors = null, ?Throwable $previous = null)
    {
        $this->statusCode = $statusCode;
        $this->errors = $errors;
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrors(): mixed
    {
        return $this->errors;
    }
}
