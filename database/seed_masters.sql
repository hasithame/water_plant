-- Sample master data for Products & Raw Materials (run after schema + seeds)
USE water_bottle_erp;

INSERT INTO product_categories (name, description) VALUES
('PET Bottles', 'Plastic bottled water'),
('Gallon', 'Large refillable containers'),
('Accessories', 'Cups, dispensers');

INSERT INTO raw_material_categories (name, description) VALUES
('Preforms & Packaging', 'PET preforms, caps, labels'),
('Water Treatment', 'Filtration and treatment chemicals'),
('Consumables', 'Shrink wrap, pallets');

INSERT INTO raw_materials (category_id, code, name, unit_id, cost_price, reorder_level, is_active, created_by) VALUES
(1, 'PF-500', 'PET Preform 500ml', 1, 8.50, 5000, 1, 1),
(1, 'CAP-28', 'Bottle Cap 28mm', 1, 1.20, 10000, 1, 1),
(1, 'LBL-500', 'Label 500ml', 1, 0.80, 8000, 1, 1),
(2, 'CHEM-RO', 'RO Treatment Chemical', 3, 450.00, 50, 1, 1),
(1, 'SHRINK', 'Shrink Wrap Film', 3, 120.00, 100, 1, 1);

INSERT INTO products (category_id, sku, name, unit_id, bottle_size_ml, pack_size, cost_price, selling_price, reorder_level, is_active, created_by) VALUES
(1, 'WB-500-12', 'Water Bottle 500ml x12 Pack', 4, 500, 12, 95.00, 140.00, 200, 1, 1),
(1, 'WB-1000-6', 'Water Bottle 1L x6 Pack', 4, 1000, 6, 110.00, 165.00, 150, 1, 1),
(2, 'GL-19L', 'Gallon 19L Refill', 1, 19000, 1, 45.00, 80.00, 100, 1, 1);

INSERT INTO bill_of_materials (product_id, raw_material_id, quantity, wastage_percent) VALUES
(1, 1, 12.0000, 2.00),
(1, 2, 12.0000, 1.00),
(1, 3, 12.0000, 1.50),
(1, 5, 0.0500, 0.00),
(2, 1, 6.0000, 2.00),
(2, 2, 6.0000, 1.00),
(2, 3, 6.0000, 1.50);
