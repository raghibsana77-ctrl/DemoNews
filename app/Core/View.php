<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = 'public'): void
    {
        $data = array_merge(self::$shared, $data);
        $data['flashes'] = flashes();
        $data['viewNonce'] = Security::nonce();

        $viewFile = Config::root('app/views/' . $template . '.php');
        if (!is_file($viewFile)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null || $layout === '') {
            echo $content;
            return;
        }

        $layoutFile = Config::root('app/views/layouts/' . $layout . '.php');
        if (!is_file($layoutFile)) {
            throw new \RuntimeException('Layout not found: ' . $layout);
        }
        require $layoutFile;
    }

    public static function partial(string $template, array $data = []): void
    {
        $data = array_merge(self::$shared, $data);
        extract($data, EXTR_SKIP);
        $file = Config::root('app/views/partials/' . $template . '.php');
        if (!is_file($file)) {
            throw new \RuntimeException('Partial not found: ' . $template);
        }
        require $file;
    }

    public static function renderError(int $code, string $title, string $message): never
    {
        http_response_code($code);
        self::render('errors/error', [
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'pageTitle' => $title,
        ], 'public');
        exit;
    }

    public static function renderAdminError(int $code, string $title, string $message): never
    {
        http_response_code($code);
        self::render('errors/admin-error', [
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'pageTitle' => $title,
        ], 'admin');
        exit;
    }
}
