<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\RouteModel;

class RouteController extends Controller
{
    use MasterControllerTrait;

    private RouteModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new RouteModel();
    }

    public function index(): void
    {
        Auth::requirePermission('routes.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'is_active' => $_GET['is_active'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        $this->view->render('routes/index', [
            'title' => 'Route Management',
            'items' => $result['data'],
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('routes.manage');
        $this->view->render('routes/form', [
            'title' => 'Add Route',
            'item' => null,
            'action' => base_url('/routes/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('routes.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/routes/create');
        }
        $id = $this->model->create($data);
        $this->audit->log('routes', 'create', 'route', $id, null, $data);
        $this->respondSuccess('Route created successfully.', '/routes');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('routes.manage');
        $item = $this->model->findDetail((int) $id);
        if (!$item) {
            flash('error', 'Route not found.');
            $this->redirect('/routes');
        }
        $this->view->render('routes/form', [
            'title' => 'Edit Route',
            'item' => $item,
            'action' => base_url('/routes/' . $id . '/update'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('routes.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Route not found.'], 404);
        }
        $data = $this->validate($itemId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/routes/' . $id . '/edit');
        }
        $this->model->update($itemId, $data);
        $this->audit->log('routes', 'update', 'route', $itemId, $existing, $data);
        $this->respondSuccess('Route updated successfully.', '/routes');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('routes.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Route not found.'], 404);
        }
        $this->model->deactivate($itemId);
        $this->audit->log('routes', 'deactivate', 'route', $itemId, $existing);
        $this->view->json(['success' => true, 'message' => 'Route deactivated successfully.']);
    }

    private function validate(?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');

        if ($code === '') {
            $errors[] = 'Route code is required.';
        } elseif ($this->model->codeExists($code, $excludeId)) {
            $errors[] = 'Route code already exists.';
        }
        if ($name === '') {
            $errors[] = 'Route name is required.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'code' => $code,
            'name' => $name,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'area' => trim($_POST['area'] ?? '') ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
