<?php
declare(strict_types=1);

namespace App\Exceptions;

class BadRequestException extends AppException
{
    public function __construct(string $message = 'Bad request', mixed $errors = null)
    {
        parent::__construct($message, 400, $errors);
    }
}
