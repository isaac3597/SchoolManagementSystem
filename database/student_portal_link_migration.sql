-- Run once in phpMyAdmin after selecting the existing edumanage database.
-- Links a Student login account to exactly one student record. Existing data is preserved.
CREATE TABLE IF NOT EXISTS student_user_links (
    user_id INT NOT NULL PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_user_link_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_user_link_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure the results view permission exists, then grant students portal access.
INSERT IGNORE INTO permissions (permission_name, description) VALUES ('results.view','View student academic results');
-- Student accounts may view only their own fees and results.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.role_name='Student' AND p.permission_name IN ('fees.view','results.view');
