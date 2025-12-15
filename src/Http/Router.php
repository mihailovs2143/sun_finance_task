<?php

declare(strict_types=1);

namespace App\Http;

class Router
{
    private static array $routes = [];

    public static function post(string $uri, array $action): void
    {
        self::$routes['POST'][$uri] = $action;
    }

    public static function get(string $uri, array $action): void
    {
        self::$routes['GET'][$uri] = $action;
    }

    public static function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = rtrim($uri, '/') ?: '/';

        if (!isset(self::$routes[$method][$uri])) {
            self::response(404, ['error' => 'Not Found']);
            return;
        }

        [$controller, $methodName] = self::$routes[$method][$uri];
        
        if (!method_exists($controller, $methodName)) {
            self::response(500, ['error' => 'Method not found']);
            return;
        }

        $controller->$methodName();
    }

    public static function response(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function input(): ?array
    {
        $input = file_get_contents('php://input');
        if (!$input) return null;
        
        $data = json_decode($input, true);
        return is_array($data) ? $data : null;
    }
}
