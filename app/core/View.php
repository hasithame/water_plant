<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    public function render(string $view, array $data = [], ?string $layout = 'layouts/admin'): void
    {
        extract($data);
        $config = require dirname(__DIR__) . '/config/app.php';
        $viewFile = dirname(__DIR__) . '/views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout) {
            $layoutFile = dirname(__DIR__) . '/views/' . str_replace('.', '/', $layout) . '.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
                return;
            }
        }

        echo $content;
    }

    public function partial(string $view, array $data = []): void
    {
        extract($data);
        require dirname(__DIR__) . '/views/' . str_replace('.', '/', $view) . '.php';
    }

    public function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
