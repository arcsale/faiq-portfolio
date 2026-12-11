-- ============================================================
-- Faiq Imran Portfolio — Migration 002
-- Apply to an EXISTING database created from an earlier
-- install.sql (fresh installs do not need this file).
--
-- What it does:
--   Points the three seeded services at their new per-service
--   banner images in assets/img/services/ (Web Development,
--   AI Automation, SEO). The banners carry no text or ribbon;
--   the service title and the existing priority ribbon still
--   render from the card itself.
--
-- Run in phpMyAdmin (Import) or from the command line:
--   mysql -u <user> -p <database> < migrations/002-services-banners.sql
-- ============================================================

UPDATE services SET cover_path = 'assets/img/services/service-web.webp' WHERE title = 'Web Development';
UPDATE services SET cover_path = 'assets/img/services/service-ai.webp' WHERE title = 'AI Automation';
UPDATE services SET cover_path = 'assets/img/services/service-seo.webp' WHERE title = 'SEO';
