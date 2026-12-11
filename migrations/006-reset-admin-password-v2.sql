-- Reset the admin login password, second attempt (2026-12-11):
-- migration 005 set a temp password whose plaintext was lost
-- before it could be handed over, so set a fresh one here.
-- This runs after 005 and wins, whichever order the deploys land in.
UPDATE admins
SET password_hash = '$2y$10$mCmsPS/qoGtRM1mv910WIOQ1KQUYnu4Xl0MHw8tz03zJbcaOGA/0u',
    must_change_password = 1
WHERE username = 'faiq';
