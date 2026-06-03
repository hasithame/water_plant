<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\ProductModel;
use App\Models\ProductionOrderModel;
use App\Models\ProductionPlanModel;
use App\Models\WarehouseModel;
use App\Services\DocumentSequenceService;

class ProductionOrderController extends Controller
{
    use MasterControllerTrait;

    private ProductionOrderModel $model;
    private ProductionPlanModel $planModel;
    private ProductModel $productModel;
    private WarehouseModel $warehouseModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ProductionOrderModel();
        $this->planModel = new ProductionPlanModel();
        $this->productModel = new ProductModel();
        $this->warehouseModel = new WarehouseModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('production_orders.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->model->paginate($page, app_config('per_page', 15), [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $_GET['status'] ?? '',
        ]);
        $this->view->render('production_orders/index', [
            'title' => 'Production Orders',
            'items' => $result['data'],
            'filters' => ['search' => $_GET['search'] ?? '', 'status' => $_GET['status'] ?? ''],
            'pagination' => paginate($result['total'], $page, app_config('per_page', 15)),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('production_orders.view');
        $order = $this->model->findDetail((int) $id);
        if (!$order) {
            flash('error', 'Order not found.');
            $this->redirect('/production-orders');
        }
        $this->view->render('production_orders/view', ['title' => $order['order_number'], 'order' => $order]);
    }

    public function create(): void
    {
        Auth::requirePermission('production_orders.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('production_orders.manage');
        $this->requireCsrf();
        $data = $this->validate(true);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/production-orders/create');
        }
        $id = $this->model->create($data);
        $this->audit->log('production_orders', 'create', 'production_order', $id);
        $this->respondSuccess('Production order created.', '/production-orders/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('production_orders.manage');
        $order = $this->model->findDetail((int) $id);
        if (!$order || $order['status'] !== 'draft') {
            flash('error', 'Only draft orders can be edited.');
            $this->redirect('/production-orders/' . $id);
        }
        $this->renderForm($order);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('production_orders.manage');
        $this->requireCsrf();
        $data = $this->validate(false);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/production-orders/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $data)) {
            $this->view->json(['success' => false, 'message' => 'Update failed.'], 422);
        }
        $this->audit->log('production_orders', 'update', 'production_order', (int) $id);
        $this->respondSuccess('Order updated.', '/production-orders/' . $id);
    }

    public function schedule(string $id): void
    {
        Auth::requirePermission('production_orders.manage');
        $this->requireCsrf();
        if (!$this->model->schedule((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot schedule.'], 422);
        }
        $this->audit->log('production_orders', 'schedule', 'production_order', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Order scheduled.', 'redirect' => base_url('/production-orders/' . $id)]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('production_orders.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Delete failed.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/production-orders')]);
    }

    private function renderForm(?array $order): void
    {
        $wh = $this->warehouseModel->allActiveForSelect();
        $this->view->render('production_orders/form', [
            'title' => $order ? 'Edit Order' : 'New Order',
            'order' => $order,
            'plans' => $this->planModel->allApprovedForSelect(),
            'products' => $this->productModel->allActiveForSelect(),
            'rawWarehouses' => array_values(array_filter($wh, fn($w) => in_array($w['type'], ['raw', 'mixed'], true))),
            'fgWarehouses' => array_values(array_filter($wh, fn($w) => in_array($w['type'], ['finished', 'mixed'], true))),
            'action' => $order ? base_url('/production-orders/' . $order['id'] . '/update') : base_url('/production-orders/store'),
        ]);
    }

    private function validate(bool $isCreate): array
    {
        $errors = [];
        $productId = (int) ($_POST['product_id'] ?? 0);
        $rawWh = (int) ($_POST['raw_warehouse_id'] ?? 0);
        $fgWh = (int) ($_POST['warehouse_id'] ?? 0);
        $qty = (float) ($_POST['planned_qty'] ?? 0);
        if ($productId <= 0) {
            $errors[] = 'Product is required.';
        }
        if ($rawWh <= 0 || $fgWh <= 0) {
            $errors[] = 'Both warehouses are required.';
        }
        if ($qty <= 0) {
            $errors[] = 'Planned quantity must be greater than zero.';
        }
        if ($errors) {
            return ['errors' => $errors];
        }
        $data = [
            'production_plan_id' => (int) ($_POST['production_plan_id'] ?? 0) ?: null,
            'product_id' => $productId,
            'warehouse_id' => $fgWh,
            'raw_warehouse_id' => $rawWh,
            'planned_qty' => $qty,
            'start_date' => $_POST['start_date'] ?: null,
            'end_date' => $_POST['end_date'] ?: null,
            'priority' => max(1, min(9, (int) ($_POST['priority'] ?? 5))),
            'notes' => trim($_POST['notes'] ?? '') ?: null,
        ];
        if ($isCreate) {
            $data['order_number'] = $this->sequences->nextNumber('production_order');
            $data['status'] = 'draft';
            $data['created_by'] = Auth::id();
        }
        return $data;
    }

    public function orderJson(string $id): void
    {
        Auth::requirePermission('production_orders.view');
        $order = $this->model->findDetail((int) $id);
        if (!$order) {
            $this->view->json(['success' => false], 404);
            return;
        }
        $remaining = (float) $order['planned_qty'] - (float) $order['produced_qty'];
        $this->view->json([
            'success' => true,
            'order' => $order,
            'remaining_qty' => max(0, $remaining),
        ]);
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
