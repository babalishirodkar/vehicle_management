USE vehicle_agency;

-- Seed 2 Vehicle Categories for Organization #1
INSERT IGNORE INTO vehicle_categories (organization_id, name, seating_capacity, luggage_capacity, is_active) VALUES
  (1, 'Sedan', 4, 2, 1),
  (1, 'SUV', 6, 4, 1);

-- Seed 2 Vehicles for Organization #1
INSERT IGNORE INTO vehicles (organization_id, registration_number, category_id, make, model, year, seating_capacity, luggage_capacity, fuel_type, colour, odometer, base_location, status)
SELECT 1, 'GA-03-AB-1234', id, 'Maruti Suzuki', 'Dzire', 2024, 4, 2, 'diesel', 'White', 18500, 'Panaji', 'available'
FROM vehicle_categories WHERE organization_id = 1 AND name = 'Sedan' LIMIT 1;

INSERT IGNORE INTO vehicles (organization_id, registration_number, category_id, make, model, year, seating_capacity, luggage_capacity, fuel_type, colour, odometer, base_location, status)
SELECT 1, 'GA-07-CD-5678', id, 'Toyota', 'Innova Crysta', 2025, 6, 4, 'diesel', 'Silver', 11200, 'Margao', 'available'
FROM vehicle_categories WHERE organization_id = 1 AND name = 'SUV' LIMIT 1;

-- Seed 2 Drivers for Organization #1
INSERT IGNORE INTO drivers (organization_id, full_name, mobile, email, address, emergency_name, emergency_mobile, joining_date, employment_type, licence_number, licence_class, licence_issue, licence_expiry, status) VALUES
  (1, 'Rohan Naik', '9822001101', 'rohan.driver@vaahan.demo', 'Panaji, Goa', 'Sunita Naik', '9822001102', '2025-01-15', 'employee', 'GA01-2020-001122', 'LMV-TR', '2020-02-10', '2029-02-09', 'available'),
  (1, 'Mukesh Sawant', '9822002201', 'mukesh.driver@vaahan.demo', 'Mapusa, Goa', 'Prakash Sawant', '9822002202', '2025-06-01', 'contract', 'GA03-2021-003344', 'LMV-TR', '2021-05-12', '2030-05-11', 'available');

-- Seed 2 Customers (+ Contacts & Addresses) for Organization #1
INSERT INTO customers (organization_id, customer_type, name, gstin, source, status, notes)
SELECT 1, 'individual', 'Rahul Sharma', NULL, 'phone', 'active', 'Regular airport transfer customer'
WHERE NOT EXISTS (SELECT 1 FROM customers WHERE organization_id = 1 AND name = 'Rahul Sharma');

INSERT INTO customer_contacts (customer_id, name, designation, mobile, email, is_primary)
SELECT c.id, 'Rahul Sharma', NULL, '9811112233', 'rahul.sharma@example.com', 1
FROM customers c
WHERE c.organization_id = 1 AND c.name = 'Rahul Sharma'
  AND NOT EXISTS (SELECT 1 FROM customer_contacts cc WHERE cc.customer_id = c.id);

INSERT INTO customer_addresses (customer_id, address_type, line1, city, state, country, pincode, is_primary)
SELECT c.id, 'billing', 'Flat 302, Miramar Residency', 'Panaji', 'Goa', 'India', '403001', 1
FROM customers c
WHERE c.organization_id = 1 AND c.name = 'Rahul Sharma'
  AND NOT EXISTS (SELECT 1 FROM customer_addresses ca WHERE ca.customer_id = c.id);

INSERT INTO customers (organization_id, customer_type, name, gstin, source, status, notes)
SELECT 1, 'corporate', 'Goa Coastal Resorts Pvt Ltd', '30AAACG1234F1Z5', 'whatsapp', 'active', 'Corporate hotel guest pickups'
WHERE NOT EXISTS (SELECT 1 FROM customers WHERE organization_id = 1 AND name = 'Goa Coastal Resorts Pvt Ltd');

INSERT INTO customer_contacts (customer_id, name, designation, mobile, email, is_primary)
SELECT c.id, 'Anjali Deshmukh', 'Travel Desk Manager', '9822334455', 'traveldesk@coastalresorts.in', 1
FROM customers c
WHERE c.organization_id = 1 AND c.name = 'Goa Coastal Resorts Pvt Ltd'
  AND NOT EXISTS (SELECT 1 FROM customer_contacts cc WHERE cc.customer_id = c.id);

INSERT INTO customer_addresses (customer_id, address_type, line1, city, state, country, pincode, is_primary)
SELECT c.id, 'billing', 'Calangute Beach Road', 'Calangute', 'Goa', 'India', '403516', 1
FROM customers c
WHERE c.organization_id = 1 AND c.name = 'Goa Coastal Resorts Pvt Ltd'
  AND NOT EXISTS (SELECT 1 FROM customer_addresses ca WHERE ca.customer_id = c.id);

