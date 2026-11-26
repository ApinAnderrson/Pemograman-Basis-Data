<?php

namespace App\Core;

use DateTimeImmutable;
use LogicException;

final class Validator
{
    private array $errors = [];

    public function run(array $data, array $rules, array $messages = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $definition) {
            $checks = explode('|', $definition);
            $value = $data[$field] ?? null;
            $empty = $value === null || $value === '' || $value === [];

            if ((in_array('if_exist', $checks, true) && !array_key_exists($field, $data))
                || ($empty && in_array('permit_empty', $checks, true))) {
                continue;
            }

            foreach ($checks as $check) {
                preg_match('/^([a-z_]+)(?:\[(.*)\])?$/D', $check, $parts);
                $rule = $parts[1] ?? $check;
                $parameter = $parts[2] ?? '';

                if (!$this->passes($rule, $parameter, $value, $data, $empty)) {
                    $this->errors[$field] = $messages[$field][$rule] ?? "Nilai {$field} tidak valid ({$rule}).";
                    break;
                }
            }
        }

        return $this->errors === [];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function passes(string $rule, string $parameter, mixed $value, array $data, bool $empty): bool
    {
        if ($rule === 'required') {
            return !$empty && (!is_string($value) || trim($value) !== '');
        }
        if ($rule === 'permit_empty' || $rule === 'if_exist') {
            return true;
        }
        if (!is_scalar($value)) {
            return false;
        }

        $text = (string) $value;
        return match ($rule) {
            'min_length' => mb_strlen($text) >= (int) $parameter,
            'max_length' => mb_strlen($text) <= (int) $parameter,
            'regex_match' => preg_match($parameter, $text) === 1,
            'is_natural' => ctype_digit($text),
            'is_natural_no_zero' => ctype_digit($text) && (int) $text > 0,
            'decimal' => preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/D', $text) === 1,
            'less_than' => is_numeric($value) && $value < (float) $parameter,
            'less_than_equal_to' => is_numeric($value) && $value <= (float) $parameter,
            'greater_than_equal_to' => is_numeric($value) && $value >= (float) $parameter,
            'in_list' => in_array($text, explode(',', $parameter), true),
            'valid_email' => filter_var($text, FILTER_VALIDATE_EMAIL) !== false,
            'valid_date' => self::isDate($text),
            'valid_time' => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $text) === 1,
            'is_unique' => $this->isUnique($parameter, $text, $data),
            default => throw new LogicException("Unknown validation rule: $rule"),
        };
    }

    public static function isDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return false;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $parsed && $parsed->format('Y-m-d') === $value;
    }

    private function isUnique(string $parameter, string $value, array $data): bool
    {
        [$target, $ignoreColumn, $ignoreValue] = array_pad(explode(',', $parameter), 3, null);
        [$table, $column] = explode('.', $target, 2);
        $query = Database::connect()->table($table)->where($column, $value);

        if ($ignoreColumn !== null) {
            if (preg_match('/^{(\w+)}$/D', $ignoreValue ?? '', $matches)) {
                $ignoreValue = $data[$matches[1]] ?? null;
            }
            if ($ignoreValue !== null) {
                $query->where($ignoreColumn . ' !=', $ignoreValue);
            }
        }

        return $query->countAllResults() === 0;
    }
}
