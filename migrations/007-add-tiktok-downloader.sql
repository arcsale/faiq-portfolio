-- ============================================================
-- Faiq Imran Portfolio — Migration 007
-- Add the TikTok Video Downloader to the free tools
-- (8th tool; same single "Download MP4" button as the other
-- video downloaders). The banner image ships in
-- assets/img/tools/tool-tiktok.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('TikTok Video Downloader', 'tiktok-downloader', 'assets/img/tools/tool-tiktok.webp', '100% Free', '#10B981', 'Paste a TikTok video link and download it.', 8, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
