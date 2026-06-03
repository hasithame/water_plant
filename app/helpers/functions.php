<?php

declare(strict_types=1);

function app_config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/app.php';
    }
    return $config[$key] ?? $default;
}

function base_url(string $path = ''): string
{
    $base = rtrim(app_config('url', ''), '/');
    $path = $path ? '/' . ltrim($path, '/') : '';
    return $base . $path;
}

function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    $url = base_url('/assets/' . $path);
    $file = dirname(__DIR__, 2) . '/public/assets/' . $path;
    if (is_file($file)) {
        $url .= '?v=' . (string) filemtime($file);
    }
    return $url;
}

function csrf_token(): string
{
    $name = app_config('csrf_token_name', '_csrf_token');
    if (empty($_SESSION[$name])) {
        $_SESSION[$name] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$name];
}

function csrf_field(): string
{
    $name = app_config('csrf_token_name', '_csrf_token');
    $token = csrf_token();
    return '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($token) . '">';
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old_input'][$key] ?? $default);
}

function set_old_input(array $data): void
{
    $_SESSION['old_input'] = $data;
}

function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

function format_money(float|string $amount): string
{
    return number_format((float) $amount, 2);
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '-';
    }
    return date($format, strtotime($date));
}

function active_menu(string $path): string
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($basePath && str_starts_with($current, $basePath)) {
        $current = substr($current, strlen($basePath)) ?: '/';
    }
    return str_starts_with($current, $path) ? 'active' : '';
}

/** Returns "open" when the current page is under one of the group paths (sidebar expand). */
function nav_group_open(array $paths): string
{
    foreach ($paths as $path) {
        if ($path && active_menu($path) !== '') {
            return 'open';
        }
    }
    return '';
}

function paginate(int $total, int $page, int $perPage): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => ($page - 1) * $perPage,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages,
    ];
}
