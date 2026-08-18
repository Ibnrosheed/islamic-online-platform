<?php
declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class DatabaseException extends AppException
{
    public function __construct(string $message = 'A database error occurred', ?Throwable $previous = null)
    {
        parent::__construct($message, 500, null, $previous);
    }
}
