<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;

abstract class Service
{
    /**
     * Base Service class for business logic operations.
     */
    protected function throwError(string $message, int $statusCode = 400, mixed $errors = null): never
    {
        throw new AppException($message, $statusCode, $errors);
    }
}
