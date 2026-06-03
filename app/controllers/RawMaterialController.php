<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\RawMaterialCategoryModel;
use App\Models\RawMaterialModel;
use App\Models\UnitModel;

class RawMaterialController extends Controller
{
    private RawMaterialModel $materialModel;
    private RawMaterialCategoryModel $categoryModel;
    private UnitModel $unitModel;

    public function __construct()
    {
        parent::__construct();
        $this->materialModel = new RawMaterialModel();
        $this->categoryModel = new RawMaterialCategoryModel();
        $this->unitModel = new UnitModel();
    }

    public function index(): void
    {
        Auth::requirePermission('raw_materials.view');

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'category_id' => $_GET['category_id'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
        ];

        $result = $this->materialModel->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        if ($this->isAjax()) {
            $this->view->partial('raw_materials/_table', [
                'materials' => $result['data'],
                'pagination' => $pagination,
                'filters' => $filters,
            ]);
            return;
        }

        $this->view->render('raw_materials/index', [
            'title' => 'Raw Material Management',
            'materials' => $result['data'],
            'categories' => $this->categoryModel->allActive(),
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('raw_materials.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('raw_materials.manage');
        $this->requireCsrf();

        $data = $this->validateInput(true);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/raw-materials/create');
        }

        $data['created_by'] = Auth::id();
        $id = $this->materialModel->create($data);
        $this->audit->log('raw_materials', 'create', 'raw_material', $id, null, $this->auditData($data));

        $this->respondSuccess('Raw material created successfully.', base_url('/raw-materials'));
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('raw_materials.manage');
        $material = $this->materialModel->findDetail((int) $id);
        if (!$material) {
            flash('error', 'Raw material not found.');
            $this->redirect('/raw-materials');
        }
        $this->renderForm($material);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('raw_materials.manage');
        $this->requireCsrf();

        $materialId = (int) $id;
        $existing = $this->materialModel->findDetail($materialId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Raw material not found.'], 404);
        }

        $data = $this->validateInput(false, $materialId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/raw-materials/' . $id . '/edit');
        }

        $this->materialModel->update($materialId, $data);
        $this->audit->log('raw_materials', 'update', 'raw_material', $materialId, $this->auditData($existing), $this->auditData($data));

        $this->respondSuccess('Raw material updated successfully.', base_url('/raw-materials'));
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('raw_materials.manage');
        $this->requireCsrf();

        $materialId = (int) $id;
        $existing = $this->materialModel->findDetail($materialId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Raw material not found.'], 404);
        }

        $this->materialModel->softDelete($materialId);
        $this->audit->log('raw_materials', 'delete', 'raw_material', $materialId, $this->auditData($existing));

        $this->view->json(['success' => true, 'message' => 'Raw material deleted successfully.']);
    }

    public function storeCategory(): void
    {
        Auth::requirePermission('raw_materials.manage');
        $this->requireCsrf();

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $this->view->json(['success' => false, 'message' => 'Category name is required.'], 422);
        }

        $id = $this->categoryModel->create(['name' => $name, 'description' => trim($_POST['description'] ?? '') ?: null]);
        $this->audit->log('raw_materials', 'category_create', 'raw_material_category', $id, null, ['name' => $name]);

        $this->view->json(['success' => true, 'message' => 'Category created.', 'id' => $id, 'name' => $name]);
    }

    private function renderForm(?array $material): void
    {
        $this->view->render('raw_materials/form', [
            'title' => $material ? 'Edit Raw Material' : 'Add Raw Material',
            'material' => $material,
            'categories' => $this->categoryModel->allActive(),
            'units' => $this->unitModel->allActive(),
            'action' => $material
                ? base_url('/raw-materials/' . $material['id'] . '/update')
                : base_url('/raw-materials/store'),
        ]);
    }

    private function validateInput(bool $isCreate, ?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $unitId = (int) ($_POST['unit_id'] ?? 0);

        if ($code === '') {
            $errors[] = 'Material code is required.';
        } elseif ($this->materialModel->codeExists($code, $excludeId)) {
            $errors[] = 'Material code already exists.';
        }
        if ($name === '') {
            $errors[] = 'Material name is required.';
        }
        if ($unitId <= 0) {
            $errors[] = 'Unit of measure is required.';
        }

        $cost = (float) ($_POST['cost_price'] ?? 0);
        if ($cost < 0) {
            $errors[] = 'Cost price cannot be negative.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'category_id' => (int) ($_POST['category_id'] ?? 0) ?: null,
            'code' => $code,
            'name' => $name,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'unit_id' => $unitId,
            'cost_price' => $cost,
            'reorder_level' => (float) ($_POST['reorder_level'] ?? 0),
            'shelf_life_days' => (int) ($_POST['shelf_life_days'] ?? 0) ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function auditData(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'code', 'name', 'category_id', 'unit_id', 'cost_price', 'is_active',
        ]));
    }

    private function respondValidationError(array $errors, string $redirectPath): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => false, 'errors' => $errors], 422);
        }
        set_old_input($_POST);
        flash('error', implode(' ', $errors));
        $this->redirect($redirectPath);
    }

    private function respondSuccess(string $message, string $redirect): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => $redirect]);
        }
        flash('success', $message);
        $this->redirect('/raw-materials');
    }
}
