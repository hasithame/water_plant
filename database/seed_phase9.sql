-- Phase 9: Sample delivery (requires posted invoice — create/post invoice first, or use below after manual post)
USE water_bottle_erp;

-- Example: if invoice INV-2026-00001 exists and is posted
INSERT INTO delivery_orders (delivery_number, invoice_id, customer_id, route_id, vehicle_id, warehouse_id,
    scheduled_date, status, driver_notes, created_by)
SELECT 'DEL-2026-00001', i.id, i.customer_id, c.route_id, v.id, i.warehouse_id,
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'pending', 'Deliver before 10 AM', 1
FROM invoices i
INNER JOIN customers c ON c.id = i.customer_id
CROSS JOIN vehicles v
WHERE i.status IN ('posted','partial_paid','paid')
  AND NOT EXISTS (SELECT 1 FROM delivery_orders d WHERE d.invoice_id = i.id AND d.status NOT IN ('delivered','cancelled'))
ORDER BY i.id DESC
LIMIT 1;

SET @del_id = LAST_INSERT_ID();

INSERT INTO delivery_order_items (delivery_order_id, product_id, quantity, delivered_qty)
SELECT @del_id, ii.product_id, ii.quantity, 0
FROM invoice_items ii
INNER JOIN delivery_orders d ON d.id = @del_id
WHERE ii.invoice_id = d.invoice_id;
