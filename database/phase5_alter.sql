-- Phase 5: Separate raw vs finished warehouses on production
USE water_bottle_erp;

ALTER TABLE production_orders
    ADD COLUMN raw_warehouse_id INT UNSIGNED NULL AFTER warehouse_id,
    ADD CONSTRAINT fk_prod_order_raw_wh FOREIGN KEY (raw_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL;

UPDATE production_orders SET raw_warehouse_id = (SELECT id FROM warehouses WHERE code = 'WH-RM' LIMIT 1)
WHERE raw_warehouse_id IS NULL;

ALTER TABLE production_batches
    ADD COLUMN raw_warehouse_id INT UNSIGNED NULL AFTER warehouse_id,
    ADD CONSTRAINT fk_batch_raw_wh FOREIGN KEY (raw_warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL;
