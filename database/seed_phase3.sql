-- Phase 3: Suppliers, Customers, Routes, Vehicles (sample data)
USE water_bottle_erp;

INSERT INTO routes (code, name, description, area, is_active) VALUES
('RT-N01', 'North Colombo', 'Northern suburbs delivery', 'Colombo North', 1),
('RT-S01', 'South Route', 'Mount Lavinia to Moratuwa', 'Colombo South', 1),
('RT-KDY', 'Kandy District', 'Central province outlets', 'Kandy', 1);

INSERT INTO suppliers (code, name, contact_person, email, phone, city, payment_terms, credit_limit, is_active, created_by) VALUES
('SUP-001', 'Lanka Preform Industries', 'Mr. Perera', 'sales@preform.lk', '0112345678', 'Colombo', 'Net 30', 500000, 1, 1),
('SUP-002', 'Pure Water Chemicals Ltd', 'Ms. Fernando', 'orders@pwchem.lk', '0118765432', 'Kelaniya', 'Net 15', 200000, 1, 1),
('SUP-003', 'PackWrap Solutions', 'Mr. Silva', 'info@packwrap.lk', '0771234567', 'Gampaha', 'COD', 100000, 1, 1);

INSERT INTO customers (code, name, contact_person, phone, address, city, route_id, credit_limit, outstanding_balance, is_active, created_by) VALUES
('CUS-001', 'City Mart - Bambalapitiya', 'Store Manager', '0112223333', 'Galle Road, Bambalapitiya', 'Colombo', 1, 150000, 25000, 1, 1),
('CUS-002', 'Keells Super - Kandy', 'Procurement', '0812345678', 'Peradeniya Road', 'Kandy', 3, 200000, 0, 1, 1),
('CUS-003', 'Corner Shop - Dehiwala', 'Owner', '0779876543', 'Station Road', 'Dehiwala', 2, 50000, 12500, 1, 1),
('CUS-004', 'Hotel Ocean View', 'F&B Manager', '0114455667', 'Marine Drive', 'Colombo', 1, 300000, 45000, 1, 1);

INSERT INTO vehicles (registration_no, make_model, capacity_liters, driver_name, driver_phone, route_id, status, is_active) VALUES
('CAB-1234', 'Toyota Lorry 2019', 8000, 'Sunil Perera', '0771112233', 1, 'available', 1),
('CAB-5678', 'Mitsubishi Canter', 5000, 'Nimal Jayasinghe', '0774445566', 2, 'available', 1),
('CAB-9012', 'Isuzu ELF', 6000, 'Kamal Wickrama', '0777778899', 3, 'in_use', 1);
