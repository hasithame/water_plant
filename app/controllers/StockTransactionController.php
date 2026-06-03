<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\ProductModel;
use App\Models\RawMaterialModel;
use App\Models\StockTransactionModel;
use App\Models\WarehouseModel;
use App\Services\InventoryService;
use RuntimeException;

class StockTransactionController extends Controller
{
    use MasterControllerTrait;

    private StockTransactionModel $model;
    private WarehouseModel $warehouseModel;
    private RawMaterialModel $rawModel;
    private ProductModel $productModel;
    private InventoryService $inventory;

    public function __construct()
    {
        parent::__construct();
        $this->model = new StockTransactionModel();
        $this->warehouseModel = new WarehouseModel();
        $this->rawModel = new RawMaterialModel();
        $this->productModel = new ProductModel();
        $this->inventory = new InventoryService();
    }

    public function index(): void
    {
        Auth::requirePermission('stock_transactions.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'warehouse_id' => $_GET['warehouse_id'] ?? '',
            'transaction_type' => $_GET['transaction_type'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('stock_transactions/index', [
            'title' => 'Stock Transactions',
            'items' => $result['data'],
            'type_labels' => StockTransactionModel::typeLabels(),
            'warehouses' => $this->warehouseModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('stock_transactions.view');
        $txn = $this->model->findWithLines((int) $id);
        if (!$txn) {
            flash('error', 'Transaction not found.');
            $this->redirect('/stock-transactions');
        }
        $this->view->render('stock_transactions/view', [
            'title' => $txn['transaction_no'],
            'txn' => $txn,
            'type_labels' => StockTransactionModel::typeLabels(),
        ]);
    }

    public function createAdjustment(): void
    {
        Auth::requirePermission('inventory.manage');
        $this->view->render('stock_transactions/adjustment_form', [
            'title' => 'Stock Adjustment',
            'warehouses' => $this->warehouseModel->allActiveForSelect(),
            'raw_materials' => $this->rawModel->allActiveForSelect(),
            'products' => $this->productModel->allActiveForSelect(),
            'action' => base_url('/stock-transactions/adjustment/store'),
        ]);
    }

    public function storeAdjustment(): void
    {
        Auth::requirePermission('inventory.manage');
        $this->requireCsrf();
        $data = $this->validateMovementForm(true);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/stock-transactions/adjustment/create');
        }
        try {
            $txnId = $this->inventory->postAdjustment(
                $data['warehouse_id'],
                $data['direction'],
                $data['transaction_date'],
                $data['lines'],
                Auth::id(),
                $data['notes']
            );
            $this->audit->log('inventory', 'adjustment', 'stock_transaction', $txnId);
            $this->respondSuccess('Stock adjustment posted.', '/stock-transactions/' . $txnId);
        } catch (RuntimeException $e) {
            $this->respondValidationError([$e->getMessage()], '/stock-transactions/adjustment/create');
        }
    }

    public function createTransfer(): void
    {
        Auth::requirePermission('inventory.manage');
        $this->view->render('stock_transactions/transfer_form', [
            'title' => 'Stock Transfer',
            'warehouses' => $this->warehouseModel->allActiveForSelect(),
            'raw_materials' => $this->rawModel->allActiveForSelect(),
            'products' => $this->productModel->allActiveForSelect(),
            'action' => base_url('/stock-transactions/transfer/store'),
        ]);
    }

    public function storeTransfer(): void
    {
        Auth::requirePermission('inventory.manage');
        $this->requireCsrf();
        $data = $this->validateMovementForm(false);
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/stock-transactions/transfer/create');
        }
        try {
            $result = $this->inventory->postTransfer(
                $data['from_warehouse_id'],
                $data['to_warehouse_id'],
                $data['transaction_date'],
                $data['lines'],
                Auth::id(),
                $data['notes']
            );
            $this->audit->log('inventory', 'transfer', 'stock_transaction', $result['out_transaction_id']);
            $this->respondSuccess(
                'Stock transfer completed.',
                '/stock-transactions/' . $result['out_transaction_id']
            );
        } catch (RuntimeException $e) {
            $this->respondValidationError([$e->getMessage()], '/stock-transactions/transfer/create');
        }
    }

    private function validateMovementForm(bool $isAdjustment): array
    {
        $errors = [];
        $date = $_POST['transaction_date'] ?? date('Y-m-d');
        $notes = trim($_POST['notes'] ?? '') ?: null;

        if ($isAdjustment) {
            $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
            $direction = $_POST['direction'] ?? '';
            if ($warehouseId <= 0) {
                $errors[] = 'Warehouse is required.';
            }
            if (!in_array($direction, ['in', 'out'], true)) {
                $errors[] = 'Adjustment direction is required.';
            }
        } else {
            $warehouseId = 0;
            $fromWh = (int) ($_POST['from_warehouse_id'] ?? 0);
            $toWh = (int) ($_POST['to_warehouse_id'] ?? 0);
            if ($fromWh <= 0 || $toWh <= 0) {
                $errors[] = 'Both warehouses are required.';
            } elseif ($fromWh === $toWh) {
                $errors[] = 'Warehouses must be different.';
            }
        }

        $lines = $this->parseLines($_POST['lines'] ?? []);
        if (empty($lines)) {
            $errors[] = 'At least one item line is required.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        if ($isAdjustment) {
            return [
                'warehouse_id' => $warehouseId,
                'direction' => $direction,
                'transaction_date' => $date,
                'notes' => $notes,
                'lines' => $lines,
            ];
        }

        return [
            'from_warehouse_id' => $fromWh,
            'to_warehouse_id' => $toWh,
            'transaction_date' => $date,
            'notes' => $notes,
            'lines' => $lines,
        ];
    }

    private function parseLines(array $raw): array
    {
        $lines = [];
        foreach ($raw as $row) {
            if (empty($row['item_type']) || empty($row['item_id'])) {
                continue;
            }
            $qty = (float) ($row['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $lines[] = [
                'item_type' => $row['item_type'],
                'item_id' => (int) $row['item_id'],
                'quantity' => $qty,
                'unit_cost' => (float) ($row['unit_cost'] ?? 0),
            ];
        }
        return $lines;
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
