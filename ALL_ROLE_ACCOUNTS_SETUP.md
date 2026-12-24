# EduManage – Demo login accounts for all roles

## Accounts included
- 18 Teacher accounts linked to the 18 sample teacher records.
- 96 Student accounts linked to the 96 sample student records.
- 48 Parent accounts, each linked to two sample students.
- 1 Principal account.
- 1 Accountant account.
- 1 conditional backup Administrator account (created only if no Administrator account already exists).

Total credential rows: 165. All emails use the reserved demonstration domain `school.test`; they are not real mailboxes.

## Installation (preserve your existing database)
1. Back up your `edumanage` database.
2. Ensure the existing sample teachers, subjects, classes and students are present. If not, import `database/sample_school_data.sql` first.
3. Ensure the teacher assignment and account-link tables exist by importing `database/teacher_subject_results_migration.sql` and `database/student_portal_link_migration.sql` if they have not already been imported.
4. In phpMyAdmin, select `edumanage` and import `database/create_all_role_accounts.sql`.
5. Replace the project files with this package, keeping your existing `app/config/database.php` settings if they differ.
6. Sign in at `http://localhost/SchoolManagementSystem/public/login.php`.

## Demo role access
- Administrator: full access. A backup account is created only if no Administrator user is currently assigned.
- Principal: dashboard, student/teacher views, fees/results and reports.
- Accountant: dashboard and fee management.
- Teacher: linked teacher account, student view, attendance and assigned-subject results.
- Student: own linked fee and results views.
- Parent: restricted parent portal showing only the children linked to that parent account.

## Credentials
Open `database/all_role_login_credentials.csv`. Each account has a unique temporary password. Change all passwords after first sign-in. Do not deploy these demo credentials to a public server.

The parent portal currently lists linked children only. Parent fee and result views should be added with child-scoped queries before enabling those modules for Parent role.


## Updated demo login format
All generated demo login emails now use the @gmail.com suffix. These are sample addresses only; they are not necessarily real Gmail inboxes.
Shared temporary password for generated demo accounts: `EduManage@2026`.
This shared password is for local demonstration/testing only. It is not safe for a live school deployment; change it to unique passwords before real use.
