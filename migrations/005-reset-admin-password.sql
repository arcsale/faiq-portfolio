-- Reset the admin login password (2026-12-11): the original temp
-- password from 2026-12-10 was lost, so set a fresh temp password
-- for username "faiq" and force a change on first login.
-- The hash below is bcrypt of the new temp password given to Faiq.
UPDATE admins
SET password_hash = '$2y$10$wNDcsro9XApxMIt7EAtQa.Sp0HfA8.8S15rY5ICg5scovLnQ2KAdC',
    must_change_password = 1
WHERE username = 'faiq';
