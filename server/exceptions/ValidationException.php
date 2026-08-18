<?php
declare(strict_types=1);

namespace App\Exceptions;

class ValidationException extends AppException
{
    public function __construct(string $message = 'Validation failed', array $errors = [])
    {
        parent::__construct($message, 422, $errors);
    }
}
