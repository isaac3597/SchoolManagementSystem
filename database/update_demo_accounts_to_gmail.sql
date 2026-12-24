-- Run this once in the existing edumanage database to update previously imported demo accounts.
-- Only accounts using the old reserved @school.test domain are changed.
USE edumanage;
START TRANSACTION;
UPDATE users
SET email = REPLACE(email, '@school.test', '@gmail.com'),
    password = '$2y$12$AxJeAQ6NKtlpbZVPzD.oqet93rIIehA/NLI7LGOdtvyznSs6Gh0Ya'
WHERE email LIKE '%@school.test';
UPDATE teachers
SET email = REPLACE(email, '@school.test', '@gmail.com')
WHERE email LIKE '%@school.test';
COMMIT;
