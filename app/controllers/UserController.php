<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\RoleModel;
use App\Models\UserModel;

class UserController extends Controller
{
    private UserModel $userModel;
    private RoleModel $roleModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
    }

    public function index(): void
    {
        Auth::requirePermission('users.view');

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'role_id' => $_GET['role_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];

        $result = $this->userModel->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        if ($this->isAjax()) {
            $this->view->partial('users/_table', [
                'users' => $result['data'],
                'pagination' => $pagination,
                'filters' => $filters,
            ]);
            return;
        }

        $this->view->render('users/index', [
            'title' => 'User Management',
            'users' => $result['data'],
            'roles' => $this->roleModel->allActive(),
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('users.create');

        $this->view->render('users/form', [
            'title' => 'Add User',
            'user' => null,
            'roles' => $this->roleModel->allActive(),
            'action' => base_url('/users/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('users.create');
        $this->requireCsrf();

        $data = $this->validateUserInput(true);
        if (isset($data['errors'])) {
            if ($this->isAjax()) {
                $this->view->json(['success' => false, 'errors' => $data['errors']], 422);
            }
            set_old_input($_POST);
            flash('error', implode(' ', $data['errors']));
            $this->redirect('/users/create');
        }

        $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        unset($data['password'], $data['password_confirm'], $data['errors']);
        $data['created_by'] = Auth::id();

        $id = $this->userModel->create($data);
        $this->audit->log('users', 'create', 'user', $id, null, $this->sanitizeForAudit($data));

        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => 'User created successfully.', 'redirect' => base_url('/users')]);
        }
        flash('success', 'User created successfully.');
        $this->redirect('/users');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('users.edit');
        $user = $this->userModel->findWithRole((int) $id);
        if (!$user) {
            flash('error', 'User not found.');
            $this->redirect('/users');
        }

        $this->view->render('users/form', [
            'title' => 'Edit User',
            'user' => $user,
            'roles' => $this->roleModel->allActive(),
            'action' => base_url('/users/' . $id . '/update'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('users.edit');
        $this->requireCsrf();

        $userId = (int) $id;
        $existing = $this->userModel->findWithRole($userId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'User not found.'], 404);
        }

        $data = $this->validateUserInput(false, $userId);
        if (isset($data['errors'])) {
            if ($this->isAjax()) {
                $this->view->json(['success' => false, 'errors' => $data['errors']], 422);
            }
            set_old_input($_POST);
            flash('error', implode(' ', $data['errors']));
            $this->redirect('/users/' . $id . '/edit');
        }

        if (!empty($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        unset($data['password'], $data['password_confirm'], $data['errors']);

        $this->userModel->update($userId, $data);
        $this->audit->log('users', 'update', 'user', $userId, $this->sanitizeForAudit($existing), $this->sanitizeForAudit($data));

        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => 'User updated successfully.', 'redirect' => base_url('/users')]);
        }
        flash('success', 'User updated successfully.');
        $this->redirect('/users');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('users.delete');
        $this->requireCsrf();

        $userId = (int) $id;
        if ($userId === Auth::id()) {
            $this->view->json(['success' => false, 'message' => 'You cannot delete your own account.'], 422);
        }

        $existing = $this->userModel->findWithRole($userId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'User not found.'], 404);
        }

        $this->userModel->softDelete($userId);
        $this->audit->log('users', 'delete', 'user', $userId, $this->sanitizeForAudit($existing));

        $this->view->json(['success' => true, 'message' => 'User deleted successfully.']);
    }

    private function validateUserInput(bool $isCreate, ?int $excludeId = null): array
    {
        $errors = [];
        $roleId = (int) ($_POST['role_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if ($roleId <= 0) {
            $errors[] = 'Role is required.';
        }
        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        } elseif ($this->userModel->emailExists($email, $excludeId)) {
            $errors[] = 'Email already exists.';
        }
        if (!in_array($status, ['active', 'inactive', 'locked'], true)) {
            $errors[] = 'Invalid status.';
        }
        if ($isCreate && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'role_id' => $roleId,
            'employee_code' => trim($_POST['employee_code'] ?? '') ?: null,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone ?: null,
            'status' => $status,
            'password' => $password,
            'password_confirm' => $passwordConfirm,
        ];
    }

    private function sanitizeForAudit(array $data): array
    {
        unset($data['password_hash'], $data['password']);
        return $data;
    }
}
