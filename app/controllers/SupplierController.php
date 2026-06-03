<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\SupplierModel;

class SupplierController extends Controller
{
    use MasterControllerTrait;

    private SupplierModel $model;
    private string $listPath = '/suppliers';
    private string $module = 'suppliers';
    private string $recordType = 'supplier';

    public function __construct()
    {
        parent::__construct();
        $this->model = new SupplierModel();
    }

    public function index(): void
    {
        Auth::requirePermission('suppliers.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'is_active' => $_GET['is_active'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        $this->view->render('suppliers/index', [
            'title' => 'Supplier Management',
            'items' => $result['data'],
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('suppliers.manage');
        $this->view->render('suppliers/form', [
            'title' => 'Add Supplier',
            'item' => null,
            'action' => base_url('/suppliers/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('suppliers.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/suppliers/create');
        }
        $data['created_by'] = Auth::id();
        $id = $this->model->create($data);
        $this->audit->log($this->module, 'create', $this->recordType, $id, null, $this->auditSlice($data));
        $this->respondSuccess('Supplier created successfully.', $this->listPath);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('suppliers.manage');
        $item = $this->model->findDetail((int) $id);
        if (!$item) {
            flash('error', 'Supplier not found.');
            $this->redirect($this->listPath);
        }
        $this->view->render('suppliers/form', [
            'title' => 'Edit Supplier',
            'item' => $item,
            'action' => base_url('/suppliers/' . $id . '/update'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('suppliers.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Supplier not found.'], 404);
        }
        $data = $this->validate($itemId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/suppliers/' . $id . '/edit');
        }
        $this->model->update($itemId, $data);
        $this->audit->log($this->module, 'update', $this->recordType, $itemId, $this->auditSlice($existing), $this->auditSlice($data));
        $this->respondSuccess('Supplier updated successfully.', $this->listPath);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('suppliers.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Supplier not found.'], 404);
        }
        $this->model->softDelete($itemId);
        $this->audit->log($this->module, 'delete', $this->recordType, $itemId, $this->auditSlice($existing));
        $this->view->json(['success' => true, 'message' => 'Supplier deleted successfully.']);
    }

    private function validate(?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($code === '') {
            $errors[] = 'Supplier code is required.';
        } elseif ($this->model->codeExists($code, $excludeId)) {
            $errors[] = 'Supplier code already exists.';
        }
        if ($name === '') {
            $errors[] = 'Supplier name is required.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'code' => $code,
            'name' => $name,
            'contact_person' => trim($_POST['contact_person'] ?? '') ?: null,
            'email' => $email ?: null,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'city' => trim($_POST['city'] ?? '') ?: null,
            'tax_id' => trim($_POST['tax_id'] ?? '') ?: null,
            'payment_terms' => trim($_POST['payment_terms'] ?? '') ?: null,
            'credit_limit' => (float) ($_POST['credit_limit'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function auditSlice(array $data): array
    {
        return array_intersect_key($data, array_flip(['code', 'name', 'email', 'is_active', 'credit_limit']));
    }
}
