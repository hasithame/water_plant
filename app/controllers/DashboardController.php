<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\CustomerModel;
use App\Models\InventoryBalanceModel;
use App\Models\InvoiceModel;
use App\Models\ProductionBatchModel;
use App\Models\PurchaseOrderModel;
use App\Models\ProductModel;
use App\Models\RawMaterialModel;
use App\Models\RouteModel;
use App\Models\SupplierModel;
use App\Models\UserModel;
use App\Models\VehicleModel;

class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requirePermission('dashboard.view');

        $userModel = new UserModel();
        $auditModel = new AuditModel();
        $productModel = new ProductModel();
        $rawModel = new RawMaterialModel();
        $customerModel = new CustomerModel();
        $supplierModel = new SupplierModel();

        $stats = [
            'active_users' => $userModel->countActive(),
            'active_products' => $productModel->countActive(),
            'active_raw_materials' => $rawModel->countActive(),
            'active_customers' => $customerModel->countActive(),
            'active_suppliers' => $supplierModel->countActive(),
            'active_routes' => (new RouteModel())->countActive(),
            'active_vehicles' => (new VehicleModel())->countActive(),
            'pending_orders' => (new PurchaseOrderModel())->countByStatus('approved') + (new PurchaseOrderModel())->countByStatus('partial_received'),
            'low_stock_items' => (new InventoryBalanceModel())->countLowStock(),
            'outstanding_receivables' => $customerModel->totalOutstanding(),
            'today_production' => (new ProductionBatchModel())->countTodayCompleted(),
            'today_sales' => (new InvoiceModel())->sumTodayPosted(),
        ];

        $this->view->render('dashboard/index', [
            'title' => 'Dashboard',
            'stats' => $stats,
            'recent_audit' => $auditModel->recent(8),
            'user' => Auth::user(),
        ]);
    }
}
