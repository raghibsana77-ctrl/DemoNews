<?php

/**
 * Router for PHP's built-in development server.
 *
 * Run from the project root:
 *   php -S 127.0.0.1:8080 -t public public/router.php
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Serve real static files directly (CSS, JS, images, favicon).
if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
