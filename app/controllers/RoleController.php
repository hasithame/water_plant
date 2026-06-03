<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\RoleModel;

class RoleController extends Controller
{
    use MasterControllerTrait;

    private RoleModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new RoleModel();
    }

    public function index(): void
    {
        Auth::requirePermission('roles.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = ['search' => trim($_GET['search'] ?? '')];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('roles/index', [
            'title' => 'Roles & Permissions',
            'items' => $result['data'],
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('roles.manage');
        $this->view->render('roles/form', [
            'title' => 'New Role',
            'role' => null,
            'permissions' => $this->model->getPermissionsGrouped(0),
            'action' => base_url('/roles/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('roles.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/roles/create');
        }

        $id = $this->model->create($parsed['role']);
        $this->model->syncPermissions($id, $parsed['permission_ids']);
        $this->audit->log('roles', 'create', 'role', $id, null, [
            'name' => $parsed['role']['name'],
            'slug' => $parsed['role']['slug'],
            'permissions' => count($parsed['permission_ids']),
        ]);

        $this->respondSuccess('Role created.', '/roles/' . $id . '/edit');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('roles.view');
        $role = $this->model->findById((int) $id);
        if (!$role) {
            flash('error', 'Role not found.');
            $this->redirect('/roles');
        }

        $canManage = Auth::can('roles.manage');
        $this->view->render('roles/form', [
            'title' => 'Edit Role: ' . $role['name'],
            'role' => $role,
            'permissions' => $this->model->getPermissionsGrouped((int) $id),
            'user_count' => $this->model->countUsers((int) $id),
            'action' => $canManage ? base_url('/roles/' . $id . '/update') : null,
            'readonly' => !$canManage,
            'editing_own_role' => (int) Auth::user()['role_id'] === (int) $id,
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('roles.manage');
        $this->requireCsrf();
        $roleId = (int) $id;
        $existing = $this->model->findById($roleId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Role not found.'], 404);
        }

        $parsed = $this->parseSubmission($roleId);
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/roles/' . $id . '/edit');
        }

        $oldPermissions = $this->model->getPermissionsByRoleId($roleId);

        $this->model->update($roleId, $parsed['role']);
        $this->model->syncPermissions($roleId, $parsed['permission_ids']);

        $this->audit->log('roles', 'update', 'role', $roleId, [
            'name' => $existing['name'],
            'permissions' => $oldPermissions,
        ], [
            'name' => $parsed['role']['name'],
            'permissions' => count($parsed['permission_ids']),
        ]);

        if ((int) Auth::user()['role_id'] === $roleId) {
            Auth::clearPermissionCache();
        }

        $this->respondSuccess('Role updated.', '/roles/' . $id . '/edit');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('roles.manage');
        $this->requireCsrf();
        $roleId = (int) $id;
        if ($this->model->countUsers($roleId) > 0) {
            $this->view->json(['success' => false, 'message' => 'Cannot delete: users are assigned to this role.'], 422);
        }
        if (!$this->model->delete($roleId)) {
            $this->view->json(['success' => false, 'message' => 'Cannot delete system roles.'], 422);
        }
        $this->audit->log('roles', 'delete', 'role', $roleId);
        $this->view->json(['success' => true, 'message' => 'Role deleted.', 'redirect' => base_url('/roles')]);
    }

    private function parseSubmission(?int $excludeId = null): array
    {
        $errors = [];
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '') ?: null;

        if ($name === '') {
            $errors[] = 'Role name is required.';
        }
        if ($slug === '') {
            $slug = RoleModel::makeSlug($name);
        }
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $slug)) {
            $errors[] = 'Slug must be lowercase letters, numbers, and underscores.';
        }
        if ($this->model->findBySlug($slug, $excludeId)) {
            $errors[] = 'Slug is already in use.';
        }

        $permissionIds = array_map('intval', $_POST['permission_ids'] ?? []);
        $permissionIds = array_values(array_filter($permissionIds, fn($id) => $id > 0));

        if ($errors) {
            return ['errors' => $errors];
        }

        $roleData = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
        ];

        if ($excludeId) {
            $existing = $this->model->findById($excludeId);
            if ($existing && (int) $existing['is_system'] === 1) {
                $roleData['name'] = $existing['name'];
                $roleData['slug'] = $existing['slug'];
            }
        }

        return [
            'role' => $roleData,
            'permission_ids' => $permissionIds,
        ];
    }

    private function respondSuccess(string $message, string $path): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => base_url($path)]);
        }
        flash('success', $message);
        $this->redirect($path);
    }
}
