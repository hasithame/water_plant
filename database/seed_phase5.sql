-- Phase 5: Sample production plan & order (requires BOM on products from seed_masters)
USE water_bottle_erp;

INSERT INTO production_plans (plan_number, plan_date, period_start, period_end, status, notes, created_by)
VALUES ('PP-2026-00001', CURDATE(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'approved', 'Monthly production plan', 1);

SET @plan_id = LAST_INSERT_ID();

INSERT INTO production_plan_items (production_plan_id, product_id, planned_qty)
SELECT @plan_id, id, 500 FROM products WHERE sku = 'WB-500-12' LIMIT 1;

INSERT INTO production_orders (order_number, production_plan_id, product_id, warehouse_id, raw_warehouse_id, planned_qty, status, created_by)
SELECT 'PRO-2026-00001', @plan_id, p.id, wf.id, wr.id, 200, 'scheduled', 1
FROM products p, warehouses wf, warehouses wr
WHERE p.sku = 'WB-500-12' AND wf.code = 'WH-FG' AND wr.code = 'WH-RM'
LIMIT 1;
