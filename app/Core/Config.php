<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Tiny, dependency-free configuration loader.
 *
 * Values come from .env (if present), then real environment variables win.
 * Hosting panels usually expose environment variables, so both paths work.
 */
final class Config
{
    /** @var array<string, string> */
    private static array $values = [];
    private static string $root = '';

    public static function load(string $root): void
    {
        self::$root = rtrim($root, DIRECTORY_SEPARATOR);

        $defaults = [
            'APP_NAME' => 'BharatPulse',
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => 'http://localhost:8080',
            'APP_TIMEZONE' => 'Asia/Kolkata',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => 'storage/bharatpulse.sqlite',
            'DB_HOST' => 'localhost',
            'DB_PORT' => '3306',
            'DB_USERNAME' => '',
            'DB_PASSWORD' => '',
            'UPLOAD_MAX_MB' => '300',
            'CHUNK_SIZE_MB' => '2',
            'SESSION_SECURE' => 'true',
            'SESSION_LIFETIME_MINUTES' => '120',
            'LOGIN_MAX_ATTEMPTS' => '5',
            'LOGIN_WINDOW_MINUTES' => '15',
        ];

        $fileValues = self::parseEnvFile(self::$root . DIRECTORY_SEPARATOR . '.env');
        $values = array_merge($defaults, $fileValues);

        foreach (array_keys($defaults) as $key) {
            $fromEnv = getenv($key);
            if ($fromEnv !== false && $fromEnv !== '') {
                $values[$key] = $fromEnv;
            }
        }

        self::$values = $values;
        date_default_timezone_set(self::get('APP_TIMEZONE', 'Asia/Kolkata'));
    }

    public static function root(string $append = ''): string
    {
        return self::$root . ($append !== '' ? DIRECTORY_SEPARATOR . ltrim($append, '/\\') : '');
    }

    public static function get(string $key, ?string $default = null): string
    {
        return self::$values[$key] ?? $default ?? '';
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::$values[$key] ?? null;
        return $value !== null && is_numeric($value) ? (int) $value : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::$values[$key] ?? null;
        if ($value === null) {
            return $default;
        }
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public static function isLocal(): bool
    {
        return self::get('APP_ENV') === 'local';
    }

    /** Stable app secret used for signed tokens. Generated once, outside the web root. */
    public static function appKey(): string
    {
        $path = self::root('storage/app.key');
        if (is_file($path)) {
            $key = trim((string) file_get_contents($path));
            if (strlen($key) >= 32) {
                return $key;
            }
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $key = bin2hex(random_bytes(32));
        file_put_contents($path, $key, LOCK_EX);
        @chmod($path, 0600);
        return $key;
    }

    /** @return array<string, string> */
    private static function parseEnvFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $result = [];
        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = substr($line, 7);
            }
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            if ($key === '' || !preg_match('/^[A-Z0-9_]+$/', $key)) {
                continue;
            }
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                    if ($first === '"') {
                        $value = str_replace(['\\n', '\\"', '\\\\'], ["\n", '"', '\\'], $value);
                    }
                } else {
                    $hash = strpos($value, ' #');
                    if ($hash !== false) {
                        $value = substr($value, 0, $hash);
                    }
                    $value = trim($value);
                }
            }
            $result[$key] = $value;
        }
        return $result;
    }
}
