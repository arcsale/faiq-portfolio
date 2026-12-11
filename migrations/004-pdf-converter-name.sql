-- ============================================================
-- Faiq Imran Portfolio — Migration 004
-- Apply to an EXISTING database created from an earlier
-- install.sql (fresh installs do not need this file).
--
-- What it does:
--   Renames the PDF tool from "PDF Maker" to "PDF Converter"
--   to match the preview. The slug stays "pdf-maker" so existing
--   links (/tool.php?slug=pdf-maker) keep working.
--
-- Run in phpMyAdmin (Import) or from the command line:
--   mysql -u <user> -p <database> < migrations/004-pdf-converter-name.sql
-- ============================================================

UPDATE tools SET title = 'PDF Converter' WHERE slug = 'pdf-maker';
