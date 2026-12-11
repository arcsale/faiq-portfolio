-- ============================================================
-- Faiq Imran Portfolio — Migration 001
-- Apply to an EXISTING database created from an earlier
-- install.sql (fresh installs do not need this file).
--
-- What it does:
--   1. Adds the category column to skills so the public Skills
--      section can group them (Frontend, Backend, Database).
--   2. Fills in the category for the eight seeded skills.
--
-- Run in phpMyAdmin (Import) or from the command line:
--   mysql -u <user> -p <database> < migrations/001-skills-category.sql
-- ============================================================

ALTER TABLE skills ADD COLUMN category VARCHAR(50) NULL AFTER icon_path;

UPDATE skills SET category = 'Frontend' WHERE name IN ('HTML', 'CSS', 'JavaScript');
UPDATE skills SET category = 'Backend' WHERE name IN ('Node.js', 'Express', 'PHP');
UPDATE skills SET category = 'Database' WHERE name IN ('MySQL', 'MongoDB');
