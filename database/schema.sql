CREATE DATABASE IF NOT EXISTS edumanage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edumanage;

CREATE TABLE roles (
 id INT AUTO_INCREMENT PRIMARY KEY,
 role_name VARCHAR(50) NOT NULL UNIQUE,
 description VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE permissions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 permission_name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
 role_id INT NOT NULL,
 permission_id INT NOT NULL,
 PRIMARY KEY(role_id,permission_id),
 CONSTRAINT fk_rp_role FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE,
 CONSTRAINT fk_rp_permission FOREIGN KEY(permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_roles (
 user_id INT NOT NULL,
 role_id INT NOT NULL,
 PRIMARY KEY(user_id,role_id),
 CONSTRAINT fk_ur_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_ur_role FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE classes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 class_name VARCHAR(50) NOT NULL,
 stream VARCHAR(50),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE students (
 id INT AUTO_INCREMENT PRIMARY KEY,
 admission_number VARCHAR(50) NOT NULL UNIQUE,
 full_name VARCHAR(150) NOT NULL,
 gender ENUM('Male','Female','Other'),
 class_id INT NULL,
 status ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_student_class FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE teachers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 employee_number VARCHAR(50) UNIQUE,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(150),
 employment_status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE attendance (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 attendance_date DATE NOT NULL,
 attendance_status ENUM('present','absent','late','excused') NOT NULL,
 UNIQUE KEY uq_student_attendance(student_id,attendance_date),
 CONSTRAINT fk_attendance_student FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fee_payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 payment_date DATE NOT NULL,
 payment_method VARCHAR(50),
 reference_number VARCHAR(100),
 status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
 CONSTRAINT fk_payment_student FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO roles(role_name,description) VALUES
('Administrator','Full system administration'),
('Principal','School leadership and oversight'),
('Teacher','Teaching and student records'),
('Accountant','School fees and financial records'),
('Student','Student portal access'),
('Parent','Parent portal access');

INSERT INTO permissions(permission_name,description) VALUES
('dashboard.view','View dashboard'),
('users.manage','Manage user accounts'),
('roles.manage','Manage roles and permissions'),
('students.view','View student records'),
('students.manage','Manage student records'),
('teachers.view','View teacher records'),
('teachers.manage','Manage teacher records'),
('classes.manage','Manage classes'),
('attendance.manage','Manage attendance'),
('fees.view','View fee records'),
('fees.manage','Manage fee payments');

INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.role_name='Administrator';

INSERT INTO classes(class_name,stream) VALUES
('Form 1','A'),('Form 2','A'),('Form 3','A'),('Form 4','A');
