<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\CustomerModel;
use App\Models\RouteModel;

class CustomerController extends Controller
{
    use MasterControllerTrait;

    private CustomerModel $model;
    private RouteModel $routeModel;

    public function __construct()
    {
        parent::__construct();
        $this->model = new CustomerModel();
        $this->routeModel = new RouteModel();
    }

    public function index(): void
    {
        Auth::requirePermission('customers.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'route_id' => $_GET['route_id'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        $this->view->render('customers/index', [
            'title' => 'Customer Management',
            'items' => $result['data'],
            'routes' => $this->routeModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('customers.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('customers.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/customers/create');
        }
        $data['created_by'] = Auth::id();
        $id = $this->model->create($data);
        $this->audit->log('customers', 'create', 'customer', $id, null, $this->auditSlice($data));
        $this->respondSuccess('Customer created successfully.', '/customers');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('customers.manage');
        $item = $this->model->findDetail((int) $id);
        if (!$item) {
            flash('error', 'Customer not found.');
            $this->redirect('/customers');
        }
        $this->renderForm($item);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('customers.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Customer not found.'], 404);
        }
        $data = $this->validate($itemId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/customers/' . $id . '/edit');
        }
        $this->model->update($itemId, $data);
        $this->audit->log('customers', 'update', 'customer', $itemId, $this->auditSlice($existing), $this->auditSlice($data));
        $this->respondSuccess('Customer updated successfully.', '/customers');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('customers.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Customer not found.'], 404);
        }
        $this->model->softDelete($itemId);
        $this->audit->log('customers', 'delete', 'customer', $itemId, $this->auditSlice($existing));
        $this->view->json(['success' => true, 'message' => 'Customer deleted successfully.']);
    }

    private function renderForm(?array $item): void
    {
        $this->view->render('customers/form', [
            'title' => $item ? 'Edit Customer' : 'Add Customer',
            'item' => $item,
            'routes' => $this->routeModel->allActiveForSelect(),
            'action' => $item ? base_url('/customers/' . $item['id'] . '/update') : base_url('/customers/store'),
        ]);
    }

    private function validate(?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($code === '') {
            $errors[] = 'Customer code is required.';
        } elseif ($this->model->codeExists($code, $excludeId)) {
            $errors[] = 'Customer code already exists.';
        }
        if ($name === '') {
            $errors[] = 'Customer name is required.';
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
            'route_id' => (int) ($_POST['route_id'] ?? 0) ?: null,
            'tax_id' => trim($_POST['tax_id'] ?? '') ?: null,
            'credit_limit' => (float) ($_POST['credit_limit'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function auditSlice(array $data): array
    {
        return array_intersect_key($data, array_flip(['code', 'name', 'route_id', 'credit_limit', 'is_active']));
    }
}
