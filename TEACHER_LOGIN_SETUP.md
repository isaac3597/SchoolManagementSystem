# Teacher login accounts

This package adds login credentials for the 18 sample teacher records.

## Import order
1. Import `database/teacher_subject_results_migration.sql` if it has not already been imported.
2. Import `database/sample_school_data.sql` if the sample teacher records have not already been added.
3. Import `database/create_teacher_login_accounts.sql`.

The account script is additive. It creates accounts only where the teacher email does not already exist, assigns the Teacher role, and links each account to the matching teacher record. It does not overwrite existing account passwords.

## Credentials
Open `database/teacher_login_credentials.csv` for each teacher's email and temporary password. Share each teacher's own credentials privately and ask them to change the password after their first login. These are demonstration accounts using `@school.test` addresses, not real mailboxes.

Login page: `http://localhost/SchoolManagementSystem/public/login.php`

Use your existing `edumanage` database. Do not drop or recreate it.
