<?php
namespace App\Core;

class Router {
    private $routes = [];
    private $globalMiddleware = [];
    private $groupMiddleware = [];

    public function get($path, $handler, $middleware = []): void {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post($path, $handler, $middleware = []): void {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put($path, $handler, $middleware = []): void {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete($path, $handler, $middleware = []): void {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function group($options, callable $callback): void {
        $middleware = isset($options['middleware']) ? $options['middleware'] : [];
        $previousGroup = $this->groupMiddleware;
        $this->groupMiddleware = array_merge($this->groupMiddleware, $middleware);
        $callback($this);
        $this->groupMiddleware = $previousGroup;
    }

    public function addGlobalMiddleware($middleware): void {
        $this->globalMiddleware[] = $middleware;
    }

    public function getRoutes(): array {
        return $this->routes;
    }

    private function addRoute($method, $path, $handler, $middleware): void {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): void {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $params = $this->matchPath($route['path'], $path);
            if ($params === false) continue;

            foreach ($this->globalMiddleware as $mw) {
                $this->executeMiddleware($mw, $request);
            }

            foreach ($route['middleware'] as $mw) {
                $this->executeMiddleware($mw, $request);
            }

            $this->executeHandler($route['handler'], $request, $params);
            return;
        }

        abort(404, 'Endpoint nao encontrado');
    }

    private function matchPath($routePath, $requestPath) {
        $routeParts = explode('/', trim($routePath, '/'));
        $requestParts = explode('/', trim($requestPath, '/'));

        if (count($routeParts) !== count($requestParts)) return false;

        $params = [];
        foreach ($routeParts as $i => $part) {
            if (strlen($part) > 2 && $part[0] === '{' && $part[strlen($part) - 1] === '}') {
                $params[] = $requestParts[$i];
            } elseif ($part !== $requestParts[$i]) {
                return false;
            }
        }
        return $params;
    }

    private function executeMiddleware($middleware, Request $request): void {
        if (is_string($middleware)) {
            $instance = new $middleware();
            $instance->handle($request);
        } elseif (is_callable($middleware)) {
            $middleware($request);
        }
    }

    private function executeHandler($handler, Request $request, array $params): void {
        if (is_string($handler)) {
            $parts = explode('@', $handler);
            $controllerClass = 'App\\Controllers\\' . $parts[0];
            $method = $parts[1];
            $controller = new $controllerClass();
            call_user_func_array([$controller, $method], array_merge([$request], $params));
        } elseif (is_callable($handler)) {
            call_user_func_array($handler, array_merge([$request], $params));
        }
    }
}
