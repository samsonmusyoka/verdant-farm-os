<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /**
     * Validate data against pipe-style rules.
     * Rules: required, nullable, string, email, numeric, integer, date, boolean, array,
     * min:N, max:N (string length), between:MIN,MAX (numeric), in:a,b,c,
     * unique:table,column[,ignoreId], exists:table,column, confirmed, password.
     *
     * @return array<string,string> field => first error message
     */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleDef) {
            $fieldRules = is_array($ruleDef) ? $ruleDef : explode('|', (string) $ruleDef);
            $label = $labels[$field] ?? ucwords(str_replace('_', ' ', $field));
            $value = $data[$field] ?? null;
            $isNullable = in_array('nullable', $fieldRules, true);
            $isEmpty = $value === null || $value === '' || (is_array($value) && count($value) === 0);

            if ($isEmpty) {
                if (in_array('required', $fieldRules, true)) {
                    $errors[$field] = "$label is required.";
                }
                continue;
            }
            if ($isNullable && $value === null) {
                continue;
            }

            $isNumeric = in_array('numeric', $fieldRules, true) || in_array('integer', $fieldRules, true);
            foreach ($fieldRules as $rule) {
                if ($errors[$field] ?? null) {
                    break;
                }
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                switch ($name) {
                    case 'required':
                    case 'nullable':
                    case 'string':
                        break;
                    case 'email':
                        if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "$label must be a valid email address.";
                        }
                        break;
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field] = "$label must be a number.";
                        }
                        break;
                    case 'integer':
                        if (!is_numeric($value) || (string) (int) $value !== (string) $value && !is_int($value)) {
                            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                                $errors[$field] = "$label must be a whole number.";
                            }
                        }
                        break;
                    case 'date':
                        if (strtotime((string) $value) === false) {
                            $errors[$field] = "$label must be a valid date.";
                        }
                        break;
                    case 'boolean':
                        if (!in_array((string) $value, ['0', '1', 'on', 'off', 'true', 'false'], true)) {
                            $errors[$field] = "$label must be true or false.";
                        }
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $errors[$field] = "$label must be a list.";
                        }
                        break;
                    case 'min':
                        $min = (float) $arg;
                        if ($isNumeric && is_numeric($value)) {
                            if ((float) $value < $min) {
                                $errors[$field] = "$label must be at least $arg.";
                            }
                        } elseif (mb_strlen((string) $value) < $min) {
                            $errors[$field] = "$label must be at least $arg characters.";
                        }
                        break;
                    case 'max':
                        if (mb_strlen((string) $value) > (int) $arg) {
                            $errors[$field] = "$label may not be longer than $arg characters.";
                        }
                        break;
                    case 'between':
                        [$lo, $hi] = array_pad(explode(',', (string) $arg), 2, null);
                        if (!is_numeric($value) || (float) $value < (float) $lo || (float) $value > (float) $hi) {
                            $errors[$field] = "$label must be between $lo and $hi.";
                        }
                        break;
                    case 'in':
                        if (!in_array((string) $value, explode(',', (string) $arg), true)) {
                            $errors[$field] = "$label has an invalid value.";
                        }
                        break;
                    case 'confirmed':
                        if ((string) $value !== (string) ($data[$field . '_confirmation'] ?? '')) {
                            $errors[$field] = "$label confirmation does not match.";
                        }
                        break;
                    case 'password':
                        if (mb_strlen((string) $value) < (int) config('security.password_min', 8) || !preg_match('/[A-Za-z]/', (string) $value) || !preg_match('/\d/', (string) $value)) {
                            $errors[$field] = "$label must be at least 8 characters and include a letter and a number.";
                        }
                        break;
                    case 'unique':
                        [$table, $column, $ignore] = array_pad(explode(',', (string) $arg), 3, null);
                        DB::assertIdentifier((string) $table);
                        DB::assertIdentifier((string) $column);
                        $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?";
                        $params = [$value];
                        if ($ignore !== null && $ignore !== '' && ctype_digit((string) $ignore)) {
                            $sql .= ' AND id <> ?';
                            $params[] = (int) $ignore;
                        }
                        if ((int) DB::fetchColumn($sql, $params) > 0) {
                            $errors[$field] = "$label is already in use.";
                        }
                        break;
                    case 'exists':
                        [$table, $column] = array_pad(explode(',', (string) $arg), 2, 'id');
                        DB::assertIdentifier((string) $table);
                        DB::assertIdentifier((string) $column);
                        if ((int) DB::fetchColumn("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?", [$value]) === 0) {
                            $errors[$field] = "The selected $label does not exist.";
                        }
                        break;
                }
            }
        }
        return $errors;
    }
}
