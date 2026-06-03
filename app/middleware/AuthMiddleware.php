<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\View;

class AuthMiddleware
{
    public function handle(): void
    {
        if (!Auth::check()) {
            $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            header('Location: ' . $basePath . '/login');
            exit;
        }
    }
}
