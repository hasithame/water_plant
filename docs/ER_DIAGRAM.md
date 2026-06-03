# Entity-Relationship Diagram

## Mermaid ER Diagram

```mermaid
erDiagram
    roles ||--o{ users : assigns
    roles ||--o{ role_permissions : has
    permissions ||--o{ role_permissions : granted
    users ||--o{ audit_logs : performs

    product_categories ||--o{ products : contains
    units ||--o{ products : measures
    units ||--o{ raw_materials : measures
    products ||--o{ bill_of_materials : requires
    raw_materials ||--o{ bill_of_materials : used_in

    suppliers ||--o{ purchase_orders : receives
    warehouses ||--o{ purchase_orders : delivers_to
    purchase_orders ||--o{ purchase_order_items : contains
    raw_materials ||--o{ purchase_order_items : ordered
    purchase_orders ||--o{ grn : fulfilled_by
    grn ||--o{ grn_items : contains
    grn ||--o| stock_transactions : posts

    production_plans ||--o{ production_plan_items : plans
    products ||--o{ production_plan_items : target
    production_plans ||--o{ production_orders : generates
    production_orders ||--o{ production_batches : runs
    production_batches ||--o{ batch_material_consumption : consumes
    production_batches ||--o| stock_transactions : issue_receipt

    customers ||--o{ sales_orders : places
    sales_orders ||--o{ sales_order_items : contains
    sales_orders ||--o{ invoices : billed_as
    invoices ||--o{ invoice_items : contains
    invoices ||--o{ delivery_orders : shipped_via
    invoices ||--o{ sales_returns : returned_from
    invoices ||--o{ payment_invoice_allocations : paid_by

    customer_payments ||--o{ payment_invoice_allocations : allocates
    routes ||--o{ customers : serves
    routes ||--o{ vehicles : assigned
    vehicles ||--o{ delivery_orders : delivers

    warehouses ||--o{ inventory_balances : holds
    warehouses ||--o{ stock_transactions : records
    stock_transactions ||--o{ stock_transaction_lines : details

    expense_categories ||--o{ expenses : categorizes
```

## Relationship Summary

### One-to-Many (1:N)

| Parent | Child | FK Column |
|--------|-------|-----------|
| roles | users | users.role_id |
| users | audit_logs | audit_logs.user_id |
| suppliers | purchase_orders | supplier_id |
| purchase_orders | purchase_order_items | purchase_order_id |
| purchase_orders | grn | purchase_order_id |
| grn | grn_items | grn_id |
| production_orders | production_batches | production_order_id |
| production_batches | batch_material_consumption | batch_id |
| customers | sales_orders | customer_id |
| sales_orders | invoices | sales_order_id |
| invoices | delivery_orders | invoice_id |
| invoices | invoice_items | invoice_id |
| customer_payments | payment_invoice_allocations | customer_payment_id |

### Many-to-Many (M:N)

| Entity A | Entity B | Junction Table |
|----------|----------|----------------|
| roles | permissions | role_permissions |
| customer_payments | invoices | payment_invoice_allocations |
| products | raw_materials | bill_of_materials |

### Critical Business Links

```
GRN ──posts──► stock_transactions ──updates──► inventory_balances (raw_material)
Batch ──consumes──► batch_material_consumption ──issues──► stock (raw OUT, product IN)
Invoice ──posts──► stock_transactions (product OUT)
Delivery Order ──requires──► Invoice (invoice_id NOT NULL)
Payment ──allocates──► Invoice ──updates──► customer.outstanding_balance
```

## Cardinality Notes

- One **invoice** may have zero or one active **delivery order** per shipment wave (extensible to multiple deliveries via partial qty).
- One **sales order** may spawn multiple **invoices** (partial invoicing tracked via `sales_order_items.invoiced_qty`).
- One **purchase order** may have multiple **GRNs** (partial receipt via `purchase_order_items.received_qty`).
- **inventory_balances** row exists per (warehouse, item_type, item_id) combination.

## ASCII Overview

```
┌─────────────┐     ┌──────────────┐     ┌─────────────────┐
│  SUPPLIER   │────►│ PURCHASE PO  │────►│      GRN        │
└─────────────┘     └──────────────┘     └────────┬────────┘
                                                    │
                                                    ▼
┌─────────────┐     ┌──────────────┐     ┌─────────────────┐
│ RAW MATERIAL│◄────│   BATCH/BOM  │◄────│ PRODUCTION ORDER│
└──────┬──────┘     └──────────────┘     └─────────────────┘
       │                    │
       │                    ▼
       │            ┌─────────────────┐
       └───────────►│ INVENTORY       │◄────┐
                    │ (warehouse)     │     │
                    └────────┬────────┘     │
                             │              │
                             ▼              │
                    ┌─────────────────┐     │
                    │    PRODUCT      │─────┘
                    └────────┬────────┘
                             │
       ┌─────────────────────┼─────────────────────┐
       ▼                     ▼                     ▼
┌─────────────┐     ┌──────────────┐     ┌─────────────────┐
│ SALES ORDER │────►│   INVOICE    │────►│ DELIVERY ORDER  │
└─────────────┘     └──────┬───────┘     └─────────────────┘
                           │
                           ▼
                    ┌─────────────────┐
                    │    PAYMENT      │
                    └─────────────────┘
```
