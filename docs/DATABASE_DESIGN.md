# Water Bottle Manufacturing ERP — Database Design

## Overview

The schema is normalized to **Third Normal Form (3NF)**:

- All tables have surrogate primary keys (`id`).
- No repeating groups; line items live in child tables.
- Non-key attributes depend only on the primary key.
- Transitive dependencies removed (e.g. customer route stored once on `customers`, not duplicated on every order).

**Engine:** InnoDB | **Charset:** utf8mb4_unicode_ci | **MySQL:** 8+

## Entity Groups

### 1. Administration (5 tables)

| Table | Purpose |
|-------|---------|
| `roles` | Role definitions |
| `permissions` | Granular module/action permissions |
| `role_permissions` | M:N role ↔ permission |
| `users` | System users linked to one role |
| `audit_logs` | Immutable activity trail (JSON old/new values) |

### 2. Master Data (11 tables)

| Table | Purpose |
|-------|---------|
| `units` | UOM lookup |
| `product_categories`, `products` | Finished goods (water bottles) |
| `raw_material_categories`, `raw_materials` | Inputs (preforms, caps, labels, water treatment chemicals) |
| `bill_of_materials` | Product ↔ raw material quantities + wastage % |
| `suppliers`, `customers` | Trading partners |
| `routes`, `vehicles`, `warehouses` | Logistics & storage masters |

### 3. Inventory (3 tables)

| Table | Purpose |
|-------|---------|
| `inventory_balances` | Current stock per warehouse + item (polymorphic `item_type` + `item_id`) |
| `stock_transactions` | Header for every stock movement |
| `stock_transaction_lines` | Line-level in/out quantities and costs |

**Business rule:** All stock changes flow through `stock_transactions` → service layer updates `inventory_balances`.

### 4. Purchasing (4 tables)

`purchase_orders` → `purchase_order_items` → `grn` → `grn_items`

GRN posting creates `stock_transactions` (type `purchase_receipt`) and updates raw material balances.

### 5. Production (6 tables)

`production_plans` → `production_plan_items` → `production_orders` → `production_batches` → `batch_material_consumption`

Batch completion:

1. Issues raw materials (`production_issue`) via BOM/consumption lines.
2. Receives finished goods (`production_receipt`).

### 6. Sales (8 tables)

`sales_orders` → `sales_order_items` → `invoices` → `invoice_items`

Invoice posting reduces finished goods stock (`sales_issue`).

`sales_returns` → `sales_return_items` reverse stock (`sales_return`).

### 7. Distribution (2 tables)

`delivery_orders` → `delivery_order_items`

**FK:** `delivery_orders.invoice_id` → `invoices.id` (mandatory link).

### 8. Finance (4 tables)

`customer_payments` → `payment_invoice_allocations` → updates `invoices.paid_amount`, `balance_amount`, `customers.outstanding_balance`.

`expense_categories`, `expenses` for operational costs.

### 9. System (1 table)

`document_sequences` — atomic document numbering per type/year.

## Polymorphic Inventory Pattern

```
inventory_balances (warehouse_id, item_type, item_id) UNIQUE
item_type IN ('raw_material', 'product')
```

Avoids duplicate balance tables while keeping referential clarity in transaction lines.

## Key Indexes

- Unique document numbers: `po_number`, `grn_number`, `invoice_number`, etc.
- Foreign keys on all relationships.
- Composite: `inventory_balances (warehouse_id, item_type, item_id)`.
- Audit: `(module, action)`, `(record_type, record_id)`, `created_at`.
- Status columns indexed for list/filter screens.

## Automated Stock Rules (implemented in services)

| Event | Transaction Type | Direction |
|-------|------------------|-----------|
| GRN posted | `purchase_receipt` | Raw IN |
| Batch completed | `production_issue` / `production_receipt` | Raw OUT / Product IN |
| Invoice posted | `sales_issue` | Product OUT |
| Sales return posted | `sales_return` | Product IN |

## Installation

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seeds.sql
```

Default login: `admin@watererp.local` / `Admin@123`
