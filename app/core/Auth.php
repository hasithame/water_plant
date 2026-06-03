<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;
use App\Models\RoleModel;

class Auth
{
    private static ?array $user = null;
    private static ?array $permissions = null;

    public static function attempt(string $email, string $password): bool
    {
        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        if (!$user || $user['status'] !== 'active') {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role_id' => (int) $user['role_id'],
            'role_slug' => $user['role_slug'] ?? '',
            'role_name' => $user['role_name'] ?? '',
        ];

        $userModel->updateLastLogin((int) $user['id'], $_SERVER['REMOTE_ADDR'] ?? '');
        self::$user = $_SESSION['user'];
        self::$permissions = null;

        return true;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$permissions = null;
    }

    public static function clearPermissionCache(): void
    {
        self::$permissions = null;
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }

        $user = self::user();
        if (!$user) {
            return [];
        }

        $roleModel = new RoleModel();
        self::$permissions = $roleModel->getPermissionsByRoleId((int) $user['role_id']);
        return self::$permissions;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if (($user['role_slug'] ?? '') === 'super_admin') {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function requirePermission(string $permission): void
    {
        if (!self::can($permission)) {
            http_response_code(403);
            $view = new View();
            if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
                $view->json(['success' => false, 'message' => 'Access denied'], 403);
            }
            $view->render('errors/403', ['title' => 'Access Denied'], 'layouts/admin');
            exit;
        }
    }
}
