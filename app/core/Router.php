<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use ReflectionMethod;
use Throwable;

final class Router
{
    /** @var array<int,array<string,mixed>> */
    private array $routes;

    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if (strtoupper((string) $route['method']) !== $method) {
                continue;
            }
            $pattern = $this->compile((string) $route['path']);
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }
            $params = [];
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = rawurldecode((string) $value);
                }
            }
            // Static route defaults (used by friendly module aliases).
            $params = array_merge((array) ($route['defaults'] ?? []), $params);

            if (empty($route['public'])) {
                (new AuthMiddleware())->handle($request);
            }
            if (!empty($route['permission'])) {
                (new PermissionMiddleware())->handle((string) $route['permission'], $params, $route);
            }
            if ($method !== 'GET' && ($route['csrf'] ?? true) !== false) {
                CSRF::validate();
            }
            if (!empty($route['throttle'])) {
                $limit = (int) $route['throttle'];
                $window = (int) ($route['throttle_window'] ?? config('security.api_rate_window', 60));
                $bucketKey = 'route:' . ($route['name'] ?? $route['path']) . ':' . (Auth::id() ?? $request->ip());
                $rate = RateLimiter::hit($bucketKey, $limit, $window);
                if (!$rate['allowed']) {
                    throw new HttpException(429, 'Too many requests. Please retry in ' . $rate['retry_after'] . ' seconds.', ['Retry-After' => (string) $rate['retry_after']]);
                }
            }

            [$controllerName, $action] = array_pad(explode('@', (string) $route['handler'], 2), 2, 'index');
            $controllerClass = 'App\\Controllers\\' . $controllerName;
            if (!class_exists($controllerClass) || !method_exists($controllerClass, $action)) {
                throw new HttpException(500, 'Route handler is not available.');
            }
            $controller = new $controllerClass();
            $ref = new ReflectionMethod($controller, $action);
            $args = [];
            foreach ($ref->getParameters() as $parameter) {
                $name = $parameter->getName();
                if (array_key_exists($name, $params)) {
                    $args[] = $params[$name];
                } elseif ($parameter->isDefaultValueAvailable()) {
                    $args[] = $parameter->getDefaultValue();
                } elseif ($parameter->allowsNull()) {
                    $args[] = null;
                } else {
                    $args[] = $params[array_keys($params)[count($args)] ?? ''] ?? null;
                }
            }
            $ref->invokeArgs($controller, $args);
            return;
        }
        throw new HttpException(404, 'The page you are looking for does not exist.');
    }

    private function compile(string $path): string
    {
        $quoted = preg_quote($path, '#');
        $regex = preg_replace_callback('/\\\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\\\}/', static fn(array $m): string => '(?P<' . $m[1] . '>[^/]+)', $quoted);
        return '#^' . $regex . '$#';
    }
}
