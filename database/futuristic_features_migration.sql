-- EduManage futuristic features migration (additive; preserves existing data)
CREATE TABLE IF NOT EXISTS parent_notifications (
 id INT AUTO_INCREMENT PRIMARY KEY, parent_user_id INT NOT NULL, student_id INT NULL, title VARCHAR(160) NOT NULL, message TEXT NOT NULL, notification_type VARCHAR(40) NOT NULL DEFAULT 'general', is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_parent_notification_user(parent_user_id,is_read,created_at),
 CONSTRAINT fk_parent_notification_user FOREIGN KEY(parent_user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_parent_notification_student FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO permissions(permission_name,description) VALUES ('parent.portal.view','View linked children and parent notifications');
INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_name='parent.portal.view' WHERE r.role_name='Parent';
