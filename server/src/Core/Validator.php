<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;

class Validator
{
    private array $data;
    private array $rules;
    private array $customMessages;
    private array $errors = [];
    private array $validatedData = [];

    public function __construct(array $data, array $rules, array $customMessages = [])
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->customMessages = $customMessages;
    }

    /**
     * Statically validate and return validated data or throw ValidationException.
     */
    public static function make(array $data, array $rules, array $customMessages = []): self
    {
        $validator = new self($data, $rules, $customMessages);
        $validator->run();
        return $validator;
    }

    public static function validate(array $data, array $rules, array $customMessages = []): array
    {
        $validator = self::make($data, $rules, $customMessages);
        if ($validator->fails()) {
            throw new ValidationException('Validation failed', $validator->errors());
        }
        return $validator->validated();
    }

    public function run(): void
    {
        $this->errors = [];
        $this->validatedData = [];

        foreach ($this->rules as $field => $ruleString) {
            $rulesList = is_array($ruleString) ? $ruleString : explode('|', (string) $ruleString);
            $value = $this->data[$field] ?? null;
            $isRequired = in_array('required', $rulesList, true);

            if ($value === null || $value === '') {
                if ($isRequired) {
                    $this->addError($field, 'required', "The {$field} field is required.");
                }
                continue;
            }

            foreach ($rulesList as $rule) {
                if ($rule === 'required') {
                    continue;
                }

                $params = [];
                if (str_contains($rule, ':')) {
                    [$ruleName, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                } else {
                    $ruleName = $rule;
                }

                $this->applyRule($field, $value, $ruleName, $params);
            }

            if (!isset($this->errors[$field])) {
                $this->validatedData[$field] = $value;
            }
        }
    }

    private function applyRule(string $field, mixed $value, string $rule, array $params): void
    {
        switch ($rule) {
            case 'string':
                if (!is_string($value)) {
                    $this->addError($field, 'string', "The {$field} must be a string.");
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, 'numeric', "The {$field} must be a number.");
                }
                break;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, 'integer', "The {$field} must be an integer.");
                }
                break;

            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'email', "The {$field} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) ($params[0] ?? 0);
                if (is_string($value)) {
                    if (mb_strlen($value) < $min) {
                        $this->addError($field, 'min', "The {$field} must be at least {$min} characters.");
                    }
                } elseif (is_int($value) || is_float($value)) {
                    if ($value < $min) {
                        $this->addError($field, 'min', "The {$field} must be at least {$min}.");
                    }
                } elseif (is_array($value) && count($value) < $min) {
                    $this->addError($field, 'min', "The {$field} must contain at least {$min} items.");
                }
                break;

            case 'max':
                $max = (int) ($params[0] ?? PHP_INT_MAX);
                if (is_string($value)) {
                    if (mb_strlen($value) > $max) {
                        $this->addError($field, 'max', "The {$field} must not exceed {$max} characters.");
                    }
                } elseif (is_int($value) || is_float($value)) {
                    if ($value > $max) {
                        $this->addError($field, 'max', "The {$field} must not exceed {$max}.");
                    }
                } elseif (is_array($value) && count($value) > $max) {
                    $this->addError($field, 'max', "The {$field} must not contain more than {$max} items.");
                }
                break;

            case 'in':
                if (!in_array((string) $value, $params, true)) {
                    $allowed = implode(', ', $params);
                    $this->addError($field, 'in', "The {$field} must be one of: {$allowed}.");
                }
                break;

            case 'date':
                if (!strtotime((string) $value)) {
                    $this->addError($field, 'date', "The {$field} is not a valid date.");
                }
                break;

            case 'boolean':
                $accepted = [true, false, 0, 1, '0', '1', 'true', 'false'];
                if (!in_array($value, $accepted, true)) {
                    $this->addError($field, 'boolean', "The {$field} must be a boolean.");
                }
                break;

            case 'array':
                if (!is_array($value)) {
                    $this->addError($field, 'array', "The {$field} must be an array.");
                }
                break;

            case 'same':
                $otherField = $params[0] ?? '';
                if (($this->data[$otherField] ?? null) !== $value) {
                    $this->addError($field, 'same', "The {$field} must match {$otherField}.");
                }
                break;

            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, 'url', "The {$field} must be a valid URL.");
                }
                break;
        }
    }

    private function addError(string $field, string $rule, string $defaultMessage): void
    {
        $customKey = "{$field}.{$rule}";
        $message = $this->customMessages[$customKey] ?? $this->customMessages[$field] ?? $defaultMessage;
        $this->errors[$field][] = $message;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->validatedData;
    }
}
