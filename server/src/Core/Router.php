<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use App\Middleware\MiddlewareInterface;

class Router
{
    private array $routes = [];
    private array $groupStack = [];
    private array $globalMiddleware = [];

    public function use(string|callable|MiddlewareInterface $middleware): self
    {
        $this->globalMiddleware[] = $middleware;
        return $this;
    }

    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $this->groupStack[] = [
            'prefix' => '/' . trim($prefix, '/'),
            'middleware' => $middleware
        ];

        $callback($this);

        array_pop($this->groupStack);
    }

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function options(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('OPTIONS', $path, $handler, $middleware);
    }

    public function any(string $path, callable|array $handler, array $middleware = []): void
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            $this->addRoute($method, $path, $handler, $middleware);
        }
    }

    private function addRoute(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $fullPath = '';
        $groupMiddleware = [];

        foreach ($this->groupStack as $group) {
            $fullPath .= $group['prefix'];
            if (!empty($group['middleware'])) {
                $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
            }
        }

        $fullPath .= '/' . trim($path, '/');
        $normalizedPath = '/' . trim($fullPath, '/');
        if ($normalizedPath === '//' || $normalizedPath === '') {
            $normalizedPath = '/';
        }

        $combinedMiddleware = array_merge($this->globalMiddleware, $groupMiddleware, $middleware);

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $normalizedPath,
            'handler' => $handler,
            'middleware' => $combinedMiddleware
        ];
    }

    /**
     * Dispatch HTTP request.
     */
    public function dispatch(Request $request): void
    {
        $requestMethod = $request->getMethod();
        $requestPath = $request->getPath();

        $matchingPathRoutes = [];

        foreach ($this->routes as $route) {
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $requestPath, $matches)) {
                $matchingPathRoutes[] = $route;

                if ($route['method'] === $requestMethod) {
                    $routeParams = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                    $request->setRouteParams($routeParams);

                    // Execute Middleware Pipeline
                    foreach ($route['middleware'] as $mw) {
                        $this->executeMiddleware($mw, $request);
                    }

                    // Execute Handler
                    $this->executeHandler($route['handler'], $request, $routeParams);
                    return;
                }
            }
        }

        // If path exists under other HTTP methods -> 405 Method Not Allowed
        if (!empty($matchingPathRoutes)) {
            $allowedMethods = array_unique(array_column($matchingPathRoutes, 'method'));
            throw new MethodNotAllowedException(
                "Method {$requestMethod} is not allowed for route {$requestPath}.",
                $allowedMethods
            );
        }

        // 404 Route Not Found
        throw new NotFoundException("Route {$requestMethod} {$requestPath} not found");
    }

    private function executeMiddleware(mixed $mw, Request $request): void
    {
        if (is_callable($mw)) {
            $mw($request);
            return;
        }

        if (is_string($mw) && class_exists($mw)) {
            $instance = new $mw();
            if ($instance instanceof MiddlewareInterface) {
                $instance->process($request);
                return;
            }
            if (method_exists($instance, 'handle')) {
                $instance->handle($request);
                return;
            }
        }

        if ($mw instanceof MiddlewareInterface) {
            $mw->process($request);
        }
    }

    private function executeHandler(mixed $handler, Request $request, array $routeParams): void
    {
        if (is_callable($handler)) {
            $handler($request, $routeParams);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            if (class_exists($class)) {
                $instance = new $class();
                if (method_exists($instance, $method)) {
                    $instance->$method($request, $routeParams);
                    return;
                }
            }
        }

        Response::serverError('Handler misconfigured or method does not exist');
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }
}
