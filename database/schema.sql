-- =============================================================================
-- Water Bottle Manufacturing ERP - Database Schema (MySQL 8+)
-- Normalized to 3NF | InnoDB | utf8mb4_unicode_ci
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS water_bottle_erp
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE water_bottle_erp;

-- -----------------------------------------------------------------------------
-- Administration & Security
-- -----------------------------------------------------------------------------

CREATE TABLE roles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(50) NOT NULL,
    slug            VARCHAR(50) NOT NULL,
    description     VARCHAR(255) NULL,
    is_system       TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_roles_slug (slug),
    UNIQUE KEY uk_roles_name (name)
) ENGINE=InnoDB;

CREATE TABLE permissions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module          VARCHAR(50) NOT NULL,
    action          VARCHAR(50) NOT NULL,
    slug            VARCHAR(100) NOT NULL,
    description     VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_permissions_slug (slug),
    KEY idx_permissions_module (module)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    role_id         INT UNSIGNED NOT NULL,
    permission_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id         INT UNSIGNED NOT NULL,
    employee_code   VARCHAR(20) NULL,
    full_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(120) NOT NULL,
    phone           VARCHAR(20) NULL,
    password_hash   VARCHAR(255) NOT NULL,
    avatar          VARCHAR(255) NULL,
    status          ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
    last_login_at   DATETIME NULL,
    last_login_ip   VARCHAR(45) NULL,
    password_changed_at DATETIME NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    UNIQUE KEY uk_users_email (email),
    KEY idx_users_role (role_id),
    KEY idx_users_status (status),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NULL,
    module          VARCHAR(50) NOT NULL,
    action          VARCHAR(50) NOT NULL,
    record_type     VARCHAR(50) NULL,
    record_id       INT UNSIGNED NULL,
    old_values      JSON NULL,
    new_values      JSON NULL,
    ip_address      VARCHAR(45) NULL,
    user_agent      VARCHAR(500) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_user (user_id),
    KEY idx_audit_module (module, action),
    KEY idx_audit_record (record_type, record_id),
    KEY idx_audit_created (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE document_sequences (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doc_type        VARCHAR(30) NOT NULL,
    prefix          VARCHAR(10) NOT NULL,
    current_year    SMALLINT UNSIGNED NOT NULL,
    last_number     INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uk_doc_seq (doc_type, prefix, current_year)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Master Data
-- -----------------------------------------------------------------------------

CREATE TABLE units (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(10) NOT NULL,
    name            VARCHAR(50) NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_units_code (code)
) ENGINE=InnoDB;

CREATE TABLE product_categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80) NOT NULL,
    description     VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     INT UNSIGNED NULL,
    sku             VARCHAR(30) NOT NULL,
    name            VARCHAR(120) NOT NULL,
    description     TEXT NULL,
    unit_id         INT UNSIGNED NOT NULL,
    bottle_size_ml  INT UNSIGNED NULL,
    pack_size       INT UNSIGNED NOT NULL DEFAULT 1,
    cost_price      DECIMAL(15,4) NOT NULL DEFAULT 0,
    selling_price   DECIMAL(15,4) NOT NULL DEFAULT 0,
    reorder_level   DECIMAL(15,4) NOT NULL DEFAULT 0,
    barcode         VARCHAR(50) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    UNIQUE KEY uk_products_sku (sku),
    KEY idx_products_category (category_id),
    KEY idx_products_active (is_active),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_products_unit FOREIGN KEY (unit_id) REFERENCES units(id),
    CONSTRAINT fk_products_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE raw_material_categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80) NOT NULL,
    description     VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE raw_materials (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     INT UNSIGNED NULL,
    code            VARCHAR(30) NOT NULL,
    name            VARCHAR(120) NOT NULL,
    description     TEXT NULL,
    unit_id         INT UNSIGNED NOT NULL,
    cost_price      DECIMAL(15,4) NOT NULL DEFAULT 0,
    reorder_level   DECIMAL(15,4) NOT NULL DEFAULT 0,
    shelf_life_days INT UNSIGNED NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    UNIQUE KEY uk_raw_materials_code (code),
    KEY idx_raw_materials_category (category_id),
    CONSTRAINT fk_raw_materials_category FOREIGN KEY (category_id) REFERENCES raw_material_categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_raw_materials_unit FOREIGN KEY (unit_id) REFERENCES units(id),
    CONSTRAINT fk_raw_materials_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bill_of_materials (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id      INT UNSIGNED NOT NULL,
    raw_material_id INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    wastage_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_bom_product_material (product_id, raw_material_id),
    CONSTRAINT fk_bom_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_bom_raw_material FOREIGN KEY (raw_material_id) REFERENCES raw_materials(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL,
    name            VARCHAR(120) NOT NULL,
    contact_person  VARCHAR(80) NULL,
    email           VARCHAR(120) NULL,
    phone           VARCHAR(20) NULL,
    address         TEXT NULL,
    city            VARCHAR(60) NULL,
    tax_id          VARCHAR(30) NULL,
    payment_terms   VARCHAR(50) NULL,
    credit_limit    DECIMAL(15,2) NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    UNIQUE KEY uk_suppliers_code (code),
    CONSTRAINT fk_suppliers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL,
    name            VARCHAR(120) NOT NULL,
    contact_person  VARCHAR(80) NULL,
    email           VARCHAR(120) NULL,
    phone           VARCHAR(20) NULL,
    address         TEXT NULL,
    city            VARCHAR(60) NULL,
    route_id        INT UNSIGNED NULL,
    tax_id          VARCHAR(30) NULL,
    credit_limit    DECIMAL(15,2) NOT NULL DEFAULT 0,
    outstanding_balance DECIMAL(15,2) NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    UNIQUE KEY uk_customers_code (code),
    KEY idx_customers_route (route_id)
) ENGINE=InnoDB;

CREATE TABLE warehouses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL,
    name            VARCHAR(80) NOT NULL,
    type            ENUM('raw','finished','mixed') NOT NULL DEFAULT 'mixed',
    address         TEXT NULL,
    manager_id      INT UNSIGNED NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_warehouses_code (code),
    CONSTRAINT fk_warehouses_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE routes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL,
    name            VARCHAR(80) NOT NULL,
    description     VARCHAR(255) NULL,
    area            VARCHAR(100) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_routes_code (code)
) ENGINE=InnoDB;

ALTER TABLE customers
    ADD CONSTRAINT fk_customers_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL;

CREATE TABLE vehicles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_no VARCHAR(20) NOT NULL,
    make_model      VARCHAR(80) NULL,
    capacity_liters DECIMAL(12,2) NULL,
    driver_name     VARCHAR(80) NULL,
    driver_phone    VARCHAR(20) NULL,
    route_id        INT UNSIGNED NULL,
    status          ENUM('available','in_use','maintenance','inactive') NOT NULL DEFAULT 'available',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_vehicles_reg (registration_no),
    KEY idx_vehicles_route (route_id),
    CONSTRAINT fk_vehicles_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Inventory
-- -----------------------------------------------------------------------------

CREATE TABLE inventory_balances (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    warehouse_id    INT UNSIGNED NOT NULL,
    item_type       ENUM('raw_material','product') NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    quantity_on_hand DECIMAL(15,4) NOT NULL DEFAULT 0,
    reserved_qty    DECIMAL(15,4) NOT NULL DEFAULT 0,
    avg_cost        DECIMAL(15,4) NOT NULL DEFAULT 0,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_inventory_balance (warehouse_id, item_type, item_id),
    KEY idx_inventory_item (item_type, item_id),
    CONSTRAINT fk_inventory_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB;

CREATE TABLE stock_transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_no  VARCHAR(30) NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    transaction_type ENUM(
        'purchase_receipt','production_issue','production_receipt',
        'sales_issue','sales_return','transfer_in','transfer_out',
        'adjustment_in','adjustment_out','opening_balance'
    ) NOT NULL,
    reference_type  VARCHAR(40) NULL,
    reference_id    INT UNSIGNED NULL,
    transaction_date DATE NOT NULL,
    notes           TEXT NULL,
    status          ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'posted',
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_stock_txn_no (transaction_no),
    KEY idx_stock_txn_date (transaction_date),
    KEY idx_stock_txn_ref (reference_type, reference_id),
    CONSTRAINT fk_stock_txn_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_stock_txn_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE stock_transaction_lines (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id  INT UNSIGNED NOT NULL,
    item_type       ENUM('raw_material','product') NOT NULL,
    item_id         INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    unit_cost       DECIMAL(15,4) NOT NULL DEFAULT 0,
    direction       ENUM('in','out') NOT NULL,
    KEY idx_stl_transaction (transaction_id),
    KEY idx_stl_item (item_type, item_id),
    CONSTRAINT fk_stl_transaction FOREIGN KEY (transaction_id) REFERENCES stock_transactions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Purchasing
-- -----------------------------------------------------------------------------

CREATE TABLE purchase_orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    po_number       VARCHAR(30) NOT NULL,
    supplier_id     INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    order_date      DATE NOT NULL,
    expected_date   DATE NULL,
    subtotal        DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(15,2) NOT NULL DEFAULT 0,
    status          ENUM('draft','approved','partial_received','received','cancelled') NOT NULL DEFAULT 'draft',
    notes           TEXT NULL,
    approved_by     INT UNSIGNED NULL,
    approved_at     DATETIME NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_po_number (po_number),
    KEY idx_po_supplier (supplier_id),
    KEY idx_po_status (status),
    CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    CONSTRAINT fk_po_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_po_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_po_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_order_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_order_id INT UNSIGNED NOT NULL,
    raw_material_id INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    received_qty    DECIMAL(15,4) NOT NULL DEFAULT 0,
    unit_price      DECIMAL(15,4) NOT NULL,
    line_total      DECIMAL(15,2) NOT NULL,
    KEY idx_poi_po (purchase_order_id),
    CONSTRAINT fk_poi_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_poi_raw_material FOREIGN KEY (raw_material_id) REFERENCES raw_materials(id)
) ENGINE=InnoDB;

CREATE TABLE grn (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grn_number      VARCHAR(30) NOT NULL,
    purchase_order_id INT UNSIGNED NULL,
    supplier_id     INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    grn_date        DATE NOT NULL,
    supplier_invoice VARCHAR(50) NULL,
    subtotal        DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(15,2) NOT NULL DEFAULT 0,
    status          ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
    stock_transaction_id INT UNSIGNED NULL,
    notes           TEXT NULL,
    received_by     INT UNSIGNED NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_grn_number (grn_number),
    KEY idx_grn_po (purchase_order_id),
    CONSTRAINT fk_grn_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_grn_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    CONSTRAINT fk_grn_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_grn_stock_txn FOREIGN KEY (stock_transaction_id) REFERENCES stock_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_grn_received_by FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_grn_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE grn_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grn_id          INT UNSIGNED NOT NULL,
    raw_material_id INT UNSIGNED NOT NULL,
    purchase_order_item_id INT UNSIGNED NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    unit_price      DECIMAL(15,4) NOT NULL,
    line_total      DECIMAL(15,2) NOT NULL,
    batch_no        VARCHAR(40) NULL,
    expiry_date     DATE NULL,
    KEY idx_grn_items_grn (grn_id),
    CONSTRAINT fk_grn_items_grn FOREIGN KEY (grn_id) REFERENCES grn(id) ON DELETE CASCADE,
    CONSTRAINT fk_grn_items_raw FOREIGN KEY (raw_material_id) REFERENCES raw_materials(id),
    CONSTRAINT fk_grn_items_poi FOREIGN KEY (purchase_order_item_id) REFERENCES purchase_order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Production
-- -----------------------------------------------------------------------------

CREATE TABLE production_plans (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_number     VARCHAR(30) NOT NULL,
    plan_date       DATE NOT NULL,
    period_start    DATE NOT NULL,
    period_end      DATE NOT NULL,
    status          ENUM('draft','approved','in_progress','completed','cancelled') NOT NULL DEFAULT 'draft',
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_plan_number (plan_number),
    CONSTRAINT fk_plan_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE production_plan_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    production_plan_id INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    planned_qty     DECIMAL(15,4) NOT NULL,
    produced_qty    DECIMAL(15,4) NOT NULL DEFAULT 0,
    KEY idx_ppi_plan (production_plan_id),
    CONSTRAINT fk_ppi_plan FOREIGN KEY (production_plan_id) REFERENCES production_plans(id) ON DELETE CASCADE,
    CONSTRAINT fk_ppi_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE production_orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number    VARCHAR(30) NOT NULL,
    production_plan_id INT UNSIGNED NULL,
    product_id      INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    raw_warehouse_id INT UNSIGNED NULL,
    planned_qty     DECIMAL(15,4) NOT NULL,
    produced_qty    DECIMAL(15,4) NOT NULL DEFAULT 0,
    start_date      DATE NULL,
    end_date        DATE NULL,
    status          ENUM('draft','scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'draft',
    priority        TINYINT UNSIGNED NOT NULL DEFAULT 5,
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_prod_order_number (order_number),
    KEY idx_prod_order_status (status),
    CONSTRAINT fk_prod_order_plan FOREIGN KEY (production_plan_id) REFERENCES production_plans(id) ON DELETE SET NULL,
    CONSTRAINT fk_prod_order_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_prod_order_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_prod_order_raw_wh FOREIGN KEY (raw_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL,
    CONSTRAINT fk_prod_order_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE production_batches (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_number    VARCHAR(30) NOT NULL,
    production_order_id INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    raw_warehouse_id INT UNSIGNED NULL,
    planned_qty     DECIMAL(15,4) NOT NULL,
    actual_qty      DECIMAL(15,4) NOT NULL DEFAULT 0,
    batch_date      DATE NOT NULL,
    expiry_date     DATE NULL,
    status          ENUM('draft','in_progress','completed','cancelled') NOT NULL DEFAULT 'draft',
    stock_issue_txn_id INT UNSIGNED NULL,
    stock_receipt_txn_id INT UNSIGNED NULL,
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_batch_number (batch_number),
    KEY idx_batch_order (production_order_id),
    CONSTRAINT fk_batch_order FOREIGN KEY (production_order_id) REFERENCES production_orders(id),
    CONSTRAINT fk_batch_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_batch_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_batch_raw_wh FOREIGN KEY (raw_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL,
    CONSTRAINT fk_batch_issue_txn FOREIGN KEY (stock_issue_txn_id) REFERENCES stock_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_batch_receipt_txn FOREIGN KEY (stock_receipt_txn_id) REFERENCES stock_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_batch_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE batch_material_consumption (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id        INT UNSIGNED NOT NULL,
    raw_material_id INT UNSIGNED NOT NULL,
    planned_qty     DECIMAL(15,4) NOT NULL,
    actual_qty      DECIMAL(15,4) NOT NULL,
    unit_cost       DECIMAL(15,4) NOT NULL DEFAULT 0,
    KEY idx_bmc_batch (batch_id),
    CONSTRAINT fk_bmc_batch FOREIGN KEY (batch_id) REFERENCES production_batches(id) ON DELETE CASCADE,
    CONSTRAINT fk_bmc_raw FOREIGN KEY (raw_material_id) REFERENCES raw_materials(id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Sales
-- -----------------------------------------------------------------------------

CREATE TABLE sales_orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number    VARCHAR(30) NOT NULL,
    customer_id     INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    order_date      DATE NOT NULL,
    delivery_date   DATE NULL,
    subtotal        DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(15,2) NOT NULL DEFAULT 0,
    status          ENUM('draft','confirmed','partial_invoiced','invoiced','cancelled') NOT NULL DEFAULT 'draft',
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_so_number (order_number),
    KEY idx_so_customer (customer_id),
    CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_so_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_so_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sales_order_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sales_order_id  INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    invoiced_qty    DECIMAL(15,4) NOT NULL DEFAULT 0,
    unit_price      DECIMAL(15,4) NOT NULL,
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
    line_total      DECIMAL(15,2) NOT NULL,
    KEY idx_soi_order (sales_order_id),
    CONSTRAINT fk_soi_order FOREIGN KEY (sales_order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_soi_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE invoices (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number  VARCHAR(30) NOT NULL,
    sales_order_id  INT UNSIGNED NULL,
    customer_id     INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    invoice_date    DATE NOT NULL,
    due_date        DATE NOT NULL,
    subtotal        DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(15,2) NOT NULL DEFAULT 0,
    paid_amount     DECIMAL(15,2) NOT NULL DEFAULT 0,
    balance_amount  DECIMAL(15,2) NOT NULL DEFAULT 0,
    status          ENUM('draft','posted','partial_paid','paid','cancelled') NOT NULL DEFAULT 'draft',
    stock_transaction_id INT UNSIGNED NULL,
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_invoice_number (invoice_number),
    KEY idx_invoice_customer (customer_id),
    KEY idx_invoice_status (status),
    CONSTRAINT fk_invoice_so FOREIGN KEY (sales_order_id) REFERENCES sales_orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_invoice_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_invoice_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_invoice_stock_txn FOREIGN KEY (stock_transaction_id) REFERENCES stock_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_invoice_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE invoice_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id      INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    sales_order_item_id INT UNSIGNED NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    unit_price      DECIMAL(15,4) NOT NULL,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    line_total      DECIMAL(15,2) NOT NULL,
    KEY idx_invoice_items_invoice (invoice_id),
    CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_items_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_invoice_items_soi FOREIGN KEY (sales_order_item_id) REFERENCES sales_order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sales_returns (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    return_number   VARCHAR(30) NOT NULL,
    invoice_id      INT UNSIGNED NOT NULL,
    customer_id     INT UNSIGNED NOT NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    return_date     DATE NOT NULL,
    total_amount    DECIMAL(15,2) NOT NULL DEFAULT 0,
    status          ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
    stock_transaction_id INT UNSIGNED NULL,
    reason          TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_return_number (return_number),
    CONSTRAINT fk_return_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
    CONSTRAINT fk_return_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_return_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_return_stock_txn FOREIGN KEY (stock_transaction_id) REFERENCES stock_transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_return_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sales_return_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sales_return_id INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    unit_price      DECIMAL(15,4) NOT NULL,
    line_total      DECIMAL(15,2) NOT NULL,
    KEY idx_sri_return (sales_return_id),
    CONSTRAINT fk_sri_return FOREIGN KEY (sales_return_id) REFERENCES sales_returns(id) ON DELETE CASCADE,
    CONSTRAINT fk_sri_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Distribution
-- -----------------------------------------------------------------------------

CREATE TABLE delivery_orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_number VARCHAR(30) NOT NULL,
    invoice_id      INT UNSIGNED NOT NULL,
    customer_id     INT UNSIGNED NOT NULL,
    route_id        INT UNSIGNED NULL,
    vehicle_id      INT UNSIGNED NULL,
    warehouse_id    INT UNSIGNED NOT NULL,
    scheduled_date  DATE NOT NULL,
    delivered_date  DATE NULL,
    status          ENUM('pending','assigned','in_transit','delivered','cancelled') NOT NULL DEFAULT 'pending',
    driver_notes    TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_delivery_number (delivery_number),
    KEY idx_delivery_invoice (invoice_id),
    CONSTRAINT fk_delivery_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
    CONSTRAINT fk_delivery_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_delivery_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL,
    CONSTRAINT fk_delivery_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    CONSTRAINT fk_delivery_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_delivery_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE delivery_order_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_order_id INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NOT NULL,
    quantity        DECIMAL(15,4) NOT NULL,
    delivered_qty   DECIMAL(15,4) NOT NULL DEFAULT 0,
    KEY idx_doi_delivery (delivery_order_id),
    CONSTRAINT fk_doi_delivery FOREIGN KEY (delivery_order_id) REFERENCES delivery_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_doi_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Finance
-- -----------------------------------------------------------------------------

CREATE TABLE customer_payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_number  VARCHAR(30) NOT NULL,
    customer_id     INT UNSIGNED NOT NULL,
    payment_date    DATE NOT NULL,
    amount          DECIMAL(15,2) NOT NULL,
    payment_method  ENUM('cash','cheque','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
    reference_no    VARCHAR(50) NULL,
    notes           TEXT NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_payment_number (payment_number),
    KEY idx_payment_customer (customer_id),
    CONSTRAINT fk_payment_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_payment_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payment_invoice_allocations (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_payment_id INT UNSIGNED NOT NULL,
    invoice_id      INT UNSIGNED NOT NULL,
    allocated_amount DECIMAL(15,2) NOT NULL,
    KEY idx_pia_payment (customer_payment_id),
    KEY idx_pia_invoice (invoice_id),
    CONSTRAINT fk_pia_payment FOREIGN KEY (customer_payment_id) REFERENCES customer_payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_pia_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB;

CREATE TABLE expense_categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80) NOT NULL,
    code            VARCHAR(20) NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uk_expense_cat_code (code)
) ENGINE=InnoDB;

CREATE TABLE expenses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_number  VARCHAR(30) NOT NULL,
    category_id     INT UNSIGNED NOT NULL,
    expense_date    DATE NOT NULL,
    amount          DECIMAL(15,2) NOT NULL,
    description     TEXT NULL,
    payment_method  ENUM('cash','cheque','bank_transfer','card') NOT NULL DEFAULT 'cash',
    reference_no    VARCHAR(50) NULL,
    approved_by     INT UNSIGNED NULL,
    status          ENUM('draft','approved','paid','cancelled') NOT NULL DEFAULT 'draft',
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_expense_number (expense_number),
    KEY idx_expense_category (category_id),
    CONSTRAINT fk_expense_category FOREIGN KEY (category_id) REFERENCES expense_categories(id),
    CONSTRAINT fk_expense_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_expense_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
