<?php
namespace Core;

class Router
{
    private $routes = [];

    public function get($path, $action)    { $this->addRoute('GET', $path, $action); }
    public function post($path, $action)   { $this->addRoute('POST', $path, $action); }
    public function put($path, $action)    { $this->addRoute('POST', $path, $action); }
    public function delete($path, $action) { $this->addRoute('DELETE', $path, $action); }

    private function addRoute($method, $path, $action) {
        $this->routes[$method][$path] = $action;
    }

    public function dispatch($uri, $method)
    {
        $uri = strtok($uri, '?');

        foreach ($this->routes[$method] ?? [] as $route => $action) {
            $pattern = preg_replace('#\{[\w]+\}#', '([\w-]+)', $route);
            $pattern = "#^$pattern$#";

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // quitar full match
                [$controller, $methodName] = $action;
                return call_user_func_array([new $controller, $methodName], $matches);
            }
        }

        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    }
}
