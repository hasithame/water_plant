<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\AuditService;

abstract class Controller
{
    protected View $view;
    protected AuditService $audit;

    public function __construct()
    {
        $this->view = new View();
        $this->audit = new AuditService();
    }

    protected function validateCsrf(): bool
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $tokenName = $config['csrf_token_name'];
        $submitted = $_POST[$tokenName] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return hash_equals($_SESSION[$tokenName] ?? '', (string) $submitted);
    }

    protected function requireCsrf(): void
    {
        if (!$this->validateCsrf()) {
            http_response_code(403);
            $this->view->json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }
    }

    protected function redirect(string $path): void
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $base = rtrim($config['url'], '/');
        $basePath = parse_url($base, PHP_URL_PATH) ?: '';
        header('Location: ' . $basePath . $path);
        exit;
    }

    protected function isAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }
}
