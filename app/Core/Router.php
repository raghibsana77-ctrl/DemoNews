<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,regex:string,handler:array}> */
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler): void
    {
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '/?$#',
            'handler' => $handler,
        ];
    }

    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function dispatch(string $path): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = rawurldecode($value);
                    }
                }
                [$class, $action] = $route['handler'];
                $controller = new $class();

                // Route captures are always strings. Controllers use strict scalar
                // types, so cast each capture to the declared parameter type.
                $values = array_values($params);
                $method = new \ReflectionMethod($controller, $action);
                $arguments = [];
                foreach ($method->getParameters() as $index => $parameter) {
                    if (array_key_exists($index, $values)) {
                        $value = $values[$index];
                    } elseif ($parameter->isDefaultValueAvailable()) {
                        $value = $parameter->getDefaultValue();
                    } else {
                        $value = null;
                    }
                    $type = $parameter->getType();
                    if ($type instanceof \ReflectionNamedType && $type->isBuiltin()) {
                        $name = $type->getName();
                        if ($name === 'int') {
                            $value = (int) $value;
                        } elseif ($name === 'float') {
                            $value = (float) $value;
                        } elseif ($name === 'string' && $value !== null) {
                            $value = (string) $value;
                        } elseif ($name === 'bool') {
                            $value = (bool) $value;
                        }
                    }
                    $arguments[] = $value;
                }

                $controller->{$action}(...$arguments);
                return;
            }
        }

        http_response_code(404);
        View::renderError(404, 'Page not found', 'The page you are looking for may have moved or no longer exists.');
    }

    public static function currentPath(): string
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $basePath = rtrim((string) parse_url(Config::get('APP_URL', ''), PHP_URL_PATH), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
