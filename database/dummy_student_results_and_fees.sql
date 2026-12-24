-- EduManage: sample results and fee records for existing students.
-- SAFE / ADDITIVE: does not delete, truncate, or overwrite existing student data.
-- Run after results_migration.sql, teacher_subject_results_migration.sql,
-- and student_dashboard_migration.sql. Select the existing edumanage database first.

-- 1) Add demo results for each active student and each available subject.
-- Two assessment types are generated: CAT and End of Term, Term 1, 2026.
-- INSERT IGNORE + the student_results unique key make this safe to rerun.
INSERT IGNORE INTO student_results
    (student_id, academic_year, term, exam_type, subject, marks, max_marks, grade, remarks)
SELECT
    st.id,
    2026,
    'Term 1',
    exams.exam_type,
    sb.subject_name,
    CASE
      WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61)
      ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59)
    END AS marks,
    100.00,
    CASE
      WHEN (CASE WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61) ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59) END) >= 80 THEN 'A'
      WHEN (CASE WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61) ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59) END) >= 70 THEN 'B'
      WHEN (CASE WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61) ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59) END) >= 60 THEN 'C'
      WHEN (CASE WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61) ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59) END) >= 50 THEN 'D'
      WHEN (CASE WHEN exams.exam_type = 'CAT' THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT')), 61) ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT')), 59) END) >= 40 THEN 'E'
      ELSE 'F' END,
    'Sample data for demonstration'
FROM students st
CROSS JOIN subjects sb
CROSS JOIN (
    SELECT 'CAT' AS exam_type
    UNION ALL SELECT 'End of Term'
) exams
WHERE st.status = 'active';

-- 2) Add a fee charge for each active student for Term 1, 2026.
-- Amount due varies deterministically between KES 18,000 and KES 25,000.
INSERT INTO student_fee_charges (student_id, academic_year, term, amount_due, description)
SELECT st.id, 2026, 'Term 1',
       18000 + MOD(CRC32(CONCAT('FEE-', st.id)), 7001),
       'Term 1 2026 tuition and school fees (sample)'
FROM students st
WHERE st.status = 'active'
ON DUPLICATE KEY UPDATE amount_due = student_fee_charges.amount_due;

-- 3) Add one or two sample payments per active student.
-- Reference numbers are unique and checked before insertion, so rerunning
-- this script will not create duplicate payments.
INSERT INTO fee_payments
    (student_id, amount, payment_date, payment_method, reference_number, status)
SELECT st.id,
       5000 + MOD(CRC32(CONCAT('PAY-A-', st.id)), 7001),
       '2026-01-15',
       CASE MOD(st.id, 3) WHEN 0 THEN 'M-Pesa' WHEN 1 THEN 'Cash' ELSE 'Bank Transfer' END,
       CONCAT('DEMO26-A-', st.id),
       'confirmed'
FROM students st
WHERE st.status = 'active'
  AND NOT EXISTS (
      SELECT 1 FROM fee_payments fp
      WHERE fp.reference_number = CONCAT('DEMO26-A-', st.id)
  );

INSERT INTO fee_payments
    (student_id, amount, payment_date, payment_method, reference_number, status)
SELECT st.id,
       2500 + MOD(CRC32(CONCAT('PAY-B-', st.id)), 4501),
       '2026-02-10',
       CASE MOD(st.id, 3) WHEN 0 THEN 'Cash' WHEN 1 THEN 'M-Pesa' ELSE 'Bank Transfer' END,
       CONCAT('DEMO26-B-', st.id),
       CASE WHEN MOD(st.id, 4) = 0 THEN 'pending' ELSE 'confirmed' END
FROM students st
WHERE st.status = 'active'
  AND NOT EXISTS (
      SELECT 1 FROM fee_payments fp
      WHERE fp.reference_number = CONCAT('DEMO26-B-', st.id)
  );

-- 4) Quick verification counts after import.
SELECT 'Students' AS record_type, COUNT(*) AS record_count FROM students WHERE status='active'
UNION ALL
SELECT 'Sample results', COUNT(*) FROM student_results WHERE remarks='Sample data for demonstration'
UNION ALL
SELECT 'Fee charges', COUNT(*) FROM student_fee_charges WHERE academic_year=2026 AND term='Term 1' AND description='Term 1 2026 tuition and school fees (sample)'
UNION ALL
SELECT 'Sample fee payments', COUNT(*) FROM fee_payments WHERE reference_number LIKE 'DEMO26-%';
