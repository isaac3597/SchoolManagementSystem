-- Run this once in phpMyAdmin after selecting the edumanage database.
-- Safe to run repeatedly; it does not delete or alter student records.

INSERT IGNORE INTO permissions (permission_name, description) VALUES
('results.view', 'View student academic results'),
('results.manage', 'Add, edit and delete student results');

-- Restore full results access to the Administrator role.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'Administrator'
  AND p.permission_name IN ('results.view', 'results.manage');

-- Teachers may view and manage marks/results. Principals may view results.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'Teacher'
  AND p.permission_name IN ('results.view', 'results.manage');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'Principal'
  AND p.permission_name = 'results.view';
