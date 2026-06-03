<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\DeliveryOrderModel;
use App\Models\InvoiceModel;
use App\Models\RouteModel;
use App\Models\VehicleModel;
use App\Services\DocumentSequenceService;

class DeliveryOrderController extends Controller
{
    use MasterControllerTrait;

    private DeliveryOrderModel $model;
    private InvoiceModel $invoiceModel;
    private RouteModel $routeModel;
    private VehicleModel $vehicleModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new DeliveryOrderModel();
        $this->invoiceModel = new InvoiceModel();
        $this->routeModel = new RouteModel();
        $this->vehicleModel = new VehicleModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('delivery_orders.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $_GET['status'] ?? '',
            'route_id' => $_GET['route_id'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('delivery_orders/index', [
            'title' => 'Delivery Orders',
            'items' => $result['data'],
            'routes' => $this->routeModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('delivery_orders.view');
        $order = $this->model->findWithItems((int) $id);
        if (!$order) {
            flash('error', 'Delivery order not found.');
            $this->redirect('/delivery-orders');
        }
        $this->view->render('delivery_orders/view', [
            'title' => $order['delivery_number'],
            'order' => $order,
            'routes' => $this->routeModel->allActiveForSelect(),
            'vehicles' => $this->vehicleModel->availableForSelect(),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->view->render('delivery_orders/form', [
            'title' => 'New Delivery Order',
            'delivery' => null,
            'invoices' => $this->invoiceModel->forDeliverySelect(),
            'routes' => $this->routeModel->allActiveForSelect(),
            'vehicles' => $this->vehicleModel->availableForSelect(),
            'prefill_invoice_id' => (int) ($_GET['invoice_id'] ?? 0),
            'action' => base_url('/delivery-orders/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/delivery-orders/create');
        }
        $header = array_merge($parsed['header'], [
            'delivery_number' => $this->sequences->nextNumber('delivery'),
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('delivery_orders', 'create', 'delivery_order', $id);
        $this->respondSuccess('Delivery order created.', '/delivery-orders/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $order = $this->model->findWithItems((int) $id);
        if (!$order || $order['status'] !== 'pending') {
            flash('error', 'Only pending deliveries can be edited.');
            $this->redirect('/delivery-orders/' . $id);
        }
        $this->view->render('delivery_orders/form', [
            'title' => 'Edit Delivery',
            'delivery' => $order,
            'invoices' => $this->invoiceModel->forDeliverySelect(),
            'routes' => $this->routeModel->allActiveForSelect(),
            'vehicles' => $this->vehicleModel->availableForSelect(),
            'prefill_invoice_id' => 0,
            'action' => base_url('/delivery-orders/' . $id . '/update'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission((int) $id);
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/delivery-orders/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update delivery.'], 422);
        }
        $this->respondSuccess('Delivery order updated.', '/delivery-orders/' . $id);
    }

    public function assign(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        $routeId = (int) ($_POST['route_id'] ?? 0);
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
        if ($routeId <= 0 || $vehicleId <= 0) {
            $this->view->json(['success' => false, 'message' => 'Route and vehicle are required.'], 422);
        }
        if (!$this->model->assign((int) $id, $routeId, $vehicleId)) {
            $this->view->json(['success' => false, 'message' => 'Assign failed.'], 422);
        }
        $this->vehicleModel->setStatus($vehicleId, 'in_use');
        $this->audit->log('delivery_orders', 'assign', 'delivery_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Route and vehicle assigned.', 'redirect' => base_url('/delivery-orders/' . $id)]);
    }

    public function dispatch(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        if (!$this->model->dispatch((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Dispatch failed.'], 422);
        }
        $this->audit->log('delivery_orders', 'dispatch', 'delivery_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Marked in transit.', 'redirect' => base_url('/delivery-orders/' . $id)]);
    }

    public function deliver(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        $date = $_POST['delivered_date'] ?? date('Y-m-d');
        $qtys = [];
        foreach ($_POST['delivered'] ?? [] as $lineId => $qty) {
            $qtys[(int) $lineId] = (float) $qty;
        }
        if (empty($qtys)) {
            $this->view->json(['success' => false, 'message' => 'Delivered quantities required.'], 422);
        }
        $order = $this->model->findWithItems((int) $id);
        if (!$this->model->complete((int) $id, $date, $qtys)) {
            $this->view->json(['success' => false, 'message' => 'Complete delivery failed.'], 422);
        }
        if ($order && $order['vehicle_id']) {
            $this->vehicleModel->setStatus((int) $order['vehicle_id'], 'available');
        }
        $this->audit->log('delivery_orders', 'deliver', 'delivery_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Delivery completed.', 'redirect' => base_url('/delivery-orders/' . $id)]);
    }

    public function cancel(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        $order = $this->model->findWithItems((int) $id);
        if (!$this->model->cancel((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot cancel.'], 422);
        }
        if ($order && $order['vehicle_id'] && in_array($order['status'], ['assigned', 'in_transit'], true)) {
            $this->vehicleModel->setStatus((int) $order['vehicle_id'], 'available');
        }
        $this->view->json(['success' => true, 'message' => 'Delivery cancelled.']);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only pending deliveries can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/delivery-orders')]);
    }

    public function invoiceJson(string $id): void
    {
        Auth::requirePermission('delivery_orders.manage');
        $invoice = $this->invoiceModel->findForDelivery((int) $id);
        if (!$invoice) {
            $this->view->json(['success' => false, 'message' => 'Invoice not available for delivery.'], 404);
            return;
        }
        if ($this->model->hasActiveForInvoice((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'An active delivery already exists for this invoice.'], 422);
            return;
        }
        $lines = [];
        foreach ($invoice['items'] as $item) {
            $lines[] = [
                'product_id' => (int) $item['product_id'],
                'sku' => $item['sku'],
                'product_name' => $item['product_name'],
                'unit_code' => $item['unit_code'],
                'quantity' => (float) $item['quantity'],
            ];
        }
        $this->view->json([
            'success' => true,
            'invoice' => [
                'id' => (int) $invoice['id'],
                'invoice_number' => $invoice['invoice_number'],
                'customer_id' => (int) $invoice['customer_id'],
                'warehouse_id' => (int) $invoice['warehouse_id'],
                'route_id' => (int) ($invoice['customer_route_id'] ?? 0) ?: null,
            ],
            'lines' => $lines,
        ]);
    }

    private function parseSubmission(?int $excludeDeliveryId = null): array
    {
        $errors = [];
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $invoice = $this->invoiceModel->findForDelivery($invoiceId);
        if (!$invoice) {
            $errors[] = 'Valid posted invoice is required.';
        } elseif ($this->model->hasActiveForInvoice($invoiceId, $excludeDeliveryId)) {
            $errors[] = 'This invoice already has an active delivery.';
        }

        $scheduled = $_POST['scheduled_date'] ?? '';
        if (!$scheduled) {
            $errors[] = 'Scheduled date is required.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one product line is required.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'header' => [
                'invoice_id' => $invoiceId,
                'customer_id' => (int) $invoice['customer_id'],
                'warehouse_id' => (int) $invoice['warehouse_id'],
                'route_id' => (int) ($_POST['route_id'] ?? 0) ?: null,
                'vehicle_id' => (int) ($_POST['vehicle_id'] ?? 0) ?: null,
                'scheduled_date' => $scheduled,
                'driver_notes' => trim($_POST['driver_notes'] ?? '') ?: null,
            ],
            'items' => $items,
        ];
    }

    private function parseLineItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = (float) ($row['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = ['product_id' => $productId, 'quantity' => $qty];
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
