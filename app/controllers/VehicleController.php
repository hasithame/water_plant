<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\RouteModel;
use App\Models\VehicleModel;

class VehicleController extends Controller
{
    use MasterControllerTrait;

    private VehicleModel $model;
    private RouteModel $routeModel;

    public function __construct()
    {
        parent::__construct();
        $this->model = new VehicleModel();
        $this->routeModel = new RouteModel();
    }

    public function index(): void
    {
        Auth::requirePermission('vehicles.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'route_id' => $_GET['route_id'] ?? '',
            'status' => $_GET['status'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        $this->view->render('vehicles/index', [
            'title' => 'Vehicle Management',
            'items' => $result['data'],
            'routes' => $this->routeModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('vehicles.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('vehicles.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/vehicles/create');
        }
        $id = $this->model->create($data);
        $this->audit->log('vehicles', 'create', 'vehicle', $id, null, $data);
        $this->respondSuccess('Vehicle created successfully.', '/vehicles');
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('vehicles.manage');
        $item = $this->model->findDetail((int) $id);
        if (!$item) {
            flash('error', 'Vehicle not found.');
            $this->redirect('/vehicles');
        }
        $this->renderForm($item);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('vehicles.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Vehicle not found.'], 404);
        }
        $data = $this->validate($itemId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/vehicles/' . $id . '/edit');
        }
        $this->model->update($itemId, $data);
        $this->audit->log('vehicles', 'update', 'vehicle', $itemId, $existing, $data);
        $this->respondSuccess('Vehicle updated successfully.', '/vehicles');
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('vehicles.manage');
        $this->requireCsrf();
        $itemId = (int) $id;
        $existing = $this->model->findDetail($itemId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Vehicle not found.'], 404);
        }
        $this->model->deactivate($itemId);
        $this->audit->log('vehicles', 'deactivate', 'vehicle', $itemId, $existing);
        $this->view->json(['success' => true, 'message' => 'Vehicle deactivated successfully.']);
    }

    private function renderForm(?array $item): void
    {
        $this->view->render('vehicles/form', [
            'title' => $item ? 'Edit Vehicle' : 'Add Vehicle',
            'item' => $item,
            'routes' => $this->routeModel->allActiveForSelect(),
            'action' => $item ? base_url('/vehicles/' . $item['id'] . '/update') : base_url('/vehicles/store'),
        ]);
    }

    private function validate(?int $excludeId = null): array
    {
        $errors = [];
        $reg = strtoupper(trim($_POST['registration_no'] ?? ''));
        $status = $_POST['status'] ?? 'available';
        $validStatuses = ['available', 'in_use', 'maintenance', 'inactive'];

        if ($reg === '') {
            $errors[] = 'Registration number is required.';
        } elseif ($this->model->registrationExists($reg, $excludeId)) {
            $errors[] = 'Registration number already exists.';
        }
        if (!in_array($status, $validStatuses, true)) {
            $errors[] = 'Invalid vehicle status.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'registration_no' => $reg,
            'make_model' => trim($_POST['make_model'] ?? '') ?: null,
            'capacity_liters' => $_POST['capacity_liters'] !== '' ? (float) $_POST['capacity_liters'] : null,
            'driver_name' => trim($_POST['driver_name'] ?? '') ?: null,
            'driver_phone' => trim($_POST['driver_phone'] ?? '') ?: null,
            'route_id' => (int) ($_POST['route_id'] ?? 0) ?: null,
            'status' => $status,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
