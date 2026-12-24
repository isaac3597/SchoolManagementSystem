# EduManage – School Management System

PHP 8+, MySQL/MariaDB, HTML, CSS and JavaScript school management application for local development with XAMPP.

## Installation
1. Extract `SchoolManagementSystem` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. If this is a new installation, import `database/schema.sql`.
5. If you already have an EduManage database with school records, do **not** import the schema again or drop existing tables. Keep your database and check that its tables match the schema.
6. Check `app/config/database.php` and update database credentials if needed.
7. Open `http://localhost/SchoolManagementSystem/public/setup_admin.php` and create the first administrator only if no administrator account exists.
8. Sign in at `http://localhost/SchoolManagementSystem/public/login.php`.

## Implemented modules
- Dashboard: school totals and recent confirmed fee payments.
- Students: register, list, search, edit and delete student records; allocate classes.
- Teachers: register, list, search, edit and delete staff records; activate/deactivate staff.
- Classes: create, list, edit and delete classes/streams; show student counts.
- Attendance: mark present, absent, late or excused by date/class; update existing attendance and view daily totals.
- Fees & Payments: record payments, search transactions, view confirmed/pending totals and update payment status.
- User Management: create accounts, assign one role, edit details, change status and delete accounts.
- Roles & Permissions: create roles and assign module permissions.

## Database notes
- The teacher page uses the existing fields `employee_number`, `full_name`, `email`, `employment_status`, and `status` (as seen in the supplied database structure). It does not require gender, phone or subject columns.
- Existing records are not automatically deleted or replaced by the application.
- The starter schema includes foreign keys: deleting a student also deletes linked attendance and fee-payment rows; deleting a class leaves students in the system but unassigned.

## Configuration and security
- The configured base URL is `/SchoolManagementSystem/public/`. If you rename the project folder, update `BASE_URL` in `app/config/app.php`.
- After initial setup, remove or rename `public/setup_admin.php`.
- This is a development build, not a production-ready school system. Before internet deployment, configure HTTPS, secure database credentials, stronger audit logging, backups, access reviews and privacy/data-protection controls.
