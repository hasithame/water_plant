-- Water Bottle ERP - Initial Seed Data
USE water_bottle_erp;

INSERT INTO units (code, name) VALUES
('PCS', 'Pieces'),
('LTR', 'Liters'),
('KG', 'Kilograms'),
('BOX', 'Boxes'),
('PAL', 'Pallets');

INSERT INTO roles (name, slug, description, is_system) VALUES
('Super Administrator', 'super_admin', 'Full system access', 1),
('Administrator', 'admin', 'Administrative access', 1),
('Production Manager', 'production_manager', 'Production module access', 1),
('Warehouse Manager', 'warehouse_manager', 'Inventory and warehouse access', 1),
('Sales Manager', 'sales_manager', 'Sales and distribution access', 1),
('Accountant', 'accountant', 'Finance and reports access', 1),
('Data Entry', 'data_entry', 'Limited CRUD access', 1);

INSERT INTO permissions (module, action, slug, description) VALUES
-- Dashboard
('dashboard', 'view', 'dashboard.view', 'View dashboard'),
-- Users & Roles
('users', 'view', 'users.view', 'View users'),
('users', 'create', 'users.create', 'Create users'),
('users', 'edit', 'users.edit', 'Edit users'),
('users', 'delete', 'users.delete', 'Delete users'),
('roles', 'view', 'roles.view', 'View roles'),
('roles', 'manage', 'roles.manage', 'Manage roles and permissions'),
('audit', 'view', 'audit.view', 'View audit trail'),
-- Masters
('products', 'view', 'products.view', 'View products'),
('products', 'manage', 'products.manage', 'Manage products'),
('raw_materials', 'view', 'raw_materials.view', 'View raw materials'),
('raw_materials', 'manage', 'raw_materials.manage', 'Manage raw materials'),
('suppliers', 'view', 'suppliers.view', 'View suppliers'),
('suppliers', 'manage', 'suppliers.manage', 'Manage suppliers'),
('customers', 'view', 'customers.view', 'View customers'),
('customers', 'manage', 'customers.manage', 'Manage customers'),
('warehouses', 'view', 'warehouses.view', 'View warehouses'),
('warehouses', 'manage', 'warehouses.manage', 'Manage warehouses'),
('routes', 'view', 'routes.view', 'View routes'),
('routes', 'manage', 'routes.manage', 'Manage routes'),
('vehicles', 'view', 'vehicles.view', 'View vehicles'),
('vehicles', 'manage', 'vehicles.manage', 'Manage vehicles'),
-- Purchasing
('purchase_orders', 'view', 'purchase_orders.view', 'View purchase orders'),
('purchase_orders', 'manage', 'purchase_orders.manage', 'Manage purchase orders'),
('grn', 'view', 'grn.view', 'View GRN'),
('grn', 'manage', 'grn.manage', 'Manage GRN'),
-- Production
('production_plans', 'view', 'production_plans.view', 'View production plans'),
('production_plans', 'manage', 'production_plans.manage', 'Manage production plans'),
('production_orders', 'view', 'production_orders.view', 'View production orders'),
('production_orders', 'manage', 'production_orders.manage', 'Manage production orders'),
('batches', 'view', 'batches.view', 'View batches'),
('batches', 'manage', 'batches.manage', 'Manage batches'),
-- Inventory
('inventory', 'view', 'inventory.view', 'View inventory'),
('inventory', 'manage', 'inventory.manage', 'Manage stock adjustments'),
('stock_transactions', 'view', 'stock_transactions.view', 'View stock transactions'),
-- Sales
('sales_orders', 'view', 'sales_orders.view', 'View sales orders'),
('sales_orders', 'manage', 'sales_orders.manage', 'Manage sales orders'),
('invoices', 'view', 'invoices.view', 'View invoices'),
('invoices', 'manage', 'invoices.manage', 'Manage invoices'),
('sales_returns', 'view', 'sales_returns.view', 'View sales returns'),
('sales_returns', 'manage', 'sales_returns.manage', 'Manage sales returns'),
-- Distribution
('delivery_orders', 'view', 'delivery_orders.view', 'View delivery orders'),
('delivery_orders', 'manage', 'delivery_orders.manage', 'Manage delivery orders'),
-- Finance
('payments', 'view', 'payments.view', 'View customer payments'),
('payments', 'manage', 'payments.manage', 'Manage customer payments'),
('expenses', 'view', 'expenses.view', 'View expenses'),
('expenses', 'manage', 'expenses.manage', 'Manage expenses'),
-- Reports
('reports', 'view', 'reports.view', 'View reports');

-- Super Admin gets all permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Admin gets all except role management
INSERT INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE slug != 'roles.manage';

-- Default admin user (password: Admin@123)
INSERT INTO users (role_id, employee_code, full_name, email, phone, password_hash, status) VALUES
(1, 'EMP001', 'System Administrator', 'admin@watererp.local', '0770000000',
 '$2y$10$dy.UV2JEEF31vVg3Q350meBvExDzXZpz8jVCLdnojgx/.SjLbmWc6', 'active');

INSERT INTO document_sequences (doc_type, prefix, current_year, last_number) VALUES
('purchase_order', 'PO', YEAR(CURDATE()), 0),
('grn', 'GRN', YEAR(CURDATE()), 0),
('production_plan', 'PP', YEAR(CURDATE()), 0),
('production_order', 'PRO', YEAR(CURDATE()), 0),
('batch', 'BAT', YEAR(CURDATE()), 0),
('sales_order', 'SO', YEAR(CURDATE()), 0),
('invoice', 'INV', YEAR(CURDATE()), 0),
('delivery', 'DEL', YEAR(CURDATE()), 0),
('payment', 'PAY', YEAR(CURDATE()), 0),
('expense', 'EXP', YEAR(CURDATE()), 0),
('stock_transaction', 'STK', YEAR(CURDATE()), 0),
('sales_return', 'SR', YEAR(CURDATE()), 0);

INSERT INTO warehouses (code, name, type, is_active) VALUES
('WH-RM', 'Raw Material Store', 'raw', 1),
('WH-FG', 'Finished Goods Warehouse', 'finished', 1);

INSERT INTO expense_categories (code, name) VALUES
('UTIL', 'Utilities'),
('MAINT', 'Maintenance'),
('TRANS', 'Transport'),
('OFF', 'Office Supplies'),
('LAB', 'Labour'),
('MISC', 'Miscellaneous');
