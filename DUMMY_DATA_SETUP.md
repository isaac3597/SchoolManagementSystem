# Adding sample student results and fees

This update adds a repeat-safe SQL script for populating the existing students with demonstration data.

## Before importing

1. Back up your `edumanage` database in phpMyAdmin.
2. Select the existing `edumanage` database.
3. Ensure these migrations have already been run: `results_migration.sql`, `teacher_subject_results_migration.sql`, and `student_dashboard_migration.sql`.
4. Open `database/dummy_student_results_and_fees.sql` in phpMyAdmin and click **Go**.

## What it adds

- CAT and End of Term results for every active student across every subject currently in the `subjects` table (Term 1, 2026).
- Grades using the configured scale: A (80–100), B (70–79), C (60–69), D (50–59), E (40–49), F (below 40).
- A Term 1, 2026 fee charge for every active student (KES 18,000–25,000).
- Two sample fee-payment entries per active student, with a mix of confirmed and pending payments and M-Pesa, cash, and bank transfer methods.

The script is additive and designed to be safe to run more than once. It does not delete or overwrite existing students, results, fee charges, or payments. All generated records are clearly labelled as sample/demo data. Remove demo records before using the system for real school financial or academic records.
