<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\ErrorController;

/**
 * Pemetaan METHOD + path ke controller, termasuk pemeriksaan login, peran, dan CSRF.
 */
final class Router
{
    /**
     * @var list<array{
     *     method: string,
     *     regex: string,
     *     params: list<string>,
     *     handler: array{0: class-string, 1: string},
     *     options: array<string, mixed>
     * }>
     */
    private array $routes = [];

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<string, mixed> $options
     */
    public function get(string $path, array $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<string, mixed> $options
     */
    public function post(string $path, array $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param array<string, mixed> $options
     */
    private function add(string $method, string $path, array $handler, array $options): void
    {
        $params = [];
        $regex = '';
        $parts = preg_split(
            '/(\{[a-zA-Z_][a-zA-Z0-9_]*(?::[^}]+)?\})/',
            $path,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );
        if ($parts === false) {
            throw new \RuntimeException('Pola rute tidak valid: ' . $path);
        }

        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)(?::(.+))?\}$/', $part, $m) === 1) {
                $name = $m[1];
                $pattern = isset($m[2]) && $m[2] !== '' ? $m[2] : '[^/]+';
                $params[] = $name;
                $regex .= '(?P<' . $name . '>' . $pattern . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        $this->routes[] = [
            'method' => strtoupper($method),
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $method) {
                continue;
            }

            $params = [];
            foreach ($route['params'] as $name) {
                $params[$name] = isset($matches[$name]) ? rawurldecode((string) $matches[$name]) : '';
            }

            $this->handle($route, $request, $params);

            return;
        }

        // Sesuai F1.5: selain halaman login, tamu selalu diarahkan ke login.
        if (!Auth::check() && $path !== '/login') {
            Response::redirect('/login');
        }

        (new ErrorController())->notFound($request);
    }

    /**
     * @param array{
     *     method: string,
     *     regex: string,
     *     params: list<string>,
     *     handler: array{0: class-string, 1: string},
     *     options: array<string, mixed>
     * } $route
     * @param array<string, string> $params
     */
    private function handle(array $route, Request $request, array $params): void
    {
        $options = $route['options'];

        if (!empty($options['guest']) && Auth::check()) {
            Response::redirect('/');
        }

        $requiresAuth = !empty($options['auth']) || !empty($options['role']);
        if ($requiresAuth) {
            if (!Auth::check()) {
                Response::redirect('/login');
            }

            if (!empty($options['role']) && Auth::role() !== $options['role']) {
                (new ErrorController())->forbidden($request);

                return;
            }
        }

        $csrfRequired = (bool) ($options['csrf'] ?? true);
        if ($request->method() === 'POST' && $csrfRequired && !Csrf::verifyRequest($request)) {
            (new ErrorController())->csrfFailed($request);

            return;
        }

        [$class, $action] = $route['handler'];

        if (!class_exists($class)) {
            throw new \RuntimeException('Controller tidak ditemukan: ' . $class);
        }

        $controller = new $class();
        if (!method_exists($controller, $action)) {
            throw new \RuntimeException('Aksi controller tidak ditemukan: ' . $class . '::' . $action);
        }

        $controller->$action($request, $params);
    }
}
