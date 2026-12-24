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

## Student Results module
1. Open phpMyAdmin and select the `edumanage` database.
2. Open the SQL tab and import/run `database/results_migration.sql` once. This creates the results table and adds the results permissions without deleting existing records.
3. Sign out and sign in again so the session and sidebar refresh.
4. Open **Student Results** from the sidebar.
5. Users with results management permission can select a student, academic year, term, exam/assessment, subject, marks obtained, maximum marks, optional grade and remarks. They can also edit or delete result records.

The percentage is calculated from marks obtained and maximum marks. Grade entry is optional because schools may use different grading scales. A result is uniquely identified by student, academic year, term, assessment and subject.


## Teacher-posted student results and sample students

1. Import `database/results_migration.sql` in phpMyAdmin after selecting the `edumanage` database. This creates the results table (if needed) and grants the Teacher role permission to view and post results.
2. In User Management, create or edit each teacher's login account and assign the `Teacher` role. The teacher must sign out and sign in again after role changes.
3. The teacher opens **Student Results**, selects a student, enters the academic year, term, assessment, subject, marks and optional grade/remarks, then saves. The result register records the posting user.
4. Optional: import `database/demo_students.sql` to add 60 fictional sample learners for testing. These records use the normal `2026-NNNN` admission-number format. They are fictional sample records for testing. Existing records are not overwritten.

The results module uses one result record per student, academic year, term, assessment and subject. A teacher enters one subject result at a time for each student.


## Remove the DEMO prefix from existing admission numbers

If you already imported the earlier sample data, select the `edumanage` database in phpMyAdmin and import `database/remove_demo_admission_prefix.sql`. It changes only admission numbers that start with `DEMO-`, removing that prefix. Back up the database first.
