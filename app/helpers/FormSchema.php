<?php
// app/helpers/FormSchema.php — The one place that validates form definitions and answers.
// Used by the web pages (FormController) and the MCP server, so both apply the same rules.
//
// Stored definition (form_templates.schema_json):
//   {"version":1,"fields":[{"key":"business_name","label":"Business name","type":"text",
//                           "required":true,"help":"", "options":[]}, ...]}

class FormSchema {
    public const TYPES = ['text', 'email', 'number', 'dropdown', 'checkbox', 'textarea'];
    public const MAX_FIELDS = 50;
    private const MAX_OPTIONS = 30;
    private const ANSWER_MAX  = ['text' => 500, 'email' => 150, 'textarea' => 5000];

    /**
     * Check a title + field list (as sent by the AI or a form) and return the clean definition.
     * @return array{0: ?array, 1: string[]}  [['title','description','fields'], errors]
     */
    public static function definition(mixed $title, mixed $description, mixed $fields): array {
        $errors = [];
        $title       = is_string($title) ? trim($title) : '';
        $description = is_string($description) ? trim($description) : '';

        if ($title === '' || mb_strlen($title) > 200) {
            $errors[] = 'title is required (up to 200 characters).';
        }
        if (mb_strlen($description) > 2000) {
            $errors[] = 'description must be up to 2000 characters.';
        }
        if (!is_array($fields) || !array_is_list($fields) || !$fields) {
            $errors[] = 'fields must be a non-empty list.';
            return [null, $errors];
        }
        if (count($fields) > self::MAX_FIELDS) {
            $errors[] = 'A form can have at most ' . self::MAX_FIELDS . ' fields.';
            return [null, $errors];
        }

        $clean = [];
        $keys  = [];
        foreach ($fields as $i => $f) {
            $n = 'Field ' . ($i + 1);
            if (!is_array($f)) {
                $errors[] = "$n must be an object.";
                continue;
            }
            $label = is_string($f['label'] ?? null) ? trim($f['label']) : '';
            $type  = $f['type'] ?? null;
            $help  = is_string($f['help'] ?? null) ? trim($f['help']) : '';

            if ($label === '' || mb_strlen($label) > 150) {
                $errors[] = "$n: label is required (up to 150 characters).";
            }
            if (!in_array($type, self::TYPES, true)) {
                $errors[] = "$n: type must be one of " . implode(', ', self::TYPES) . '.';
                continue;
            }
            if (mb_strlen($help) > 300) {
                $errors[] = "$n: help must be up to 300 characters.";
            }
            if (array_key_exists('required', $f) && !is_bool($f['required'])) {
                $errors[] = "$n: required must be true or false.";
            }

            $options = [];
            if ($type === 'dropdown' || ($type === 'checkbox' && !empty($f['options']))) {
                $raw = $f['options'] ?? null;
                if (!is_array($raw) || !array_is_list($raw)) {
                    $errors[] = "$n: options must be a list of strings.";
                    continue;
                }
                foreach ($raw as $o) {
                    $o = is_string($o) ? trim($o) : '';
                    if ($o === '' || mb_strlen($o) > 100) {
                        $errors[] = "$n: every option must be text of 1–100 characters.";
                        continue 2;
                    }
                    $options[] = $o;
                }
                if (count($options) !== count(array_unique($options))) {
                    $errors[] = "$n: options must not repeat.";
                }
                $min = $type === 'dropdown' ? 2 : 1;
                if (count($options) < $min || count($options) > self::MAX_OPTIONS) {
                    $errors[] = "$n: needs {$min}–" . self::MAX_OPTIONS . ' options.';
                }
            } elseif (!empty($f['options'])) {
                $errors[] = "$n: only dropdown and checkbox fields take options.";
            }

            $key = self::uniqueKey($label, $keys);
            $keys[] = $key;
            $clean[] = ['key' => $key, 'label' => $label, 'type' => $type,
                        'required' => ($f['required'] ?? false) === true, 'help' => $help, 'options' => $options];
        }

        return $errors ? [null, $errors] : [['title' => $title, 'description' => $description, 'fields' => $clean], []];
    }

    /**
     * Check submitted answers against a stored field list.
     * Checkbox: with options → list of chosen options; without → a single yes/no tick.
     * @return array{0: array, 1: array<string,string>}  [clean answers keyed by field key, errors keyed by field key]
     */
    public static function answers(array $fields, mixed $input): array {
        $input  = is_array($input) ? $input : [];
        $clean  = [];
        $errors = [];

        foreach ($fields as $f) {
            $key = $f['key'];
            $v   = $input[$key] ?? null;

            if ($f['type'] === 'checkbox') {
                if ($f['options']) {
                    $chosen = is_array($v) ? array_values(array_unique(array_filter($v, 'is_string'))) : [];
                    if (array_diff($chosen, $f['options'])) {
                        $errors[$key] = 'Choose from the listed options.';
                    } elseif ($f['required'] && !$chosen) {
                        $errors[$key] = 'Choose at least one option.';
                    } else {
                        $clean[$key] = $chosen;
                    }
                } else {
                    $ticked = in_array($v, [true, 1, '1', 'on', 'yes', 'true'], true);
                    if ($f['required'] && !$ticked) {
                        $errors[$key] = 'This box must be ticked.';
                    } else {
                        $clean[$key] = $ticked;
                    }
                }
                continue;
            }

            if (is_int($v) || is_float($v)) {
                $v = (string)$v;
            }
            $v = is_string($v) ? trim($v) : '';
            if ($v === '') {
                if ($f['required']) {
                    $errors[$key] = 'This field is required.';
                } else {
                    $clean[$key] = $f['type'] === 'number' ? null : '';
                }
                continue;
            }

            switch ($f['type']) {
                case 'email':
                    if (!filter_var($v, FILTER_VALIDATE_EMAIL) || mb_strlen($v) > self::ANSWER_MAX['email']) {
                        $errors[$key] = 'Enter a valid email address.';
                        continue 2;
                    }
                    break;
                case 'number':
                    if (!is_numeric($v) || !is_finite((float)$v) || abs((float)$v) > 1e12) {
                        $errors[$key] = 'Enter a number.';
                        continue 2;
                    }
                    $clean[$key] = $v + 0; // int or float
                    continue 2;
                case 'dropdown':
                    if (!in_array($v, $f['options'], true)) {
                        $errors[$key] = 'Choose one of the listed options.';
                        continue 2;
                    }
                    break;
                default: // text, textarea
                    $max = self::ANSWER_MAX[$f['type']];
                    if (mb_strlen($v) > $max) {
                        $errors[$key] = "Use at most $max characters.";
                        continue 2;
                    }
            }
            $clean[$key] = $v;
        }
        return [$clean, $errors];
    }

    /** Readable answer for tables and CSV. */
    public static function display(mixed $v): string {
        return match (true) {
            is_bool($v)  => $v ? 'Yes' : 'No',
            is_array($v) => implode(', ', $v),
            $v === null  => '',
            default      => (string)$v,
        };
    }

    private static function uniqueKey(string $label, array $taken): string {
        $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_');
        $base = substr($base !== '' ? $base : 'field', 0, 40);
        $key  = $base;
        for ($i = 2; in_array($key, $taken, true); $i++) {
            $key = $base . '_' . $i;
        }
        return $key;
    }
}
