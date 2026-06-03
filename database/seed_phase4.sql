-- Phase 4: Sample Purchase Order (run after masters & phase 3)
USE water_bottle_erp;

INSERT INTO purchase_orders (po_number, supplier_id, warehouse_id, order_date, expected_date, subtotal, tax_amount, discount_amount, total_amount, status, notes, approved_by, approved_at, created_by)
SELECT 'PO-2026-00001', s.id, w.id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY),
       12500.00, 0, 0, 12500.00, 'approved', 'Sample approved PO for testing GRN', 1, NOW(), 1
FROM suppliers s, warehouses w
WHERE s.code = 'SUP-001' AND w.code = 'WH-RM'
LIMIT 1;

SET @po_id = LAST_INSERT_ID();

INSERT INTO purchase_order_items (purchase_order_id, raw_material_id, quantity, received_qty, unit_price, line_total)
SELECT @po_id, rm.id, 1000, 0, rm.cost_price, 1000 * rm.cost_price
FROM raw_materials rm WHERE rm.code = 'PF-500';

INSERT INTO purchase_order_items (purchase_order_id, raw_material_id, quantity, received_qty, unit_price, line_total)
SELECT @po_id, rm.id, 2000, 0, rm.cost_price, 2000 * rm.cost_price
FROM raw_materials rm WHERE rm.code = 'CAP-28';

UPDATE document_sequences SET last_number = GREATEST(last_number, 1) WHERE doc_type = 'purchase_order' AND current_year = YEAR(CURDATE());
