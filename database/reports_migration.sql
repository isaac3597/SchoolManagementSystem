-- Additive reporting permission migration. Run once in the existing edumanage database.
-- Does not delete or alter existing school records.
INSERT IGNORE INTO permissions (permission_name, description)
VALUES ('reports.view', 'View and export school attendance, fees and results reports');

-- Give the Administrator and Principal access to the reporting centre.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.permission_name = 'reports.view'
WHERE r.role_name IN ('Administrator', 'Principal');
