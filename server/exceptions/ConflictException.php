<?php
declare(strict_types=1);

namespace App\Exceptions;

class ConflictException extends AppException
{
    public function __construct(string $message = 'Resource conflict', mixed $errors = null)
    {
        parent::__construct($message, 409, $errors);
    }
}
