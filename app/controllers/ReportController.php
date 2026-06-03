<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ReportModel;
use App\Models\WarehouseModel;

class ReportController extends Controller
{
    private ReportModel $model;
    private WarehouseModel $warehouseModel;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ReportModel();
        $this->warehouseModel = new WarehouseModel();
    }

    public function index(): void
    {
        Auth::requirePermission('reports.view');
        $this->view->render('reports/index', ['title' => 'Reports']);
    }

    public function sales(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->dateRange();
        $data = $this->model->salesSummary($from, $to);
        $this->view->render('reports/sales', [
            'title' => 'Sales Report',
            'date_from' => $from,
            'date_to' => $to,
            'data' => $data,
        ]);
    }

    public function inventory(): void
    {
        Auth::requirePermission('reports.view');
        $warehouseId = (int) ($_GET['warehouse_id'] ?? 0) ?: null;
        $data = $this->model->inventoryValuation($warehouseId);
        $this->view->render('reports/inventory', [
            'title' => 'Inventory Valuation',
            'warehouse_id' => $warehouseId,
            'warehouses' => $this->warehouseModel->allActiveForSelect(),
            'data' => $data,
        ]);
    }

    public function production(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->dateRange();
        $data = $this->model->productionSummary($from, $to);
        $this->view->render('reports/production', [
            'title' => 'Production Report',
            'date_from' => $from,
            'date_to' => $to,
            'data' => $data,
        ]);
    }

    public function finance(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->dateRange();
        $data = $this->model->financeSummary($from, $to);
        $this->view->render('reports/finance', [
            'title' => 'Finance Report',
            'date_from' => $from,
            'date_to' => $to,
            'data' => $data,
        ]);
    }

    private function dateRange(): array
    {
        $from = $_GET['date_from'] ?? date('Y-m-01');
        $to = $_GET['date_to'] ?? date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }
}
