-- EduManage: Generate demonstration results for every active student.
-- IMPORTANT: These are synthetic/demo marks, NOT actual examination results.
-- Run in phpMyAdmin after selecting the existing edumanage database.
-- Safe to rerun: INSERT IGNORE preserves any existing student/subject result.
-- Generates Term 1, 2026 CAT and End of Term results for every subject currently
-- registered in `subjects` and every active student, regardless of class/stream.

START TRANSACTION;

INSERT IGNORE INTO student_results
    (student_id, academic_year, term, exam_type, subject, marks, max_marks, grade, remarks)
SELECT
    generated.student_id,
    2026,
    'Term 1',
    generated.exam_type,
    generated.subject_name,
    generated.marks,
    100.00,
    CASE
        WHEN generated.marks >= 80 THEN 'A'
        WHEN generated.marks >= 70 THEN 'B'
        WHEN generated.marks >= 60 THEN 'C'
        WHEN generated.marks >= 50 THEN 'D'
        WHEN generated.marks >= 40 THEN 'E'
        ELSE 'F'
    END,
    'DEMONSTRATION DATA - replace with actual marks'
FROM (
    SELECT
        st.id AS student_id,
        sb.subject_name,
        ex.exam_type,
        CASE
            WHEN ex.exam_type = 'CAT'
                THEN 35 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-CAT-2026-T1')), 61)
            ELSE 38 + MOD(CRC32(CONCAT(st.id, '-', sb.id, '-EOT-2026-T1')), 59)
        END AS marks
    FROM students AS st
    CROSS JOIN subjects AS sb
    CROSS JOIN (
        SELECT 'CAT' AS exam_type
        UNION ALL
        SELECT 'End of Term'
    ) AS ex
    WHERE st.status = 'active'
) AS generated;

COMMIT;

-- Verification: total students, subjects and Term 1 result rows.
SELECT
    (SELECT COUNT(*) FROM students WHERE status = 'active') AS active_students,
    (SELECT COUNT(*) FROM subjects) AS registered_subjects,
    COUNT(*) AS term1_2026_result_rows
FROM student_results
WHERE academic_year = 2026
  AND term = 'Term 1'
  AND exam_type IN ('CAT', 'End of Term');

-- Coverage by student. Expected rows = registered subjects x 2 assessments.
SELECT
    st.admission_number,
    st.full_name,
    c.class_name,
    c.stream,
    COUNT(r.id) AS recorded_result_rows,
    (SELECT COUNT(*) FROM subjects) * 2 AS expected_result_rows
FROM students st
LEFT JOIN classes c ON c.id = st.class_id
LEFT JOIN student_results r
    ON r.student_id = st.id
   AND r.academic_year = 2026
   AND r.term = 'Term 1'
   AND r.exam_type IN ('CAT', 'End of Term')
WHERE st.status = 'active'
GROUP BY st.id, st.admission_number, st.full_name, c.class_name, c.stream
ORDER BY c.class_name, c.stream, st.full_name;
