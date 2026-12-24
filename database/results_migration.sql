-- Run this once in phpMyAdmin after selecting the edumanage database.
-- This migration adds student results without deleting or modifying existing records.
CREATE TABLE IF NOT EXISTS student_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    academic_year YEAR NOT NULL,
    term ENUM('Term 1','Term 2','Term 3') NOT NULL,
    exam_type VARCHAR(80) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    marks DECIMAL(7,2) NOT NULL,
    max_marks DECIMAL(7,2) NOT NULL DEFAULT 100.00,
    grade VARCHAR(10) NULL,
    remarks VARCHAR(255) NULL,
    entered_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_result (student_id, academic_year, term, exam_type, subject),
    CONSTRAINT fk_result_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_result_user FOREIGN KEY (entered_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO permissions (permission_name, description) VALUES
('results.view', 'View student academic results'),
('results.manage', 'Add, edit and delete student results');

-- Administrators can view and manage results.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'Administrator'
AND p.permission_name IN ('results.view', 'results.manage');

-- Principals and teachers can view results; teachers can enter/update them.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name IN ('Principal','Teacher')
AND p.permission_name = 'results.view';
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'Teacher'
AND p.permission_name = 'results.manage';
