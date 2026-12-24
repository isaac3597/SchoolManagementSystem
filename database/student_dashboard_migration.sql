-- Run once in phpMyAdmin with edumanage selected. Additive only; existing records are preserved.
CREATE TABLE IF NOT EXISTS student_fee_charges (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 academic_year YEAR NOT NULL,
 term ENUM('Term 1','Term 2','Term 3') NOT NULL,
 amount_due DECIMAL(12,2) NOT NULL DEFAULT 0,
 description VARCHAR(150) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_student_fee_charge(student_id,academic_year,term),
 CONSTRAINT fk_student_fee_charge_student FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student accounts are redirected to their private dashboard by the application.
