<?php

namespace App\Core;

class Controller {
    protected function render(string $view, array $data = []): void {
        extract($data);
        $viewPath = dirname(__DIR__, 2) . '/views/' . str_replace('.', '/', $view) . '.php';

        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo "Error: View <code>" . e($view) . "</code> tidak ditemukan di <code>" . e($viewPath) . "</code>";
        }
    }

    protected function json(array $payload, int $statusCode = 200): void {
        json_response($payload, $statusCode);
    }

    /**
     * Parse JSON request body or fallback to $_POST
     */
    protected function getRequestInput(): array {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $rawBody = file_get_contents('php://input');

        if ($rawBody !== false && trim($rawBody) !== '') {
            if (stripos($contentType, 'application/json') !== false || empty($_POST)) {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return $_POST;
    }
}
