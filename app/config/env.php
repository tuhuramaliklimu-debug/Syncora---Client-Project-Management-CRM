<?php
// app/config/env.php — Minimal .env file loader (no Composer / no third-party libraries)
//
// Reads ROOT/.env and registers each key with putenv() + $_ENV so that
// getenv('KEY') works everywhere in the application.
//
// Rules:
//   - Lines starting with # are comments and are skipped.
//   - Lines without an = sign are skipped.
//   - Existing OS-level environment variables are NEVER overridden,
//     so production server env vars always win over the .env file.
//   - Values are stored without surrounding quotes (single or double).

function loadEnv(string $filePath): void {
    if (!is_file($filePath) || !is_readable($filePath)) {
        return; // .env is optional — not an error if it is absent
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip comments and blank lines
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        // Must contain an = sign
        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        // Strip surrounding single or double quotes from value
        if (
            strlen($value) >= 2
            && (($value[0] === '"'  && $value[-1] === '"')
             || ($value[0] === "'"  && $value[-1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        // Only a valid identifier key; skip if empty
        if ($key === '') {
            continue;
        }

        // Do NOT override variables already set by the server environment
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// Load ROOT/.env  (ROOT is defined in public/index.php before this file is required)
loadEnv(ROOT . '/.env');

// One app timezone for PHP; Database::connect() gives MySQL the same offset,
// so "today" (overdue checks, reminders, reports) agrees on both sides.
if (!@date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Dhaka')) {
    date_default_timezone_set('Asia/Dhaka'); // invalid APP_TIMEZONE value
}
