<?php

declare(strict_types=1);

use App\Core\Router;

$router = new Router();

// Guest routes
$router->get('/login', 'AuthController@showLogin', ['GuestMiddleware']);
$router->post('/login', 'AuthController@login', ['GuestMiddleware']);
$router->get('/logout', 'AuthController@logout', ['AuthMiddleware']);

// Authenticated routes
$router->get('/', 'DashboardController@index', ['AuthMiddleware']);
$router->get('/dashboard', 'DashboardController@index', ['AuthMiddleware']);

// User management
$router->get('/users', 'UserController@index', ['AuthMiddleware']);
$router->get('/users/create', 'UserController@create', ['AuthMiddleware']);
$router->post('/users/store', 'UserController@store', ['AuthMiddleware']);
$router->get('/users/{id}/edit', 'UserController@edit', ['AuthMiddleware']);
$router->post('/users/{id}/update', 'UserController@update', ['AuthMiddleware']);
$router->post('/users/{id}/delete', 'UserController@delete', ['AuthMiddleware']);

// Products
$router->get('/products', 'ProductController@index', ['AuthMiddleware']);
$router->get('/products/create', 'ProductController@create', ['AuthMiddleware']);
$router->post('/products/store', 'ProductController@store', ['AuthMiddleware']);
$router->post('/products/categories/store', 'ProductController@storeCategory', ['AuthMiddleware']);
$router->get('/products/{id}/bom', 'ProductController@bom', ['AuthMiddleware']);
$router->post('/products/{id}/bom/store', 'ProductController@storeBomLine', ['AuthMiddleware']);
$router->post('/products/{id}/bom/{lineId}/update', 'ProductController@updateBomLine', ['AuthMiddleware']);
$router->post('/products/{id}/bom/{lineId}/delete', 'ProductController@deleteBomLine', ['AuthMiddleware']);
$router->get('/products/{id}/edit', 'ProductController@edit', ['AuthMiddleware']);
$router->post('/products/{id}/update', 'ProductController@update', ['AuthMiddleware']);
$router->post('/products/{id}/delete', 'ProductController@delete', ['AuthMiddleware']);

// Raw materials
$router->get('/raw-materials', 'RawMaterialController@index', ['AuthMiddleware']);
$router->get('/raw-materials/create', 'RawMaterialController@create', ['AuthMiddleware']);
$router->post('/raw-materials/store', 'RawMaterialController@store', ['AuthMiddleware']);
$router->post('/raw-materials/categories/store', 'RawMaterialController@storeCategory', ['AuthMiddleware']);
$router->get('/raw-materials/{id}/edit', 'RawMaterialController@edit', ['AuthMiddleware']);
$router->post('/raw-materials/{id}/update', 'RawMaterialController@update', ['AuthMiddleware']);
$router->post('/raw-materials/{id}/delete', 'RawMaterialController@delete', ['AuthMiddleware']);

// Suppliers
$router->get('/suppliers', 'SupplierController@index', ['AuthMiddleware']);
$router->get('/suppliers/create', 'SupplierController@create', ['AuthMiddleware']);
$router->post('/suppliers/store', 'SupplierController@store', ['AuthMiddleware']);
$router->get('/suppliers/{id}/edit', 'SupplierController@edit', ['AuthMiddleware']);
$router->post('/suppliers/{id}/update', 'SupplierController@update', ['AuthMiddleware']);
$router->post('/suppliers/{id}/delete', 'SupplierController@delete', ['AuthMiddleware']);

// Customers
$router->get('/customers', 'CustomerController@index', ['AuthMiddleware']);
$router->get('/customers/create', 'CustomerController@create', ['AuthMiddleware']);
$router->post('/customers/store', 'CustomerController@store', ['AuthMiddleware']);
$router->get('/customers/{id}/edit', 'CustomerController@edit', ['AuthMiddleware']);
$router->post('/customers/{id}/update', 'CustomerController@update', ['AuthMiddleware']);
$router->post('/customers/{id}/delete', 'CustomerController@delete', ['AuthMiddleware']);

// Warehouses
$router->get('/warehouses', 'WarehouseController@index', ['AuthMiddleware']);
$router->get('/warehouses/create', 'WarehouseController@create', ['AuthMiddleware']);
$router->post('/warehouses/store', 'WarehouseController@store', ['AuthMiddleware']);
$router->get('/warehouses/{id}/edit', 'WarehouseController@edit', ['AuthMiddleware']);
$router->post('/warehouses/{id}/update', 'WarehouseController@update', ['AuthMiddleware']);
$router->post('/warehouses/{id}/delete', 'WarehouseController@delete', ['AuthMiddleware']);

// Routes
$router->get('/routes', 'RouteController@index', ['AuthMiddleware']);
$router->get('/routes/create', 'RouteController@create', ['AuthMiddleware']);
$router->post('/routes/store', 'RouteController@store', ['AuthMiddleware']);
$router->get('/routes/{id}/edit', 'RouteController@edit', ['AuthMiddleware']);
$router->post('/routes/{id}/update', 'RouteController@update', ['AuthMiddleware']);
$router->post('/routes/{id}/delete', 'RouteController@delete', ['AuthMiddleware']);

// Vehicles
$router->get('/vehicles', 'VehicleController@index', ['AuthMiddleware']);
$router->get('/vehicles/create', 'VehicleController@create', ['AuthMiddleware']);
$router->post('/vehicles/store', 'VehicleController@store', ['AuthMiddleware']);
$router->get('/vehicles/{id}/edit', 'VehicleController@edit', ['AuthMiddleware']);
$router->post('/vehicles/{id}/update', 'VehicleController@update', ['AuthMiddleware']);
$router->post('/vehicles/{id}/delete', 'VehicleController@delete', ['AuthMiddleware']);

// Purchase orders
$router->get('/purchase-orders', 'PurchaseOrderController@index', ['AuthMiddleware']);
$router->get('/purchase-orders/create', 'PurchaseOrderController@create', ['AuthMiddleware']);
$router->post('/purchase-orders/store', 'PurchaseOrderController@store', ['AuthMiddleware']);
$router->get('/purchase-orders/{id}/items-json', 'PurchaseOrderController@itemsJson', ['AuthMiddleware']);
$router->get('/purchase-orders/{id}/edit', 'PurchaseOrderController@edit', ['AuthMiddleware']);
$router->post('/purchase-orders/{id}/update', 'PurchaseOrderController@update', ['AuthMiddleware']);
$router->post('/purchase-orders/{id}/approve', 'PurchaseOrderController@approve', ['AuthMiddleware']);
$router->post('/purchase-orders/{id}/cancel', 'PurchaseOrderController@cancel', ['AuthMiddleware']);
$router->post('/purchase-orders/{id}/delete', 'PurchaseOrderController@delete', ['AuthMiddleware']);
$router->get('/purchase-orders/{id}', 'PurchaseOrderController@show', ['AuthMiddleware']);

// GRN
$router->get('/grn', 'GrnController@index', ['AuthMiddleware']);
$router->get('/grn/create', 'GrnController@create', ['AuthMiddleware']);
$router->post('/grn/store', 'GrnController@store', ['AuthMiddleware']);
$router->get('/grn/{id}/edit', 'GrnController@edit', ['AuthMiddleware']);
$router->post('/grn/{id}/update', 'GrnController@update', ['AuthMiddleware']);
$router->post('/grn/{id}/post', 'GrnController@post', ['AuthMiddleware']);
$router->post('/grn/{id}/delete', 'GrnController@delete', ['AuthMiddleware']);
$router->get('/grn/{id}', 'GrnController@show', ['AuthMiddleware']);

// Production plans
$router->get('/production-plans', 'ProductionPlanController@index', ['AuthMiddleware']);
$router->get('/production-plans/create', 'ProductionPlanController@create', ['AuthMiddleware']);
$router->post('/production-plans/store', 'ProductionPlanController@store', ['AuthMiddleware']);
$router->get('/production-plans/{id}/edit', 'ProductionPlanController@edit', ['AuthMiddleware']);
$router->post('/production-plans/{id}/update', 'ProductionPlanController@update', ['AuthMiddleware']);
$router->post('/production-plans/{id}/approve', 'ProductionPlanController@approve', ['AuthMiddleware']);
$router->post('/production-plans/{id}/delete', 'ProductionPlanController@delete', ['AuthMiddleware']);
$router->get('/production-plans/{id}', 'ProductionPlanController@show', ['AuthMiddleware']);

// Production orders
$router->get('/production-orders', 'ProductionOrderController@index', ['AuthMiddleware']);
$router->get('/production-orders/create', 'ProductionOrderController@create', ['AuthMiddleware']);
$router->post('/production-orders/store', 'ProductionOrderController@store', ['AuthMiddleware']);
$router->get('/production-orders/{id}/json', 'ProductionOrderController@orderJson', ['AuthMiddleware']);
$router->get('/production-orders/{id}/edit', 'ProductionOrderController@edit', ['AuthMiddleware']);
$router->post('/production-orders/{id}/update', 'ProductionOrderController@update', ['AuthMiddleware']);
$router->post('/production-orders/{id}/schedule', 'ProductionOrderController@schedule', ['AuthMiddleware']);
$router->post('/production-orders/{id}/delete', 'ProductionOrderController@delete', ['AuthMiddleware']);
$router->get('/production-orders/{id}', 'ProductionOrderController@show', ['AuthMiddleware']);

// Production batches
$router->get('/production-batches', 'ProductionBatchController@index', ['AuthMiddleware']);
$router->get('/production-batches/create', 'ProductionBatchController@create', ['AuthMiddleware']);
$router->post('/production-batches/store', 'ProductionBatchController@store', ['AuthMiddleware']);
$router->post('/production-batches/{id}/start', 'ProductionBatchController@start', ['AuthMiddleware']);
$router->post('/production-batches/{id}/complete', 'ProductionBatchController@complete', ['AuthMiddleware']);
$router->post('/production-batches/{id}/update', 'ProductionBatchController@update', ['AuthMiddleware']);
$router->post('/production-batches/{id}/delete', 'ProductionBatchController@delete', ['AuthMiddleware']);
$router->get('/production-batches/{id}', 'ProductionBatchController@show', ['AuthMiddleware']);

// Inventory
$router->get('/inventory', 'InventoryController@index', ['AuthMiddleware']);
$router->get('/inventory/raw-materials', 'InventoryController@rawMaterials', ['AuthMiddleware']);
$router->get('/inventory/finished-goods', 'InventoryController@finishedGoods', ['AuthMiddleware']);
$router->get('/inventory/item-json', 'InventoryController@itemJson', ['AuthMiddleware']);

// Stock transactions
$router->get('/stock-transactions', 'StockTransactionController@index', ['AuthMiddleware']);
$router->get('/stock-transactions/adjustment/create', 'StockTransactionController@createAdjustment', ['AuthMiddleware']);
$router->post('/stock-transactions/adjustment/store', 'StockTransactionController@storeAdjustment', ['AuthMiddleware']);
$router->get('/stock-transactions/transfer/create', 'StockTransactionController@createTransfer', ['AuthMiddleware']);
$router->post('/stock-transactions/transfer/store', 'StockTransactionController@storeTransfer', ['AuthMiddleware']);
$router->get('/stock-transactions/{id}', 'StockTransactionController@show', ['AuthMiddleware']);

// Sales orders
$router->get('/sales-orders', 'SalesOrderController@index', ['AuthMiddleware']);
$router->get('/sales-orders/create', 'SalesOrderController@create', ['AuthMiddleware']);
$router->post('/sales-orders/store', 'SalesOrderController@store', ['AuthMiddleware']);
$router->get('/sales-orders/{id}/items-json', 'SalesOrderController@itemsJson', ['AuthMiddleware']);
$router->get('/sales-orders/{id}/edit', 'SalesOrderController@edit', ['AuthMiddleware']);
$router->post('/sales-orders/{id}/update', 'SalesOrderController@update', ['AuthMiddleware']);
$router->post('/sales-orders/{id}/confirm', 'SalesOrderController@confirm', ['AuthMiddleware']);
$router->post('/sales-orders/{id}/cancel', 'SalesOrderController@cancel', ['AuthMiddleware']);
$router->post('/sales-orders/{id}/delete', 'SalesOrderController@delete', ['AuthMiddleware']);
$router->get('/sales-orders/{id}', 'SalesOrderController@show', ['AuthMiddleware']);

// Invoices
$router->get('/invoices', 'InvoiceController@index', ['AuthMiddleware']);
$router->get('/invoices/create', 'InvoiceController@create', ['AuthMiddleware']);
$router->post('/invoices/store', 'InvoiceController@store', ['AuthMiddleware']);
$router->get('/invoices/{id}/json', 'InvoiceController@invoiceJson', ['AuthMiddleware']);
$router->get('/invoices/{id}/edit', 'InvoiceController@edit', ['AuthMiddleware']);
$router->post('/invoices/{id}/update', 'InvoiceController@update', ['AuthMiddleware']);
$router->post('/invoices/{id}/post', 'InvoiceController@post', ['AuthMiddleware']);
$router->post('/invoices/{id}/delete', 'InvoiceController@delete', ['AuthMiddleware']);
$router->get('/invoices/{id}', 'InvoiceController@show', ['AuthMiddleware']);

// Sales returns
$router->get('/sales-returns', 'SalesReturnController@index', ['AuthMiddleware']);
$router->get('/sales-returns/create', 'SalesReturnController@create', ['AuthMiddleware']);
$router->post('/sales-returns/store', 'SalesReturnController@store', ['AuthMiddleware']);
$router->get('/sales-returns/{id}/edit', 'SalesReturnController@edit', ['AuthMiddleware']);
$router->post('/sales-returns/{id}/update', 'SalesReturnController@update', ['AuthMiddleware']);
$router->post('/sales-returns/{id}/post', 'SalesReturnController@post', ['AuthMiddleware']);
$router->post('/sales-returns/{id}/delete', 'SalesReturnController@delete', ['AuthMiddleware']);
$router->get('/sales-returns/{id}', 'SalesReturnController@show', ['AuthMiddleware']);

// Delivery orders
$router->get('/delivery-orders', 'DeliveryOrderController@index', ['AuthMiddleware']);
$router->get('/delivery-orders/create', 'DeliveryOrderController@create', ['AuthMiddleware']);
$router->post('/delivery-orders/store', 'DeliveryOrderController@store', ['AuthMiddleware']);
$router->get('/delivery-orders/invoice/{id}/json', 'DeliveryOrderController@invoiceJson', ['AuthMiddleware']);
$router->get('/delivery-orders/{id}/edit', 'DeliveryOrderController@edit', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/update', 'DeliveryOrderController@update', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/assign', 'DeliveryOrderController@assign', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/dispatch', 'DeliveryOrderController@dispatch', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/deliver', 'DeliveryOrderController@deliver', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/cancel', 'DeliveryOrderController@cancel', ['AuthMiddleware']);
$router->post('/delivery-orders/{id}/delete', 'DeliveryOrderController@delete', ['AuthMiddleware']);
$router->get('/delivery-orders/{id}', 'DeliveryOrderController@show', ['AuthMiddleware']);

// Customer payments
$router->get('/payments', 'CustomerPaymentController@index', ['AuthMiddleware']);
$router->get('/payments/create', 'CustomerPaymentController@create', ['AuthMiddleware']);
$router->post('/payments/store', 'CustomerPaymentController@store', ['AuthMiddleware']);
$router->get('/payments/customer/{customerId}/open-invoices', 'CustomerPaymentController@openInvoicesJson', ['AuthMiddleware']);
$router->get('/payments/{id}', 'CustomerPaymentController@show', ['AuthMiddleware']);

// Expenses
$router->get('/expenses', 'ExpenseController@index', ['AuthMiddleware']);
$router->get('/expenses/create', 'ExpenseController@create', ['AuthMiddleware']);
$router->post('/expenses/store', 'ExpenseController@store', ['AuthMiddleware']);
$router->get('/expenses/{id}/edit', 'ExpenseController@edit', ['AuthMiddleware']);
$router->post('/expenses/{id}/update', 'ExpenseController@update', ['AuthMiddleware']);
$router->post('/expenses/{id}/approve', 'ExpenseController@approve', ['AuthMiddleware']);
$router->post('/expenses/{id}/pay', 'ExpenseController@pay', ['AuthMiddleware']);
$router->post('/expenses/{id}/cancel', 'ExpenseController@cancel', ['AuthMiddleware']);
$router->post('/expenses/{id}/delete', 'ExpenseController@delete', ['AuthMiddleware']);
$router->get('/expenses/{id}', 'ExpenseController@show', ['AuthMiddleware']);

// Reports
$router->get('/reports', 'ReportController@index', ['AuthMiddleware']);
$router->get('/reports/sales', 'ReportController@sales', ['AuthMiddleware']);
$router->get('/reports/inventory', 'ReportController@inventory', ['AuthMiddleware']);
$router->get('/reports/production', 'ReportController@production', ['AuthMiddleware']);
$router->get('/reports/finance', 'ReportController@finance', ['AuthMiddleware']);

// Audit trail
$router->get('/audit', 'AuditController@index', ['AuthMiddleware']);
$router->get('/audit/{id}', 'AuditController@show', ['AuthMiddleware']);

// Roles
$router->get('/roles', 'RoleController@index', ['AuthMiddleware']);
$router->get('/roles/create', 'RoleController@create', ['AuthMiddleware']);
$router->post('/roles/store', 'RoleController@store', ['AuthMiddleware']);
$router->get('/roles/{id}/edit', 'RoleController@edit', ['AuthMiddleware']);
$router->post('/roles/{id}/update', 'RoleController@update', ['AuthMiddleware']);
$router->post('/roles/{id}/delete', 'RoleController@delete', ['AuthMiddleware']);

return $router;
