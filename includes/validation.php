<?php
// Validasi input form.
// Contoh aturan: 'name' => 'required|min_length[2]|max_length[100]'
// Fungsi validate() mengembalikan array error, kosong jika semua data valid.

function validate($data, $rules, $messages = [])
{
    $errors = [];

    foreach ($rules as $field => $ruleText) {
        $checks = explode('|', $ruleText);
        $value = $data[$field] ?? null;
        $empty = $value === null || $value === '' || $value === [];

        if (in_array('if_exist', $checks, true) && !array_key_exists($field, $data)) {
            continue;
        }
        if ($empty && in_array('permit_empty', $checks, true)) {
            continue;
        }

        foreach ($checks as $check) {
            preg_match('/^([a-z_]+)(?:\[(.*)\])?$/D', $check, $parts);
            $rule = $parts[1] ?? $check;
            $param = $parts[2] ?? '';

            if (!check_rule($rule, $param, $value, $data, $empty)) {
                $errors[$field] = $messages[$field][$rule] ?? "Nilai {$field} tidak valid ({$rule}).";
                break;
            }
        }
    }

    return $errors;
}

function check_rule($rule, $param, $value, $data, $empty)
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
    switch ($rule) {
        case 'min_length':
            return mb_strlen($text) >= (int) $param;
        case 'max_length':
            return mb_strlen($text) <= (int) $param;
        case 'regex_match':
            return preg_match($param, $text) === 1;
        case 'is_natural':
            return ctype_digit($text);
        case 'is_natural_no_zero':
            return ctype_digit($text) && (int) $text > 0;
        case 'decimal':
            return preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/D', $text) === 1;
        case 'less_than':
            return is_numeric($value) && $value < (float) $param;
        case 'less_than_equal_to':
            return is_numeric($value) && $value <= (float) $param;
        case 'greater_than_equal_to':
            return is_numeric($value) && $value >= (float) $param;
        case 'in_list':
            return in_array($text, explode(',', $param), true);
        case 'valid_email':
            return filter_var($text, FILTER_VALIDATE_EMAIL) !== false;
        case 'valid_date':
            return is_valid_date($text);
        case 'valid_time':
            return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $text) === 1;
        case 'is_unique':
            return is_unique_value($param, $text, $data);
    }

    throw new LogicException("Aturan validasi tidak dikenal: $rule");
}

function is_valid_date($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return false;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

// is_unique[tabel.kolom] atau is_unique[tabel.kolom,id,{id}] (abaikan baris dengan id tersebut).
function is_unique_value($param, $value, $data)
{
    $parts = array_pad(explode(',', $param), 3, null);
    list($table, $column) = explode('.', $parts[0], 2);
    $ignoreColumn = $parts[1];
    $ignoreValue = $parts[2];

    $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?";
    $params = [$value];

    if ($ignoreColumn !== null) {
        if (preg_match('/^{(\w+)}$/D', $ignoreValue ?? '', $m)) {
            $ignoreValue = $data[$m[1]] ?? null;
        }
        if ($ignoreValue !== null) {
            $sql .= " AND `$ignoreColumn` != ?";
            $params[] = $ignoreValue;
        }
    }

    return (int) fetch_value($sql, $params) === 0;
}
