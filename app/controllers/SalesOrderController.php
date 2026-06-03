<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use App\Models\SalesOrderModel;
use App\Models\WarehouseModel;
use App\Services\DocumentSequenceService;

class SalesOrderController extends Controller
{
    use MasterControllerTrait;

    private SalesOrderModel $model;
    private CustomerModel $customerModel;
    private WarehouseModel $warehouseModel;
    private ProductModel $productModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new SalesOrderModel();
        $this->customerModel = new CustomerModel();
        $this->warehouseModel = new WarehouseModel();
        $this->productModel = new ProductModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('sales_orders.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'customer_id' => $_GET['customer_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('sales_orders/index', [
            'title' => 'Sales Orders',
            'items' => $result['data'],
            'customers' => $this->customerModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('sales_orders.view');
        $order = $this->model->findWithItems((int) $id);
        if (!$order) {
            flash('error', 'Sales order not found.');
            $this->redirect('/sales-orders');
        }
        $this->view->render('sales_orders/view', [
            'title' => 'SO ' . $order['order_number'],
            'order' => $order,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/sales-orders/create');
        }
        $header = array_merge($parsed['header'], [
            'order_number' => $this->sequences->nextNumber('sales_order'),
            'status' => 'draft',
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('sales_orders', 'create', 'sales_order', $id);
        $this->respondSuccess('Sales order created.', '/sales-orders/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('sales_orders.manage');
        $order = $this->model->findWithItems((int) $id);
        if (!$order || $order['status'] !== 'draft') {
            flash('error', 'Only draft orders can be edited.');
            $this->redirect('/sales-orders/' . $id);
        }
        $this->renderForm($order);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/sales-orders/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update order.'], 422);
        }
        $this->audit->log('sales_orders', 'update', 'sales_order', (int) $id);
        $this->respondSuccess('Sales order updated.', '/sales-orders/' . $id);
    }

    public function confirm(string $id): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->requireCsrf();
        if (!$this->model->confirm((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot confirm this order.'], 422);
        }
        $this->audit->log('sales_orders', 'confirm', 'sales_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Sales order confirmed.', 'redirect' => base_url('/sales-orders/' . $id)]);
    }

    public function cancel(string $id): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->requireCsrf();
        if (!$this->model->cancel((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot cancel this order.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Sales order cancelled.']);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('sales_orders.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft orders can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/sales-orders')]);
    }

    public function itemsJson(string $id): void
    {
        Auth::requirePermission('invoices.manage');
        $order = $this->model->findWithItems((int) $id);
        if (!$order) {
            $this->view->json(['success' => false], 404);
            return;
        }
        $lines = [];
        foreach ($order['items'] as $item) {
            $remaining = (float) $item['quantity'] - (float) $item['invoiced_qty'];
            if ($remaining > 0) {
                $lines[] = [
                    'sales_order_item_id' => (int) $item['id'],
                    'product_id' => (int) $item['product_id'],
                    'sku' => $item['sku'],
                    'product_name' => $item['product_name'],
                    'unit_code' => $item['unit_code'],
                    'ordered' => (float) $item['quantity'],
                    'invoiced' => (float) $item['invoiced_qty'],
                    'remaining' => $remaining,
                    'unit_price' => (float) $item['unit_price'],
                    'discount_percent' => (float) $item['discount_percent'],
                ];
            }
        }
        $this->view->json([
            'success' => true,
            'order' => [
                'id' => (int) $order['id'],
                'order_number' => $order['order_number'],
                'customer_id' => (int) $order['customer_id'],
                'warehouse_id' => (int) $order['warehouse_id'],
            ],
            'lines' => $lines,
        ]);
    }

    private function renderForm(?array $order): void
    {
        $warehouses = array_values(array_filter(
            $this->warehouseModel->allActiveForSelect(),
            fn($w) => in_array($w['type'], ['finished', 'mixed'], true)
        ));

        $this->view->render('sales_orders/form', [
            'title' => $order ? 'Edit Sales Order' : 'New Sales Order',
            'order' => $order,
            'customers' => $this->customerModel->allActiveForSelect(),
            'warehouses' => $warehouses,
            'products' => $this->productModel->allActiveForSelect(),
            'action' => $order ? base_url('/sales-orders/' . $order['id'] . '/update') : base_url('/sales-orders/store'),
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
        if (!($_POST['order_date'] ?? '')) {
            $errors[] = 'Order date is required.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one line item is required.';
        }
        if ($errors) {
            return ['errors' => $errors];
        }

        $totals = SalesOrderModel::calculateTotals(
            $items,
            (float) ($_POST['tax_amount'] ?? 0),
            (float) ($_POST['discount_amount'] ?? 0)
        );

        return [
            'header' => array_merge([
                'customer_id' => $customerId,
                'warehouse_id' => $warehouseId,
                'order_date' => $_POST['order_date'],
                'delivery_date' => $_POST['delivery_date'] ?: null,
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
            $disc = (float) ($row['discount_percent'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = [
                'product_id' => $productId,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_percent' => $disc,
                'line_total' => SalesOrderModel::lineTotal($qty, $price, $disc),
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
