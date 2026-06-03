<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\ProductionBatchModel;
use App\Models\ProductionOrderModel;
use App\Services\BatchService;
use App\Services\DocumentSequenceService;

class ProductionBatchController extends Controller
{
    use MasterControllerTrait;

    private ProductionBatchModel $model;
    private ProductionOrderModel $orderModel;
    private BatchService $batchService;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ProductionBatchModel();
        $this->orderModel = new ProductionOrderModel();
        $this->batchService = new BatchService();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('batches.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->model->paginate($page, app_config('per_page', 15), [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $_GET['status'] ?? '',
        ]);
        $this->view->render('production_batches/index', [
            'title' => 'Batch Production',
            'items' => $result['data'],
            'filters' => ['search' => $_GET['search'] ?? '', 'status' => $_GET['status'] ?? ''],
            'pagination' => paginate($result['total'], $page, app_config('per_page', 15)),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('batches.view');
        $batch = $this->model->findWithDetails((int) $id);
        if (!$batch) {
            flash('error', 'Batch not found.');
            $this->redirect('/production-batches');
        }
        if (empty($batch['consumption']) && in_array($batch['status'], ['draft', 'in_progress'], true)) {
            $batch['consumption'] = $this->batchService->buildConsumption(
                $batch,
                (float) ($batch['actual_qty'] ?: $batch['planned_qty'])
            );
        }
        $this->view->render('production_batches/view', ['title' => $batch['batch_number'], 'batch' => $batch]);
    }

    public function create(): void
    {
        Auth::requirePermission('batches.manage');
        $orderId = (int) ($_GET['order_id'] ?? 0);
        $this->view->render('production_batches/form', [
            'title' => 'New Batch',
            'batch' => null,
            'prefill_order_id' => $orderId,
            'orders' => $this->orderModel->forBatchSelect(),
            'action' => base_url('/production-batches/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('batches.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/production-batches/create');
        }
        $data['batch_number'] = $this->sequences->nextNumber('batch');
        $data['created_by'] = Auth::id();
        $id = $this->model->create($data);
        $this->audit->log('batches', 'create', 'production_batch', $id);
        $this->respondSuccess('Batch created.', '/production-batches/' . $id);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('batches.manage');
        $this->requireCsrf();
        $batchId = (int) $id;
        $batch = $this->model->findWithDetails($batchId);
        if (!$batch || !in_array($batch['status'], ['draft', 'in_progress'], true)) {
            $this->view->json(['success' => false, 'message' => 'Cannot update.'], 422);
        }
        $this->model->update($batchId, [
            'planned_qty' => (float) ($_POST['planned_qty'] ?? $batch['planned_qty']),
            'actual_qty' => (float) ($_POST['actual_qty'] ?? 0),
            'batch_date' => $_POST['batch_date'] ?? $batch['batch_date'],
            'expiry_date' => $_POST['expiry_date'] ?: null,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
        ]);
        $consumption = $this->parseConsumption($_POST['consumption'] ?? []);
        if ($consumption) {
            $this->model->saveConsumption($batchId, $consumption);
        }
        $this->audit->log('batches', 'update', 'production_batch', $batchId);
        $this->respondSuccess('Batch saved.', '/production-batches/' . $batchId);
    }

    public function start(string $id): void
    {
        Auth::requirePermission('batches.manage');
        $this->requireCsrf();
        if (!$this->model->start((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot start batch.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Batch started.', 'redirect' => base_url('/production-batches/' . $id)]);
    }

    public function complete(string $id): void
    {
        Auth::requirePermission('batches.manage');
        $this->requireCsrf();
        $result = $this->batchService->complete((int) $id);
        if (!$result['success']) {
            $this->view->json($result, 422);
        }
        $this->audit->log('batches', 'complete', 'production_batch', (int) $id, null, $result);
        $this->view->json([
            'success' => true,
            'message' => $result['message'],
            'redirect' => base_url('/production-batches/' . $id),
        ]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('batches.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Delete failed.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/production-batches')]);
    }

    private function validate(): array
    {
        $orderId = (int) ($_POST['production_order_id'] ?? 0);
        $order = $this->orderModel->findDetail($orderId);
        if (!$order) {
            return ['errors' => ['Valid production order is required.']];
        }
        $qty = (float) ($_POST['planned_qty'] ?? 0);
        if ($qty <= 0) {
            return ['errors' => ['Planned quantity is required.']];
        }
        return [
            'production_order_id' => $orderId,
            'product_id' => (int) $order['product_id'],
            'warehouse_id' => (int) $order['warehouse_id'],
            'raw_warehouse_id' => (int) $order['raw_warehouse_id'],
            'planned_qty' => $qty,
            'batch_date' => $_POST['batch_date'] ?? date('Y-m-d'),
            'expiry_date' => $_POST['expiry_date'] ?: null,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
        ];
    }

    private function parseConsumption(array $raw): array
    {
        $rows = [];
        foreach ($raw as $r) {
            if (empty($r['raw_material_id'])) {
                continue;
            }
            $rows[] = [
                'raw_material_id' => (int) $r['raw_material_id'],
                'planned_qty' => (float) ($r['planned_qty'] ?? 0),
                'actual_qty' => (float) ($r['actual_qty'] ?? $r['planned_qty'] ?? 0),
                'unit_cost' => (float) ($r['unit_cost'] ?? 0),
            ];
        }
        return $rows;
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
