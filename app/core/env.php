<?php
// Loads KEY=VALUE pairs from the project .env file (kept outside public_html).

if (!function_exists('ly_load_env_file')) {
    function ly_load_env_file(string $file): void {
        if (!is_file($file) || !is_readable($file)) return;
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) return;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $name) || getenv($name) !== false) continue;
            if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            putenv($name.'='.$value);
            $_ENV[$name] = $value;
        }
    }
}

if (!function_exists('ly_env')) {
    function ly_env(string $name, string $default = ''): string {
        $value = getenv($name);
        return $value === false ? $default : (string) $value;
    }
}

ly_load_env_file(dirname(__DIR__, 2).'/.env');
