-- Run once in phpMyAdmin with the existing edumanage database selected.
-- Additive migration: preserves all existing users, students, teachers and results.
CREATE TABLE IF NOT EXISTS teacher_user_links (
  user_id INT NOT NULL PRIMARY KEY,
  teacher_id INT NOT NULL UNIQUE,
  linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_teacher_user_link_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_teacher_user_link_teacher FOREIGN KEY(teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teacher_subject_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  subject_id INT NOT NULL,
  class_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_teacher_subject_class(teacher_id,subject_id,class_id),
  CONSTRAINT fk_tsa_teacher FOREIGN KEY(teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
  CONSTRAINT fk_tsa_subject FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  CONSTRAINT fk_tsa_class FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO permissions(permission_name,description) VALUES
('teaching.assignments.manage','Manage teacher subject and class assignments'),
('results.view','View student academic results'),
('results.manage','Enter results for assigned subjects and classes');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p
WHERE r.role_name='Administrator' AND p.permission_name IN ('teaching.assignments.manage','results.view','results.manage');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p
WHERE r.role_name='Principal' AND p.permission_name IN ('results.view');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p
WHERE r.role_name='Teacher' AND p.permission_name IN ('results.view','results.manage');
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p
WHERE r.role_name='Student' AND p.permission_name='results.view';
