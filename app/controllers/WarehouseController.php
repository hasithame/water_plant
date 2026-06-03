<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\UserModel;
use App\Models\WarehouseModel;

class WarehouseController extends Controller
{
    use MasterControllerTrait;

    private WarehouseModel $model;
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->model = new WarehouseModel();
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        Auth::requirePermission('warehouses.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'type' => $_GET['type'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        $this->view->render('warehouses/index', [
            'title' => 'Warehouse Management',
            'items' => $result['data'],
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('warehouses.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('warehouses.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/warehouses/create');
        }
        $id = $this->model->create($data);
        $this->audit->log('warehouses', 'create', 'warehouse', $id, null, $data);
        $this->respondSuccess('Warehouse created successfully.', '/warehouses');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('warehouses.manage');
        $item = $this->model->findDetail((int) $id);
        if (!$item) {
            flash('error', 'Warehouse not found.');
            $this->redirect('/warehouses');
        }
        $this->renderForm($item);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('warehouses.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Warehouse not found.'], 404);
        }
        $data = $this->validate($itemId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/warehouses/' . $id . '/edit');
        }
        $this->model->update($itemId, $data);
        $this->audit->log('warehouses', 'update', 'warehouse', $itemId, $existing, $data);
        $this->respondSuccess('Warehouse updated successfully.', '/warehouses');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('warehouses.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Warehouse not found.'], 404);
        }
        $this->model->deactivate($itemId);
        $this->audit->log('warehouses', 'deactivate', 'warehouse', $itemId, $existing);
        $this->view->json(['success' => true, 'message' => 'Warehouse deactivated successfully.']);
    }

    private function renderForm(?array $item): void
    {
        $this->view->render('warehouses/form', [
            'title' => $item ? 'Edit Warehouse' : 'Add Warehouse',
            'item' => $item,
            'managers' => $this->getManagers(),
            'action' => $item ? base_url('/warehouses/' . $item['id'] . '/update') : base_url('/warehouses/store'),
        ]);
    }

    private function getManagers(): array
    {
        return $this->userModel->paginate(1, 200, ['status' => 'active'])['data'];
    }

    private function validate(?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'mixed';

        if ($code === '') {
            $errors[] = 'Warehouse code is required.';
        } elseif ($this->model->codeExists($code, $excludeId)) {
            $errors[] = 'Warehouse code already exists.';
        }
        if ($name === '') {
            $errors[] = 'Warehouse name is required.';
        }
        if (!in_array($type, ['raw', 'finished', 'mixed'], true)) {
            $errors[] = 'Invalid warehouse type.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'manager_id' => (int) ($_POST['manager_id'] ?? 0) ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
