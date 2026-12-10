<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/app/Core/Config.php';
require APP_ROOT . '/app/Core/helpers.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, 4));
    $file = APP_ROOT . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

App\Core\Config::load(APP_ROOT);

// Runtime directories. Keeping these outside public/ is deliberate.
foreach (['storage', 'storage/uploads', 'storage/chunks', 'storage/logs'] as $dir) {
    $path = APP_ROOT . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0750, true);
    }
}

App\Core\Security::headers();

if (App\Core\Config::bool('APP_DEBUG')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');
}

set_exception_handler(static function (Throwable $e): void {
    if (App\Core\Config::bool('APP_DEBUG')) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Application error\n\n" . $e->getMessage() . "\n\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString();
        return;
    }
    error_log('[BharatPulse] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    try {
        App\Core\View::renderError(500, 'Something went wrong', 'We could not complete that request. Please try again in a moment.');
    } catch (Throwable) {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Something went wrong. Please try again.';
    }
});

App\Core\Security::startSession();
