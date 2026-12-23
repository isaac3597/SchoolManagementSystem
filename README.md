# EduManage – School Management System

Starter milestone built with PHP 8+, MySQL/MariaDB, HTML, CSS and JavaScript.

## Requirements
- XAMPP with PHP 8.1+ and MySQL/MariaDB
- Apache and MySQL running
- PHP PDO MySQL extension enabled

## Installation
1. Extract `SchoolManagementSystem` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/schema.sql`.
5. Check `app/config/database.php` and update the database credentials if needed.
6. Open `http://localhost/SchoolManagementSystem/public/setup_admin.php`.
7. Create the first administrator account.
8. Sign in at `http://localhost/SchoolManagementSystem/public/login.php`.

## Important
- The configured base URL is `/SchoolManagementSystem/public/`. If you rename the project folder, update `BASE_URL` in `app/config/app.php`.
- After creating the first administrator, remove or rename `public/setup_admin.php`.
- This is a development starter, not a production-ready school system. Before internet deployment, configure HTTPS, secure database credentials, server-side access checks on every module, backups, audit logging, and privacy/data-protection controls.
- Sidebar entries for modules not yet implemented are placeholders. The next milestone is CRUD-based user management and role/permission administration.

## Navigation pages
The Students, Teachers, Classes, Attendance, Fees, User Management and Roles menu items now open individual pages. These pages are navigation-ready placeholders; full database CRUD workflows are the next implementation milestone.
