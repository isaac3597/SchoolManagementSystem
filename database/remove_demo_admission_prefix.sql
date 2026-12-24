-- Remove the old DEMO- prefix from existing student admission numbers.
-- Run this once in phpMyAdmin after selecting the edumanage database.
-- Back up the database first.
UPDATE students
SET admission_number = SUBSTRING(admission_number, 6)
WHERE admission_number LIKE 'DEMO-%';
