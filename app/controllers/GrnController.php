<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\GrnModel;
use App\Models\PurchaseOrderModel;
use App\Models\RawMaterialModel;
use App\Models\SupplierModel;
use App\Models\WarehouseModel;
use App\Services\DocumentSequenceService;
use App\Services\GrnService;

class GrnController extends Controller
{
    use MasterControllerTrait;

    private GrnModel $model;
    private PurchaseOrderModel $poModel;
    private SupplierModel $supplierModel;
    private WarehouseModel $warehouseModel;
    private RawMaterialModel $materialModel;
    private DocumentSequenceService $sequences;
    private GrnService $grnService;

    public function __construct()
    {
        parent::__construct();
        $this->model = new GrnModel();
        $this->poModel = new PurchaseOrderModel();
        $this->supplierModel = new SupplierModel();
        $this->warehouseModel = new WarehouseModel();
        $this->materialModel = new RawMaterialModel();
        $this->sequences = new DocumentSequenceService();
        $this->grnService = new GrnService();
    }

    public function index(): void
    {
        Auth::requirePermission('grn.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'supplier_id' => $_GET['supplier_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('grn/index', [
            'title' => 'Goods Receipt Notes (GRN)',
            'items' => $result['data'],
            'suppliers' => $this->supplierModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('grn.view');
        $grn = $this->model->findWithItems((int) $id);
        if (!$grn) {
            flash('error', 'GRN not found.');
            $this->redirect('/grn');
        }
        $this->view->render('grn/view', [
            'title' => 'GRN ' . $grn['grn_number'],
            'grn' => $grn,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('grn.manage');
        $poId = (int) ($_GET['po_id'] ?? 0);
        $this->renderForm(null, $poId);
    }

    public function store(): void
    {
        Auth::requirePermission('grn.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/grn/create');
        }

        $grnNumber = $this->sequences->nextNumber('grn');
        $header = array_merge($parsed['header'], [
            'grn_number' => $grnNumber,
            'draft' => 'draft',
            'received_by' => Auth::id(),
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('grn', 'create', 'grn', $id, null, ['grn_number' => $grnNumber]);

        $this->respondSuccess('GRN saved as draft.', '/grn/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('grn.manage');
        $grn = $this->model->findWithItems((int) $id);
        if (!$grn || $grn['status'] !== 'draft') {
            flash('error', 'Only draft GRNs can be edited.');
            $this->redirect('/grn/' . $id);
        }
        $this->renderForm($grn);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('grn.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/grn/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update draft GRN.'], 422);
        }
        $this->audit->log('grn', 'update', 'grn', (int) $id);
        $this->respondSuccess('GRN updated.', '/grn/' . $id);
    }

    public function post(string $id): void
    {
        Auth::requirePermission('grn.manage');
        $this->requireCsrf();
        $result = $this->grnService->post((int) $id);
        if (!$result['success']) {
            $this->view->json($result, 422);
        }
        $this->audit->log('grn', 'post', 'grn', (int) $id, null, ['stock_transaction_id' => $result['stock_transaction_id'] ?? null]);
        $this->view->json([
            'success' => true,
            'message' => $result['message'],
            'redirect' => base_url('/grn/' . $id),
        ]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('grn.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft GRNs can be deleted.'], 422);
        }
        $this->audit->log('grn', 'delete', 'grn', (int) $id);
        $this->view->json(['success' => true, 'message' => 'GRN deleted.', 'redirect' => base_url('/grn')]);
    }

    private function renderForm(?array $grn, int $prefillPoId = 0): void
    {
        $warehouses = array_filter(
            $this->warehouseModel->allActiveForSelect(),
            fn($w) => in_array($w['type'], ['raw', 'mixed'], true)
        );

        $this->view->render('grn/form', [
            'title' => $grn ? 'Edit GRN' : 'New GRN',
            'grn' => $grn,
            'prefill_po_id' => $prefillPoId,
            'suppliers' => $this->supplierModel->allActiveForSelect(),
            'warehouses' => $warehouses,
            'materials' => $this->materialModel->allActiveForSelect(),
            'purchase_orders' => $this->poModel->forGrnSelect(),
            'action' => $grn ? base_url('/grn/' . $grn['id'] . '/update') : base_url('/grn/store'),
        ]);
    }

    private function parseSubmission(): array
    {
        $errors = [];
        $supplierId = (int) ($_POST['supplier_id'] ?? 0);
        $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
        $grnDate = $_POST['grn_date'] ?? '';
        $poId = (int) ($_POST['purchase_order_id'] ?? 0) ?: null;

        if ($supplierId <= 0) {
            $errors[] = 'Supplier is required.';
        }
        if ($warehouseId <= 0) {
            $errors[] = 'Warehouse is required.';
        }
        if (!$grnDate) {
            $errors[] = 'GRN date is required.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one line item is required.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        $tax = (float) ($_POST['tax_amount'] ?? 0);
        $subtotal = array_sum(array_column($items, 'line_total'));

        return [
            'header' => [
                'purchase_order_id' => $poId,
                'supplier_id' => $supplierId,
                'warehouse_id' => $warehouseId,
                'grn_date' => $grnDate,
                'supplier_invoice' => trim($_POST['supplier_invoice'] ?? '') ?: null,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($tax, 2),
                'total_amount' => round($subtotal + $tax, 2),
                'notes' => trim($_POST['notes'] ?? '') ?: null,
            ],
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
                'purchase_order_item_id' => !empty($row['purchase_order_item_id']) ? (int) $row['purchase_order_item_id'] : null,
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => round($qty * $price, 2),
                'batch_no' => trim($row['batch_no'] ?? '') ?: null,
                'expiry_date' => !empty($row['expiry_date']) ? $row['expiry_date'] : null,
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
