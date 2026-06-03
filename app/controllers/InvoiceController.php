<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\ProductModel;
use App\Models\SalesOrderModel;
use App\Models\WarehouseModel;
use App\Services\DocumentSequenceService;
use App\Services\InvoiceService;

class InvoiceController extends Controller
{
    use MasterControllerTrait;

    private InvoiceModel $model;
    private SalesOrderModel $soModel;
    private CustomerModel $customerModel;
    private WarehouseModel $warehouseModel;
    private ProductModel $productModel;
    private DocumentSequenceService $sequences;
    private InvoiceService $invoiceService;

    public function __construct()
    {
        parent::__construct();
        $this->model = new InvoiceModel();
        $this->soModel = new SalesOrderModel();
        $this->customerModel = new CustomerModel();
        $this->warehouseModel = new WarehouseModel();
        $this->productModel = new ProductModel();
        $this->sequences = new DocumentSequenceService();
        $this->invoiceService = new InvoiceService();
    }

    public function index(): void
    {
        Auth::requirePermission('invoices.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'customer_id' => $_GET['customer_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('invoices/index', [
            'title' => 'Invoices',
            'items' => $result['data'],
            'customers' => $this->customerModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('invoices.view');
        $invoice = $this->model->findWithItems((int) $id);
        if (!$invoice) {
            flash('error', 'Invoice not found.');
            $this->redirect('/invoices');
        }
        $this->view->render('invoices/view', [
            'title' => $invoice['invoice_number'],
            'invoice' => $invoice,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('invoices.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('invoices.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/invoices/create');
        }
        $header = array_merge($parsed['header'], [
            'invoice_number' => $this->sequences->nextNumber('invoice'),
            'status' => 'draft',
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('invoices', 'create', 'invoice', $id);
        $this->respondSuccess('Invoice created.', '/invoices/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('invoices.manage');
        $invoice = $this->model->findWithItems((int) $id);
        if (!$invoice || $invoice['status'] !== 'draft') {
            flash('error', 'Only draft invoices can be edited.');
            $this->redirect('/invoices/' . $id);
        }
        $this->renderForm($invoice);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('invoices.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/invoices/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update invoice.'], 422);
        }
        $this->audit->log('invoices', 'update', 'invoice', (int) $id);
        $this->respondSuccess('Invoice updated.', '/invoices/' . $id);
    }

    public function post(string $id): void
    {
        Auth::requirePermission('invoices.manage');
        $this->requireCsrf();
        $result = $this->invoiceService->post((int) $id, Auth::id() ?? 0);
        if (!$result['success']) {
            $this->view->json(['success' => false, 'message' => $result['message']], 422);
        }
        $this->audit->log('invoices', 'post', 'invoice', (int) $id, null, $result);
        $this->view->json([
            'success' => true,
            'message' => $result['message'],
            'redirect' => base_url('/invoices/' . $id),
        ]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('invoices.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft invoices can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/invoices')]);
    }

    public function invoiceJson(string $id): void
    {
        Auth::requirePermission('sales_returns.manage');
        $invoice = $this->model->findWithItems((int) $id);
        if (!$invoice) {
            $this->view->json(['success' => false], 404);
            return;
        }
        $invoiced = $this->model->getInvoicedQtyByProduct((int) $id);
        $returned = $this->model->getReturnedQtyByProduct((int) $id);
        $lines = [];
        foreach ($invoice['items'] as $item) {
            $pid = (int) $item['product_id'];
            $max = ($invoiced[$pid] ?? 0) - ($returned[$pid] ?? 0);
            if ($max > 0) {
                $lines[] = [
                    'product_id' => $pid,
                    'sku' => $item['sku'],
                    'product_name' => $item['product_name'],
                    'max_qty' => $max,
                    'unit_price' => (float) $item['unit_price'],
                ];
            }
        }
        $this->view->json([
            'success' => true,
            'invoice' => [
                'id' => (int) $invoice['id'],
                'invoice_number' => $invoice['invoice_number'],
                'customer_id' => (int) $invoice['customer_id'],
                'warehouse_id' => (int) $invoice['warehouse_id'],
            ],
            'lines' => $lines,
        ]);
    }

    private function renderForm(?array $invoice): void
    {
        $warehouses = array_values(array_filter(
            $this->warehouseModel->allActiveForSelect(),
            fn($w) => in_array($w['type'], ['finished', 'mixed'], true)
        ));

        $this->view->render('invoices/form', [
            'title' => $invoice ? 'Edit Invoice' : 'New Invoice',
            'invoice' => $invoice,
            'customers' => $this->customerModel->allActiveForSelect(),
            'warehouses' => $warehouses,
            'products' => $this->productModel->allActiveForSelect(),
            'sales_orders' => $this->soModel->forInvoiceSelect(),
            'prefill_so_id' => (int) ($_GET['so_id'] ?? 0),
            'action' => $invoice ? base_url('/invoices/' . $invoice['id'] . '/update') : base_url('/invoices/store'),
        ]);
    }

    private function parseSubmission(): array
    {
        $errors = [];
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
        if ($customerId <= 0) {
            $errors[] = 'Customer is required.';
        }
        if ($warehouseId <= 0) {
            $errors[] = 'Warehouse is required.';
        }
        if (!($_POST['invoice_date'] ?? '')) {
            $errors[] = 'Invoice date is required.';
        }
        if (!($_POST['due_date'] ?? '')) {
            $errors[] = 'Due date is required.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one line item is required.';
        }
        if ($errors) {
            return ['errors' => $errors];
        }

        $totals = InvoiceModel::calculateTotals(
            $items,
            (float) ($_POST['tax_amount'] ?? 0),
            (float) ($_POST['discount_amount'] ?? 0)
        );

        return [
            'header' => array_merge([
                'sales_order_id' => (int) ($_POST['sales_order_id'] ?? 0) ?: null,
                'customer_id' => $customerId,
                'warehouse_id' => $warehouseId,
                'invoice_date' => $_POST['invoice_date'],
                'due_date' => $_POST['due_date'],
                'notes' => trim($_POST['notes'] ?? '') ?: null,
            ], $totals),
            'items' => $items,
        ];
    }

    private function parseLineItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = (float) ($row['quantity'] ?? 0);
            $price = (float) ($row['unit_price'] ?? 0);
            $disc = (float) ($row['discount_amount'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = [
                'product_id' => $productId,
                'sales_order_item_id' => (int) ($row['sales_order_item_id'] ?? 0) ?: null,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_amount' => $disc,
                'line_total' => InvoiceModel::lineTotal($qty, $price, $disc),
            ];
        }
        return $items;
    }

    private function respondSuccess(string $message, string $path): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => base_url($path)]);
        }
        flash('success', $message);
        $this->redirect($path);
    }
}
