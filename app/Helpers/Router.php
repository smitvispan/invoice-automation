<?php
declare(strict_types=1);

namespace App\Helpers;

class Router
{
    private array $routes = [];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $uriPath): void
    {
        $uriPath = '/' . trim($uriPath, '/');
        if ($uriPath === '//') {
            $uriPath = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }
            if (preg_match($route['pattern'], $uriPath, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                foreach ($route['middleware'] as $mw) {
                    if (is_array($mw)) {
                        $mwClass = $mw[0];
                        $mwArgs = array_slice($mw, 1);
                        (new $mwClass())->handle(...$mwArgs);
                    } else {
                        (new $mw())->handle();
                    }
                }

                // Verify CSRF on all state-changing POST requests except installer if not started
                if ($method === 'POST' && !str_starts_with($uriPath, '/install')) {
                    $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
                    if (!Security::verifyCsrf($token)) {
                        http_response_code(419);
                        if ($this->isAjax()) {
                            View::json(['success' => false, 'message' => 'Session expired or invalid CSRF token.'], 419);
                        }
                        View::flash('danger', 'Security token expired. Please try again.');
                        redirect($_SERVER['HTTP_REFERER'] ?? '/dashboard');
                    }
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    $controller->$action(...array_values($params));
                    return;
                }
                $handler(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        View::render('errors.404', ['title' => 'Page Not Found'], Auth::check() ? 'app' : null);
    }

    private function isAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}
