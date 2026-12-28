USE vehicle_agency;

CREATE TABLE modules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  module_code VARCHAR(50) NOT NULL UNIQUE,
  module_name VARCHAR(100) NOT NULL,
  group_name VARCHAR(60) NOT NULL,
  has_approve TINYINT(1) NOT NULL DEFAULT 0,
  is_view_only TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO modules (module_code, module_name, group_name, has_approve, is_view_only, sort_order) VALUES
  ('bookings',    'Bookings',                   'OPERATIONS',     0, 0, 10),
  ('assignments', 'Availability & Assignments', 'OPERATIONS',     0, 0, 20),
  ('tracking',    'Live Tracking',              'OPERATIONS',     0, 1, 30),
  ('trips',       'Trips',                      'OPERATIONS',     0, 0, 40),
  ('customers',   'Customers',                  'MASTERS',        0, 0, 50),
  ('drivers',     'Drivers & Leave',            'MASTERS',        1, 0, 60),
  ('vehicles',    'Vehicles & Categories',      'MASTERS',        0, 0, 70),
  ('dashboard',   'Dashboard',                  'ADMINISTRATION', 0, 1, 80),
  ('reports',     'Reports',                    'ADMINISTRATION', 0, 1, 90),
  ('users',       'Users',                      'ADMINISTRATION', 0, 0, 100),
  ('settings',    'Settings & Lookups',         'ADMINISTRATION', 0, 0, 110);

CREATE TABLE agency_role_permissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  organization_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  module_id INT UNSIGNED NOT NULL,
  can_view TINYINT(1) NOT NULL DEFAULT 0,
  can_create TINYINT(1) NOT NULL DEFAULT 0,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  can_delete TINYINT(1) NOT NULL DEFAULT 0,
  can_approve TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_org_role_mod (organization_id, role_id, module_id),
  FOREIGN KEY (organization_id) REFERENCES organizations(id),
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (module_id) REFERENCES modules(id)
) ENGINE=InnoDB;

-- Seed full permissions for existing organizations' admin (Head Driver) role
INSERT IGNORE INTO agency_role_permissions
  (organization_id, role_id, module_id, can_view, can_create, can_edit, can_delete, can_approve)
SELECT o.id, r.id, m.id,
       1,
       IF(m.is_view_only = 1, 0, 1),
       IF(m.is_view_only = 1, 0, 1),
       IF(m.is_view_only = 1, 0, 1),
       m.has_approve
FROM organizations o
JOIN roles r ON r.code = 'admin'
JOIN modules m ON m.status = 1
WHERE o.deleted_at IS NULL;

