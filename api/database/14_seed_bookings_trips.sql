USE vehicle_agency;

SET @org_id = 1;
SET @admin_user = (SELECT id FROM users WHERE organization_id = @org_id ORDER BY id ASC LIMIT 1);
SET @trip_type = (SELECT id FROM trip_types WHERE organization_id = @org_id ORDER BY id ASC LIMIT 1);
SET @cat_sedan = (SELECT id FROM vehicle_categories WHERE organization_id = @org_id AND name = 'Sedan' LIMIT 1);
SET @cat_suv = (SELECT id FROM vehicle_categories WHERE organization_id = @org_id AND name = 'SUV' LIMIT 1);
SET @cust1 = (SELECT id FROM customers WHERE organization_id = @org_id AND name = 'Rahul Sharma' LIMIT 1);
SET @cust2 = (SELECT id FROM customers WHERE organization_id = @org_id AND name = 'Goa Coastal Resorts Pvt Ltd' LIMIT 1);
SET @drv1 = (SELECT id FROM drivers WHERE organization_id = @org_id AND full_name = 'Rohan Naik' LIMIT 1);
SET @veh1 = (SELECT id FROM vehicles WHERE organization_id = @org_id AND registration_number = 'GA-03-AB-1234' LIMIT 1);

-- Booking 1: In Progress (active live trip)
INSERT IGNORE INTO bookings (
  organization_id, booking_number, customer_id, booking_source, trip_type_id, category_id, status,
  pickup_datetime, pickup_address, pickup_lat, pickup_lng, destination_address, destination_lat, destination_lng,
  passenger_count, luggage_details, estimated_distance_km, estimated_duration_min, estimated_fare, discount_amount, final_quoted_fare,
  confirmed_at, confirmed_by, created_by
) VALUES (
  @org_id, 'BKG-2026-00001', @cust1, 'phone', @trip_type, @cat_sedan, 'In Progress',
  DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE),
  'Mopa Airport (GOX), Goa', 15.7300000, 73.8600000,
  'Panaji Bus Stand, Goa', 15.4909000, 73.8278000,
  2, '2 suitcases', 34.50, 55, 1200.00, 0.00, 1200.00,
  UTC_TIMESTAMP(), @admin_user, @admin_user
);

SET @bkg1 = (SELECT id FROM bookings WHERE organization_id = @org_id AND booking_number = 'BKG-2026-00001' LIMIT 1);

INSERT IGNORE INTO assignments (
  organization_id, booking_id, driver_id, vehicle_id, status, window_start, window_end,
  driver_fixed_amount, assigned_by, assigned_at, responded_at
)
SELECT @org_id, @bkg1, @drv1, @veh1, 'Accepted',
       DATE_SUB(UTC_TIMESTAMP(), INTERVAL 60 MINUTE),
       DATE_ADD(UTC_TIMESTAMP(), INTERVAL 55 MINUTE),
       300.00, @admin_user, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 45 MINUTE), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 40 MINUTE)
WHERE NOT EXISTS (SELECT 1 FROM assignments WHERE booking_id = @bkg1);

SET @assign1 = (SELECT id FROM assignments WHERE booking_id = @bkg1 LIMIT 1);

INSERT IGNORE INTO trips (
  organization_id, booking_id, assignment_id, driver_id, vehicle_id, status,
  start_odometer, last_lat, last_lng, last_location_at, started_at
) VALUES (
  @org_id, @bkg1, @assign1, @drv1, @veh1, 'In Progress',
  18500, 15.5812000, 73.8110000, UTC_TIMESTAMP(), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 25 MINUTE)
);

SET @trip1 = (SELECT id FROM trips WHERE assignment_id = @assign1 LIMIT 1);

INSERT INTO trip_status_logs (trip_id, status, notes, lat, lng, actor_id, recorded_at)
SELECT @trip1, 'Reached Pickup', 'Arrived at Mopa Terminal', 15.7300000, 73.8600000, @admin_user, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)
WHERE NOT EXISTS (SELECT 1 FROM trip_status_logs WHERE trip_id = @trip1 AND status = 'Reached Pickup');

INSERT INTO trip_status_logs (trip_id, status, notes, lat, lng, actor_id, recorded_at)
SELECT @trip1, 'In Progress', 'Customer picked up', 15.7300000, 73.8600000, @admin_user, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 25 MINUTE)
WHERE NOT EXISTS (SELECT 1 FROM trip_status_logs WHERE trip_id = @trip1 AND status = 'In Progress');

INSERT INTO trip_locations (trip_id, lat, lng, accuracy, speed, heading, recorded_at)
SELECT @trip1, 15.7300000, 73.8600000, 10.0, 42.0, 195.0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 25 MINUTE)
WHERE NOT EXISTS (SELECT 1 FROM trip_locations WHERE trip_id = @trip1);

INSERT INTO trip_locations (trip_id, lat, lng, accuracy, speed, heading, recorded_at)
SELECT @trip1, 15.6500000, 73.8350000, 8.5, 50.0, 190.0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 12 MINUTE)
WHERE (SELECT COUNT(*) FROM trip_locations WHERE trip_id = @trip1) = 1;

INSERT INTO trip_locations (trip_id, lat, lng, accuracy, speed, heading, recorded_at)
SELECT @trip1, 15.5812000, 73.8110000, 7.0, 46.0, 185.0, UTC_TIMESTAMP()
WHERE (SELECT COUNT(*) FROM trip_locations WHERE trip_id = @trip1) = 2;

-- Booking 2: Confirmed (awaiting driver assignment)
INSERT IGNORE INTO bookings (
  organization_id, booking_number, customer_id, booking_source, trip_type_id, category_id, status,
  pickup_datetime, pickup_address, pickup_lat, pickup_lng, destination_address, destination_lat, destination_lng,
  passenger_count, luggage_details, estimated_distance_km, estimated_duration_min, estimated_fare, discount_amount, final_quoted_fare,
  confirmed_at, confirmed_by, created_by
) VALUES (
  @org_id, 'BKG-2026-00002', @cust2, 'whatsapp', @trip_type, @cat_suv, 'Confirmed',
  DATE_ADD(UTC_TIMESTAMP(), INTERVAL 2 HOUR),
  'Calangute Beach Road, Goa', 15.5439000, 73.7553000,
  'Mopa Airport (GOX), Goa', 15.7300000, 73.8600000,
  4, '4 bags', 31.00, 50, 1800.00, 100.00, 1700.00,
  UTC_TIMESTAMP(), @admin_user, @admin_user
);
