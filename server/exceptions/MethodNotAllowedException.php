<?php
declare(strict_types=1);

namespace App\Exceptions;

class MethodNotAllowedException extends AppException
{
    private array $allowedMethods;

    public function __construct(string $message = 'Method not allowed', array $allowedMethods = [])
    {
        $this->allowedMethods = $allowedMethods;
        parent::__construct($message, 405, ['allowed_methods' => $allowedMethods]);
    }

    public function getAllowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
