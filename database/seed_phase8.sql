-- Phase 8: Sample confirmed sales order (requires FG stock for invoicing)
USE water_bottle_erp;

INSERT INTO sales_orders (order_number, customer_id, warehouse_id, order_date, delivery_date,
    subtotal, tax_amount, discount_amount, total_amount, status, notes, created_by)
SELECT 'SO-2026-00001', c.id, w.id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY),
    45000, 0, 0, 45000, 'confirmed', 'Sample order for City Mart', 1
FROM customers c, warehouses w
WHERE c.code = 'CUS-001' AND w.code = 'WH-FG'
LIMIT 1;

SET @so_id = LAST_INSERT_ID();

INSERT INTO sales_order_items (sales_order_id, product_id, quantity, unit_price, discount_percent, line_total)
SELECT @so_id, p.id, 100, p.selling_price, 0, 100 * p.selling_price
FROM products p WHERE p.sku = 'WB-500-12' LIMIT 1;
