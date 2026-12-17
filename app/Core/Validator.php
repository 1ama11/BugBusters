<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\PasswordPolicy;
use PDO;

/**
 * Reusable server-side validation used by every controller.
 *
 *   $v = new Validator($_POST, [
 *       'name'  => 'required|min:3|max:60',
 *       'email' => 'required|email|unique:users,email',
 *       'key'   => ['required', 'regex:/^[A-Z][A-Z0-9]{1,4}$/'],   // array form when a rule contains "|"
 *   ], $pdo);
 *   if (!$v->passes()) { $errors = $v->errors(); }
 *
 * Rules: required, nullable, email, min, max, in, date, not_past, int, between, matches,
 * regex, password, unique, exists. Only the first failing rule of a field is reported.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $validated = [];

    /**
     * @param array<string, mixed>               $data
     * @param array<string, string|list<string>> $rules
     * @param array<string, string>              $labels   Friendly field names, e.g. ['name' => 'Full name']
     * @param array<string, string>              $messages Custom messages, e.g. ['key.regex' => 'Use 2-5 letters.']
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        private readonly ?PDO $db = null,
        private readonly array $labels = [],
        private readonly array $messages = [],
    ) {
    }

    public function passes(): bool
    {
        $this->errors = [];
        $this->validated = [];
        foreach ($this->rules as $field => $fieldRules) {
            $fieldRules = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $this->value($field);
            $this->validated[$field] = $value;

            if ($this->isEmpty($value) && in_array('nullable', $fieldRules, true)) {
                $this->validated[$field] = null;
                continue;
            }
            foreach ($fieldRules as $rule) {
                $message = $this->check($field, $value, $rule);
                if ($message !== null) {
                    $ruleName = explode(':', $rule, 2)[0];
                    $this->errors[$field] = $this->messages["$field.$ruleName"] ?? $message;
                    break;
                }
            }
        }
        return $this->errors === [];
    }

    /** @return array<string, string> field => message */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed> */
    public function validated(): array
    {
        return $this->validated;
    }

    /** Returns an error message, or null when the rule passes. */
    private function check(string $field, mixed $value, string $rule): ?string
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');
        $label = $this->label($field);
        $lower = mb_strtolower($label); // used in the middle of a sentence

        if ($name === 'required') {
            return $this->isEmpty($value) ? "$label is required." : null;
        }
        if ($this->isEmpty($value) || $name === 'nullable') {
            return null; // other rules only check values that were given
        }
        $text = is_scalar($value) ? (string) $value : '';

        return match ($name) {
            'email'    => $this->isEmail($text) ? null : 'Enter a valid email address, e.g. name@company.com.',
            'min'      => mb_strlen($text) >= (int) $param ? null : "$label must be at least $param characters.",
            'max'      => mb_strlen($text) <= (int) $param ? null : "$label must be $param characters or fewer.",
            'in'       => in_array($text, explode(',', $param), true) ? null : "Choose a valid $lower.",
            'date'     => $this->isDate($text) ? null : "$label must be a valid date.",
            'not_past' => $this->isDate($text) && $text >= date('Y-m-d') ? null : "$label cannot be in the past.",
            'int'      => filter_var($text, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
            'between'  => $this->isBetween($text, $param) ? null : "$label must be between " . str_replace(',', ' and ', $param) . '.',
            'matches'  => $text === (string) $this->value($param) ? null : "$label does not match.",
            'regex'    => preg_match($param, $text) === 1 ? null : "$label has an invalid format.",
            'password' => PasswordPolicy::check($text),
            'unique'   => $this->isUnique($text, $param) ? null : "This $lower is already in use.",
            'exists'   => $this->exists($text, $param) ? null : "Choose a valid $lower.",
            default    => throw new \InvalidArgumentException("Unknown validation rule: $name"),
        };
    }

    private function value(string $field): mixed
    {
        $value = $this->data[$field] ?? null;
        // Text is trimmed (FR: "after removing leading and trailing spaces"), passwords are kept exactly
        return is_string($value) && !str_contains($field, 'password') ? trim($value) : $value;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /** "project_id" -> "Project", "job_title" -> "Job title" */
    private function label(string $field): string
    {
        if (isset($this->labels[$field])) {
            return $this->labels[$field];
        }
        return ucfirst(str_replace('_', ' ', preg_replace('/_id$/', '', $field)));
    }

    private function isEmail(string $value): bool
    {
        // filter_var accepts "a@b"; Phase I also required a dot in the domain (name@domain.tld)
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false && preg_match('/@[^@]+\.[^@.]{2,}$/', $value) === 1;
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function isBetween(string $value, string $param): bool
    {
        [$min, $max] = array_map('intval', explode(',', $param));
        $int = filter_var($value, FILTER_VALIDATE_INT);
        return $int !== false && $int >= $min && $int <= $max;
    }

    /** unique:table,column[,ignoreId] — case-insensitive thanks to the table collation. */
    private function isUnique(string $value, string $param): bool
    {
        [$table, $column, $ignoreId] = array_pad(explode(',', $param), 3, null);
        $sql = sprintf('SELECT COUNT(*) FROM %s WHERE LOWER(%s) = LOWER(?)', $this->identifier($table), $this->identifier($column));
        $args = [$value];
        if ($ignoreId !== null && $ignoreId !== '') {
            $sql .= ' AND id <> ?';
            $args[] = (int) $ignoreId;
        }
        return $this->count($sql, $args) === 0;
    }

    /** exists:table,column[,extraColumn,extraValue] e.g. exists:users,id,status,Active */
    private function exists(string $value, string $param): bool
    {
        [$table, $column, $extraColumn, $extraValue] = array_pad(explode(',', $param), 4, null);
        $sql = sprintf('SELECT COUNT(*) FROM %s WHERE %s = ?', $this->identifier($table), $this->identifier($column));
        $args = [$value];
        if ($extraColumn !== null) {
            $sql .= sprintf(' AND %s = ?', $this->identifier($extraColumn));
            $args[] = $extraValue;
        }
        return $this->count($sql, $args) > 0;
    }

    private function count(string $sql, array $args): int
    {
        if ($this->db === null) {
            throw new \LogicException('unique/exists rules need a database connection.');
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return (int) $stmt->fetchColumn();
    }

    /** Table/column names come from our rule strings, never from users; still allow only [a-z_]. */
    private function identifier(?string $name): string
    {
        if ($name === null || preg_match('/^[a-z_]+$/', $name) !== 1) {
            throw new \InvalidArgumentException('Invalid identifier in validation rule.');
        }
        return $name;
    }
}
