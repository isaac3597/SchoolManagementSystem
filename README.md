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


## Student portal: own fees and results only

To enable private student fee and result views, run `database/student_portal_link_migration.sql` once in phpMyAdmin after selecting the existing `edumanage` database. This adds a user-to-student link table and grants the Student role permission to open the fees and results pages. It does not delete or replace existing records.

Then open **User Management**, edit or create the learner's login account, assign the **Student** role, and select the matching **Linked student record**. Save the account. A student login will then see only fee payments and results for that linked student record. If a Student account is not linked, the system blocks access and asks the user to contact the administrator. Existing administrator, teacher and accountant views remain role-controlled.


## Teacher subject assignments and average results (additional migration)

Run `database/teacher_subject_results_migration.sql` once in phpMyAdmin with the existing `edumanage` database selected. This is an additive migration and does not drop existing records.

1. In User Management, assign the Teacher role and link the login to its matching teacher record.
2. Open Teaching Assignments as Administrator, add the school's subjects, then assign each teacher to the relevant subject and class/stream.
3. Teachers sign in, open Student Results, choose one of their assigned subjects/classes, enter the examination details and marks, then save. A teacher can only upload for their own assignments.
4. Students see only their own examination summaries. The system calculates the average percentage and letter grade (A-F) for each examination, term and year.

The average is calculated from each subject's percentage, so subjects with different maximum marks are comparable. Existing result records remain in the database and are included in the average calculations.


## Add sample teachers, subjects, classes and students

After running `database/teacher_subject_results_migration.sql`, select the existing `edumanage` database in phpMyAdmin and import `database/sample_school_data.sql`. The script adds 18 sample teacher records, 15 subjects, 12 Form/stream groups (Forms 1-4, streams A-C; existing groups are retained), 96 sample students, and 180 teacher-subject-class assignments. It is additive and designed to avoid duplicating the sample records when run again. It does not create teacher login accounts: create accounts in User Management and link each Teacher role to the matching teacher record. The sample names and `@gmail.com` email addresses are fictional.


## School reporting centre

Run `database/reports_migration.sql` once in the existing `edumanage` database. This adds the `reports.view` permission for Administrator and Principal roles. The Reports menu provides attendance, fee collection and examination results reports, class filtering, and CSV export for Excel. Reports are generated from the existing attendance, fee payment and student results tables; no existing data is deleted.


## Teacher roster and teaching assignments

The sample data package includes 18 fictional teacher records, 15 subjects, 12 class/stream groups (Forms 1–4, Streams A–C), and 180 teacher-subject-class assignments. To load them, first import `database/teacher_subject_results_migration.sql`, then import `database/sample_school_data.sql` into the existing `edumanage` database. The sample script is additive and uses duplicate checks; it does not create teacher login accounts. The assignment details are also supplied in `database/teacher_assignment_roster.csv` and the grouped overview in `database/teacher_roster_summary.csv`.

After importing, open **Teaching Assignments** in the application to review the assignments. Create teacher login accounts separately in **User Management** and link each account to its matching teacher record.


## Updated demo login format
All generated demo login emails now use the @gmail.com suffix. These are sample addresses only; they are not necessarily real Gmail inboxes.
Shared temporary password for generated demo accounts: `EduManage@2026`.
This shared password is for local demonstration/testing only. It is not safe for a live school deployment; change it to unique passwords before real use.
