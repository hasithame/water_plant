<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\PurchaseOrderModel;
use App\Models\RawMaterialModel;
use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\DocumentSequenceService;

class PurchaseOrderController extends Controller
{
    use MasterControllerTrait;

    private PurchaseOrderModel $model;
    private SupplierModel $supplierModel;
    private WarehouseModel $warehouseModel;
    private RawMaterialModel $materialModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new PurchaseOrderModel();
        $this->supplierModel = new SupplierModel();
        $this->warehouseModel = new WarehouseModel();
        $this->materialModel = new RawMaterialModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('purchase_orders.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'supplier_id' => $_GET['supplier_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('purchase_orders/index', [
            'title' => 'Purchase Orders',
            'items' => $result['data'],
            'suppliers' => $this->supplierModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('purchase_orders.view');
        $po = $this->model->findWithItems((int) $id);
        if (!$po) {
            flash('error', 'Purchase order not found.');
            $this->redirect('/purchase-orders');
        }
        $this->view->render('purchase_orders/view', [
            'title' => 'PO ' . $po['po_number'],
            'po' => $po,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/purchase-orders/create');
        }

        $poNumber = $this->sequences->nextNumber('purchase_order');
        $header = array_merge($parsed['header'], [
            'po_number' => $poNumber,
            'status' => 'draft',
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('purchase_orders', 'create', 'purchase_order', $id, null, ['po_number' => $poNumber]);

        $this->respondSuccess('Purchase order created.', '/purchase-orders/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $po = $this->model->findWithItems((int) $id);
        if (!$po || $po['status'] !== 'draft') {
            flash('error', 'Only draft purchase orders can be edited.');
            $this->redirect('/purchase-orders/' . $id);
        }
        $this->renderForm($po);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->requireCsrf();
        $poId = (int) $id;
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/purchase-orders/' . $id . '/edit');
        }
        if (!$this->model->update($poId, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update. Order may not be in draft status.'], 422);
        }
        $this->audit->log('purchase_orders', 'update', 'purchase_order', $poId);
        $this->respondSuccess('Purchase order updated.', '/purchase-orders/' . $poId);
    }

    public function approve(string $id): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->requireCsrf();
        $poId = (int) $id;
        if (!$this->model->approve($poId, Auth::id() ?? 0)) {
            $this->view->json(['success' => false, 'message' => 'Cannot approve this order.'], 422);
        }
        $this->audit->log('purchase_orders', 'approve', 'purchase_order', $poId);
        $this->view->json(['success' => true, 'message' => 'Purchase order approved.', 'redirect' => base_url('/purchase-orders/' . $poId)]);
    }

    public function cancel(string $id): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->requireCsrf();
        if (!$this->model->cancel((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot cancel this order.'], 422);
        }
        $this->audit->log('purchase_orders', 'cancel', 'purchase_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Purchase order cancelled.']);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('purchase_orders.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft orders can be deleted.'], 422);
        }
        $this->audit->log('purchase_orders', 'delete', 'purchase_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Purchase order deleted.', 'redirect' => base_url('/purchase-orders')]);
    }

    public function itemsJson(string $id): void
    {
        Auth::requirePermission('grn.view');
        $po = $this->model->findWithItems((int) $id);
        if (!$po) {
            $this->view->json(['success' => false], 404);
        }
        $lines = [];
        foreach ($po['items'] as $item) {
            $remaining = (float) $item['quantity'] - (float) $item['received_qty'];
            if ($remaining > 0) {
                $lines[] = [
                    'purchase_order_item_id' => (int) $item['id'],
                    'raw_material_id' => (int) $item['raw_material_id'],
                    'material_code' => $item['material_code'],
                    'material_name' => $item['material_name'],
                    'unit_code' => $item['unit_code'],
                    'ordered' => (float) $item['quantity'],
                    'received' => (float) $item['received_qty'],
                    'remaining' => $remaining,
                    'unit_price' => (float) $item['unit_price'],
                ];
            }
        }
        $this->view->json([
            'success' => true,
            'po' => [
                'id' => (int) $po['id'],
                'po_number' => $po['po_number'],
                'supplier_id' => (int) $po['supplier_id'],
                'warehouse_id' => (int) $po['warehouse_id'],
            ],
            'lines' => $lines,
        ]);
    }

    private function renderForm(?array $po): void
    {
        $warehouses = array_filter(
            $this->warehouseModel->allActiveForSelect(),
            fn($w) => in_array($w['type'], ['raw', 'mixed'], true)
        );

        $this->view->render('purchase_orders/form', [
            'title' => $po ? 'Edit Purchase Order' : 'New Purchase Order',
            'po' => $po,
            'suppliers' => $this->supplierModel->allActiveForSelect(),
            'warehouses' => $warehouses,
            'materials' => $this->materialModel->allActiveForSelect(),
            'action' => $po ? base_url('/purchase-orders/' . $po['id'] . '/update') : base_url('/purchase-orders/store'),
        ]);
    }

    private function parseSubmission(): array
    {
        $errors = [];
        $supplierId = (int) ($_POST['supplier_id'] ?? 0);
        $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
        $orderDate = $_POST['order_date'] ?? '';
        $expectedDate = $_POST['expected_date'] ?? null;

        if ($supplierId <= 0) {
            $errors[] = 'Supplier is required.';
        }
        if ($warehouseId <= 0) {
            $errors[] = 'Warehouse is required.';
        }
        if (!$orderDate) {
            $errors[] = 'Order date is required.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one line item is required.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        $tax = (float) ($_POST['tax_amount'] ?? 0);
        $discount = (float) ($_POST['discount_amount'] ?? 0);
        $totals = PurchaseOrderModel::calculateTotals($items, $tax, $discount);

        return [
            'header' => array_merge([
                'supplier_id' => $supplierId,
                'warehouse_id' => $warehouseId,
                'order_date' => $orderDate,
                'expected_date' => $expectedDate ?: null,
                'notes' => trim($_POST['notes'] ?? '') ?: null,
            ], $totals),
            'items' => $items,
        ];
    }

    private function parseLineItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $row) {
            $materialId = (int) ($row['raw_material_id'] ?? 0);
            $qty = (float) ($row['quantity'] ?? 0);
            $price = (float) ($row['unit_price'] ?? 0);
            if ($materialId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = [
                'raw_material_id' => $materialId,
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => round($qty * $price, 2),
            ];
        }
        return $items;
    }

    private function respondSuccess(string $message, string $path): void
    {
        $redirect = str_starts_with($path, 'http') ? $path : base_url($path);
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => $redirect]);
        }
        flash('success', $message);
        $this->redirect($path);
    }
}
