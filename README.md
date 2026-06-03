# Water Bottle Manufacturing ERP

Enterprise-grade ERP for water bottle manufacturing built with PHP 8+, MySQL 8+, Bootstrap 5, jQuery, and MVC architecture.

## Phase 1 (Complete)

- Database schema (40+ tables, 3NF normalized)
- ER diagram documentation
- MVC project structure
- Authentication & role-based permissions
- User management (CRUD, search, filters, pagination, audit)
- Navy blue admin dashboard UI

## Phase 2 (Complete)

- Product Management (CRUD, categories, search, filters, pagination, audit)
- Raw Material Management (CRUD, categories, search, filters, pagination, audit)
- Bill of Materials (BOM) per product with wastage %
- Sample master data: `database/seed_masters.sql`

## Phase 3 (Complete)

- Supplier Management
- Customer Management (linked to routes, outstanding balance display)
- Warehouse Management (types: raw / finished / mixed, manager assignment)
- Route Management (customer count per route)
- Vehicle Management (fleet status, route assignment, driver info)
- Sample data: `database/seed_phase3.sql`

## Phase 4 (Complete)

- Purchase Orders (draft → approve, line items, auto numbering)
- GRN (Goods Receipt Notes) with PO linkage
- **Automatic stock update** on GRN post (`inventory_balances` + `stock_transactions`)
- PO received quantity & status sync (partial/complete)
- Sample PO: `database/seed_phase4.sql`

## Phase 5 (Complete)

- Production Plans (multi-product, approve)
- Production Orders (raw + finished warehouses, schedule)
- Batch Production with BOM-based material consumption
- **Complete batch** → raw stock OUT + finished goods IN
- Sample data: `database/seed_phase5.sql` + `database/phase5_alter.sql`

## Phase 7 (Complete)

- **Stock Overview** — all balances, raw materials, finished goods tabs
- **Stock Transactions** — full movement ledger (GRN, production, transfers, adjustments)
- **Manual adjustment** (stock in/out) and **warehouse transfer**
- Dashboard **low stock** count from reorder levels

## Phase 8 (Complete)

- **Sales Orders** — draft → confirm
- **Invoices** — from SO or standalone; **post** deducts FG stock and updates customer receivable
- **Sales Returns** — against posted invoices; **post** restores stock and reduces balance
- Sample order: `database/seed_phase8.sql`

## Phase 9 (Complete)

- **Delivery Orders** linked to posted invoices
- Workflow: pending → assign (route + vehicle) → in transit → delivered
- Vehicle status toggles on assign/complete/cancel
- Sample: `database/seed_phase9.sql` (after a posted invoice exists)

## Phase 10 (Complete)

- **Customer Payments** with invoice allocations (updates invoice balance & customer outstanding)
- **Expenses** — draft → approve → paid workflow by category

## Phase 11 (Complete)

- **Reports hub** — Sales, Inventory Valuation, Production, Finance (date filters)
- **Audit Trail** — searchable activity log with JSON change detail

## Roles & Permissions UI

- **Roles** (`/roles`) — create custom roles, edit permission matrix by module
- System roles: name/slug locked; permissions and description editable
- Custom roles: full edit; delete only when no users assigned
- Requires `roles.manage` (Super Admin has all permissions)

## Requirements

- PHP 8.1+
- MySQL 8+
- Apache with `mod_rewrite` (XAMPP)

## Installation

1. Import database:

```bash
cd c:\xampp\htdocs\water_app
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seeds.sql
mysql -u root -p < database/seed_masters.sql
mysql -u root -p < database/seed_phase3.sql
mysql -u root -p < database/seed_phase4.sql
mysql -u root -p < database/phase5_alter.sql
mysql -u root -p < database/seed_phase5.sql
mysql -u root -p < database/seed_phase8.sql
mysql -u root -p < database/seed_phase9.sql
```

2. Configure database in `app/config/database.php` if needed.

3. Ensure Apache `mod_rewrite` is enabled.

4. Open: **http://localhost/water_app/public/**

### Default Login

| Field | Value |
|-------|-------|
| Email | admin@watererp.local |
| Password | Admin@123 |

## Project Structure

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)

## Documentation

- [Database Design](docs/DATABASE_DESIGN.md)
- [ER Diagram](docs/ER_DIAGRAM.md)
- [Architecture](docs/ARCHITECTURE.md)

## Module Rollout

Approve Phase 1, then proceed module-by-module:

1. Product & Raw Material Management
2. Supplier, Customer, Warehouse, Route, Vehicle
3. Purchasing & GRN
4. Production (Plan, Order, Batch)
5. Inventory
6. Sales & Invoicing
7. Distribution
8. Payments & Expenses
9. Reports
"# water_plant" 
