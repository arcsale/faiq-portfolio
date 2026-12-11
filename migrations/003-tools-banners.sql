-- ============================================================
-- Faiq Imran Portfolio — Migration 003
-- Apply to an EXISTING database created from an earlier
-- install.sql (fresh installs do not need this file).
--
-- What it does:
--   Points the seven seeded free tools at their new per-tool
--   banner images in assets/img/tools/ (YouTube, Facebook,
--   Instagram, QR, PDF, Password, Word Counter) and sets every
--   tool card ribbon to exactly "100% Free".
--
-- Run in phpMyAdmin (Import) or from the command line:
--   mysql -u <user> -p <database> < migrations/003-tools-banners.sql
-- ============================================================

UPDATE tools SET cover_path = 'assets/img/tools/tool-youtube.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'youtube-downloader';
UPDATE tools SET cover_path = 'assets/img/tools/tool-facebook.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'facebook-downloader';
UPDATE tools SET cover_path = 'assets/img/tools/tool-instagram.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'instagram-downloader';
UPDATE tools SET cover_path = 'assets/img/tools/tool-qr.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'qr-generator';
UPDATE tools SET cover_path = 'assets/img/tools/tool-pdf.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'pdf-maker';
UPDATE tools SET cover_path = 'assets/img/tools/tool-password.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'password-generator';
UPDATE tools SET cover_path = 'assets/img/tools/tool-word.webp', ribbon_text = '100% Free', ribbon_color = '#10B981' WHERE slug = 'word-counter';
