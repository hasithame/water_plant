# Water Bottle Manufacturing ERP — System Architecture

## Technology Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8.1+ (strict types, PDO) |
| Database | MySQL 8+ (InnoDB, utf8mb4) |
| Frontend | Bootstrap 5, jQuery 3, AJAX |
| Pattern | MVC (custom lightweight framework) |
| Server | Apache (XAMPP) with mod_rewrite |

## High-Level Architecture

```
┌──────────────────────────────────────────────────────────────┐
│                     Browser (Bootstrap 5 UI)                  │
│              jQuery AJAX ──► JSON/HTML partial responses      │
└─────────────────────────────┬────────────────────────────────┘
                              │
┌─────────────────────────────▼────────────────────────────────┐
│                    public/index.php (Front Controller)        │
│                         Router → Middleware                   │
└─────────────────────────────┬────────────────────────────────┘
                              │
┌─────────────────────────────▼────────────────────────────────┐
│                      Controllers (HTTP)                       │
│   Auth │ Dashboard │ Users │ Products │ ... (per module)     │
└─────────────────────────────┬────────────────────────────────┘
                              │
┌─────────────────────────────▼────────────────────────────────┐
│              Services (Business Logic & Transactions)          │
│   InventoryService │ ProductionService │ InvoiceService ...   │
└─────────────────────────────┬────────────────────────────────┘
                              │
┌─────────────────────────────▼────────────────────────────────┐
│                    Models (Data Access / PDO)                 │
└─────────────────────────────┬────────────────────────────────┘
                              │
┌─────────────────────────────▼────────────────────────────────┐
│                         MySQL 8+                              │
└──────────────────────────────────────────────────────────────┘
```

## Folder Structure

```
water_app/
├── app/
│   ├── config/           # app.php, database.php
│   ├── controllers/      # HTTP controllers
│   ├── core/             # Router, Controller, Model, Database, Auth
│   ├── helpers/          # functions.php, flash, validation
│   ├── middleware/       # AuthMiddleware, PermissionMiddleware
│   ├── models/           # UserModel, RoleModel, AuditModel...
│   ├── services/         # InventoryService (Phase 2+)
│   └── views/
│       ├── layouts/      # admin.php, auth.php
│       ├── auth/
│       ├── dashboard/
│       ├── users/
│       └── partials/
├── database/
│   ├── schema.sql
│   └── seeds.sql
├── docs/
├── public/
│   ├── index.php         # Entry point
│   ├── .htaccess
│   └── assets/
│       ├── css/admin.css
│       └── js/app.js
├── routes/
│   └── web.php
└── storage/
    └── logs/
```

## Request Lifecycle

1. Request hits `public/index.php`.
2. Bootstrap loads config, session, helpers, autoloader.
3. Router matches URI to `Controller@method`.
4. Middleware stack: `AuthMiddleware` → `PermissionMiddleware` (if required).
5. Controller validates input, calls Model/Service.
6. Service wraps DB transactions for stock/payment side effects.
7. `AuditService::log()` records changes.
8. View rendered or JSON returned for AJAX.

## Security

- Password hashing: `password_hash()` / `PASSWORD_BCRYPT`.
- CSRF tokens on all POST forms.
- Prepared statements (PDO) — no raw SQL concatenation.
- Role-based permissions checked per route/action.
- Session regeneration on login.
- Soft delete on users; login blocked for inactive/locked.

## Module Rollout Plan

| Phase | Module | Status |
|-------|--------|--------|
| 1 | DB, Auth, Dashboard shell | Complete |
| 2 | Product & Raw Material Masters + BOM | Complete |
| 3 | Supplier, Customer, Warehouse, Route, Vehicle | **Complete** |
| 4 | User & Role Management UI | Complete (Phase 1) |
| 5 | Purchasing & GRN | Complete |
| 6 | Production (Plan, Order, Batch) | **Complete** |
| 7 | Inventory & Stock Transactions | **Complete** |
| 8 | Sales, Invoices, Returns | **Complete** |
| 9 | Distribution & Delivery | **Complete** |
| 10 | Payments & Expenses | **Complete** |
| 11 | Reports & Audit UI | **Complete** |

## UI Theme

Navy blue enterprise admin theme (`#0a1628`, `#1e3a5f`, `#2563eb` accents) with:

- Collapsible sidebar with module groups matching requirements menu
- KPI cards on dashboard
- Data tables with search, filters, pagination (reusable component)
- Toast notifications for AJAX operations
