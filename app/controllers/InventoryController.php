<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\InventoryBalanceModel;
use App\Models\WarehouseModel;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    private InventoryBalanceModel $model;
    private WarehouseModel $warehouseModel;
    private InventoryService $inventory;

    public function __construct()
    {
        parent::__construct();
        $this->model = new InventoryBalanceModel();
        $this->warehouseModel = new WarehouseModel();
        $this->inventory = new InventoryService();
    }

    public function index(): void
    {
        $this->renderOverview(null, 'Stock Overview', '/inventory');
    }

    public function rawMaterials(): void
    {
        $this->renderOverview('raw_material', 'Raw Material Stock', '/inventory/raw-materials');
    }

    public function finishedGoods(): void
    {
        $this->renderOverview('product', 'Finished Goods Stock', '/inventory/finished-goods');
    }

    public function itemJson(): void
    {
        Auth::requirePermission('inventory.view');
        $warehouseId = (int) ($_GET['warehouse_id'] ?? 0);
        $itemType = $_GET['item_type'] ?? '';
        $itemId = (int) ($_GET['item_id'] ?? 0);
        if ($warehouseId <= 0 || !in_array($itemType, ['raw_material', 'product'], true) || $itemId <= 0) {
            $this->view->json(['success' => false, 'message' => 'Invalid parameters.'], 422);
            return;
        }
        $available = $this->inventory->getAvailableQty($warehouseId, $itemType, $itemId);
        $avgCost = $this->inventory->getAvgCost($warehouseId, $itemType, $itemId);
        $this->view->json([
            'success' => true,
            'available_qty' => $available,
            'avg_cost' => $avgCost,
        ]);
    }

    private function renderOverview(?string $itemType, string $title, string $basePath): void
    {
        Auth::requirePermission('inventory.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'warehouse_id' => $_GET['warehouse_id'] ?? '',
            'item_type' => $itemType ?? ($_GET['item_type'] ?? ''),
            'in_stock' => $_GET['in_stock'] ?? '',
            'low_stock' => $_GET['low_stock'] ?? '',
        ];
        if ($itemType) {
            $filters['item_type'] = $itemType;
        }
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('inventory/index', [
            'title' => $title,
            'items' => $result['data'],
            'summary' => $this->model->summaryByType(),
            'warehouses' => $this->warehouseModel->allActiveForSelect(),
            'filters' => $filters,
            'fixed_item_type' => $itemType,
            'base_path' => $basePath,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }
}
