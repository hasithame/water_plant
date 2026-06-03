<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\BomModel;
use App\Models\ProductCategoryModel;
use App\Models\ProductModel;
use App\Models\RawMaterialModel;
use App\Models\UnitModel;

class ProductController extends Controller
{
    private ProductModel $productModel;
    private ProductCategoryModel $categoryModel;
    private UnitModel $unitModel;
    private BomModel $bomModel;
    private RawMaterialModel $rawMaterialModel;

    public function __construct()
    {
        parent::__construct();
        $this->productModel = new ProductModel();
        $this->categoryModel = new ProductCategoryModel();
        $this->unitModel = new UnitModel();
        $this->bomModel = new BomModel();
        $this->rawMaterialModel = new RawMaterialModel();
    }

    public function index(): void
    {
        Auth::requirePermission('products.view');

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'category_id' => $_GET['category_id'] ?? '',
            'is_active' => $_GET['is_active'] ?? '',
        ];

        $result = $this->productModel->paginate($page, $perPage, $filters);
        $pagination = paginate($result['total'], $page, $perPage);

        if ($this->isAjax()) {
            $this->view->partial('products/_table', [
                'products' => $result['data'],
                'pagination' => $pagination,
                'filters' => $filters,
            ]);
            return;
        }

        $this->view->render('products/index', [
            'title' => 'Product Management',
            'products' => $result['data'],
            'categories' => $this->categoryModel->allActive(),
            'filters' => $filters,
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('products.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $data = $this->validateInput(true);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/products/create');
        }

        $data['created_by'] = Auth::id();
        $id = $this->productModel->create($data);
        $this->audit->log('products', 'create', 'product', $id, null, $this->auditData($data));

        $this->respondSuccess('Product created successfully.', base_url('/products'));
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('products.manage');
        $product = $this->productModel->findDetail((int) $id);
        if (!$product) {
            flash('error', 'Product not found.');
            $this->redirect('/products');
        }
        $this->renderForm($product);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $productId = (int) $id;
        $existing = $this->productModel->findDetail($productId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $data = $this->validateInput(false, $productId);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/products/' . $id . '/edit');
        }

        $this->productModel->update($productId, $data);
        $this->audit->log('products', 'update', 'product', $productId, $this->auditData($existing), $this->auditData($data));

        $this->respondSuccess('Product updated successfully.', base_url('/products'));
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $productId = (int) $id;
        $existing = $this->productModel->findDetail($productId);
        if (!$existing) {
            $this->view->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $this->productModel->softDelete($productId);
        $this->audit->log('products', 'delete', 'product', $productId, $this->auditData($existing));

        $this->view->json(['success' => true, 'message' => 'Product deleted successfully.']);
    }

    public function bom(string $id): void
    {
        Auth::requirePermission('products.view');

        $product = $this->productModel->findDetail((int) $id);
        if (!$product) {
            flash('error', 'Product not found.');
            $this->redirect('/products');
        }

        $this->view->render('products/bom', [
            'title' => 'Bill of Materials — ' . $product['name'],
            'product' => $product,
            'bomLines' => $this->bomModel->getByProductId((int) $id),
            'rawMaterials' => $this->rawMaterialModel->allActiveForSelect(),
            'canManage' => Auth::can('products.manage'),
        ]);
    }

    public function storeBomLine(string $id): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $productId = (int) $id;
        if (!$this->productModel->findDetail($productId)) {
            $this->view->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $errors = [];
        $rawMaterialId = (int) ($_POST['raw_material_id'] ?? 0);
        $quantity = (float) ($_POST['quantity'] ?? 0);
        $wastage = (float) ($_POST['wastage_percent'] ?? 0);

        if ($rawMaterialId <= 0) {
            $errors[] = 'Raw material is required.';
        }
        if ($quantity <= 0) {
            $errors[] = 'Quantity must be greater than zero.';
        }
        if ($wastage < 0 || $wastage > 100) {
            $errors[] = 'Wastage must be between 0 and 100.';
        }
        if ($rawMaterialId && $this->bomModel->materialExistsForProduct($productId, $rawMaterialId)) {
            $errors[] = 'This raw material is already in the BOM.';
        }

        if ($errors) {
            $this->view->json(['success' => false, 'errors' => $errors], 422);
        }

        $lineId = $this->bomModel->create([
            'product_id' => $productId,
            'raw_material_id' => $rawMaterialId,
            'quantity' => $quantity,
            'wastage_percent' => $wastage,
        ]);
        $this->audit->log('products', 'bom_add', 'bill_of_materials', $lineId, null, [
            'product_id' => $productId,
            'raw_material_id' => $rawMaterialId,
            'quantity' => $quantity,
            'wastage_percent' => $wastage,
        ]);

        $this->view->json([
            'success' => true,
            'message' => 'BOM line added.',
            'redirect' => base_url('/products/' . $productId . '/bom'),
        ]);
    }

    public function updateBomLine(string $productId, string $lineId): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $pid = (int) $productId;
        $lid = (int) $lineId;
        $line = $this->bomModel->findLine($lid);
        if (!$line || (int) $line['product_id'] !== $pid) {
            $this->view->json(['success' => false, 'message' => 'BOM line not found.'], 404);
        }

        $rawMaterialId = (int) ($_POST['raw_material_id'] ?? 0);
        $quantity = (float) ($_POST['quantity'] ?? 0);
        $wastage = (float) ($_POST['wastage_percent'] ?? 0);

        $errors = [];
        if ($rawMaterialId <= 0) {
            $errors[] = 'Raw material is required.';
        }
        if ($quantity <= 0) {
            $errors[] = 'Quantity must be greater than zero.';
        }
        if ($this->bomModel->materialExistsForProduct($pid, $rawMaterialId, $lid)) {
            $errors[] = 'This raw material is already in the BOM.';
        }

        if ($errors) {
            $this->view->json(['success' => false, 'errors' => $errors], 422);
        }

        $this->bomModel->update($lid, [
            'raw_material_id' => $rawMaterialId,
            'quantity' => $quantity,
            'wastage_percent' => $wastage,
            'is_active' => 1,
        ]);
        $this->audit->log('products', 'bom_update', 'bill_of_materials', $lid, $line, [
            'raw_material_id' => $rawMaterialId,
            'quantity' => $quantity,
            'wastage_percent' => $wastage,
        ]);

        $this->view->json([
            'success' => true,
            'message' => 'BOM line updated.',
            'redirect' => base_url('/products/' . $pid . '/bom'),
        ]);
    }

    public function deleteBomLine(string $productId, string $lineId): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $pid = (int) $productId;
        $lid = (int) $lineId;
        $line = $this->bomModel->findLine($lid);
        if (!$line || (int) $line['product_id'] !== $pid) {
            $this->view->json(['success' => false, 'message' => 'BOM line not found.'], 404);
        }

        $this->bomModel->delete($lid);
        $this->audit->log('products', 'bom_delete', 'bill_of_materials', $lid, $line);

        $this->view->json(['success' => true, 'message' => 'BOM line removed.']);
    }

    public function storeCategory(): void
    {
        Auth::requirePermission('products.manage');
        $this->requireCsrf();

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $this->view->json(['success' => false, 'message' => 'Category name is required.'], 422);
        }

        $id = $this->categoryModel->create(['name' => $name, 'description' => trim($_POST['description'] ?? '') ?: null]);
        $this->audit->log('products', 'category_create', 'product_category', $id, null, ['name' => $name]);

        $this->view->json(['success' => true, 'message' => 'Category created.', 'id' => $id, 'name' => $name]);
    }

    private function renderForm(?array $product): void
    {
        $this->view->render('products/form', [
            'title' => $product ? 'Edit Product' : 'Add Product',
            'product' => $product,
            'categories' => $this->categoryModel->allActive(),
            'units' => $this->unitModel->allActive(),
            'action' => $product
                ? base_url('/products/' . $product['id'] . '/update')
                : base_url('/products/store'),
        ]);
    }

    private function validateInput(bool $isCreate, ?int $excludeId = null): array
    {
        $errors = [];
        $sku = strtoupper(trim($_POST['sku'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $unitId = (int) ($_POST['unit_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;

        if ($sku === '') {
            $errors[] = 'SKU is required.';
        } elseif ($this->productModel->skuExists($sku, $excludeId)) {
            $errors[] = 'SKU already exists.';
        }
        if ($name === '') {
            $errors[] = 'Product name is required.';
        }
        if ($unitId <= 0) {
            $errors[] = 'Unit of measure is required.';
        }

        $cost = (float) ($_POST['cost_price'] ?? 0);
        $selling = (float) ($_POST['selling_price'] ?? 0);
        if ($cost < 0 || $selling < 0) {
            $errors[] = 'Prices cannot be negative.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'category_id' => $categoryId,
            'sku' => $sku,
            'name' => $name,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'unit_id' => $unitId,
            'bottle_size_ml' => (int) ($_POST['bottle_size_ml'] ?? 0) ?: null,
            'pack_size' => max(1, (int) ($_POST['pack_size'] ?? 1)),
            'cost_price' => $cost,
            'selling_price' => $selling,
            'reorder_level' => (float) ($_POST['reorder_level'] ?? 0),
            'barcode' => trim($_POST['barcode'] ?? '') ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function auditData(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'sku', 'name', 'category_id', 'unit_id', 'cost_price', 'selling_price', 'is_active',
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
        $this->redirect('/products');
    }
}
