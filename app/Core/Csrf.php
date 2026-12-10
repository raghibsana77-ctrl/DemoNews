<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token = null): bool
    {
        $token ??= $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $stored = $_SESSION['_csrf'] ?? '';
        return is_string($token) && $stored !== '' && hash_equals($stored, $token);
    }

    public static function require(): void
    {
        if (!self::verify()) {
            http_response_code(419);
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin') || self::wantsJson()) {
                json_response(['ok' => false, 'error' => 'Your security token expired. Refresh the page and try again.'], 419);
            }
            View::renderError(419, 'Security token expired', 'This form has expired. Go back, refresh the page and try again.');
        }
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    private static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return str_contains($accept, 'application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
}
