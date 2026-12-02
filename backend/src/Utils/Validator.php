<?php

namespace App\Utils;

/**
 * Small rule-based validator for arrays of input data (e.g. decoded JSON body).
 *
 * Usage:
 *   $v = new Validator($data, [
 *       'email' => 'required|email',
 *       'password' => 'required|min:6',
 *       'status' => 'in:todo,in-progress,done',
 *   ]);
 *   if ($v->fails()) { Response::validationError($v->errors()); }
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->run();
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }
    }

    private function applyRule(string $field, $value, string $rule): void
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

        switch ($name) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->addError($field, "{$field} is required");
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$field} must be a valid email address");
                }
                break;

            case 'min':
                if ($value !== null && $value !== '' && mb_strlen((string) $value) < (int) $param) {
                    $this->addError($field, "{$field} must be at least {$param} characters");
                }
                break;

            case 'max':
                if ($value !== null && $value !== '' && mb_strlen((string) $value) > (int) $param) {
                    $this->addError($field, "{$field} must not exceed {$param} characters");
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if ($value !== null && $value !== '' && !in_array($value, $allowed, true)) {
                    $this->addError($field, "{$field} must be one of: " . implode(', ', $allowed));
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->addError($field, "{$field} must be numeric");
                }
                break;

            case 'integer':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$field} must be an integer");
                }
                break;

            case 'date':
                if ($value !== null && $value !== '' && !self::isValidDate((string) $value)) {
                    $this->addError($field, "{$field} must be a valid date (YYYY-MM-DD)");
                }
                break;
        }
    }

    private static function isValidDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    private function addError(string $field, string $message): void
    {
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
}
