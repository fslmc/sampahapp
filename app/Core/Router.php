<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}|callable>> */
    private array $routes = [];

    private View $view;

    public function __construct(View $view)
    {
        $this->view = $view;
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function get(string $path, array|callable $handler): self
    {
        return $this->add('GET', $path, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function post(string $path, array|callable $handler): self
    {
        return $this->add('POST', $path, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function add(string $method, string $path, array|callable $handler): self
    {
        $upperMethod = strtoupper($method);
        $this->routes[$upperMethod][$this->normalizePath($path)] = $handler;

        return $this;
    }

    public function dispatch(string $method, string $requestUri): void
    {
        $upperMethod = strtoupper($method);
        $parsedPath = parse_url($requestUri, PHP_URL_PATH);
        $path = $this->normalizePath(is_string($parsedPath) ? $parsedPath : '/');

        $handler = $this->routes[$upperMethod][$path] ?? null;

        if ($handler === null) {
            $this->renderNotFound($path);
            return;
        }

        if (is_array($handler)) {
            [$controllerClass, $action] = $handler;
            $controller = new $controllerClass($this->view);
            $controller->{$action}();
            return;
        }

        $handler($this->view);
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }

    private function renderNotFound(string $path): void
    {
        http_response_code(404);
        $this->view->render('errors.404', [
            'pageTitle' => 'Page Not Found',
            'requestedPath' => $path,
        ]);
    }
}
