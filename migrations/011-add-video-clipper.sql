-- ============================================================
-- Faiq Imran Portfolio — Migration 011
-- Add the Video Clipper to the free tools (12th item).
-- Paste any public video link, preview the video, split it into
-- 10-second clips, download one clip or all clips as a ZIP.
-- Backend: tools_api.php clip_* actions + scripts/clip_worker.php
-- (yt-dlp fetch, ffmpeg segment clipping).
-- The banner image ships in assets/img/tools/tool-clipper.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('Video Clipper', 'video-clipper', 'assets/img/tools/tool-clipper.webp', '100% Free', '#10B981', 'Paste any video link, preview it, and split it into 10-second clips. Download one clip or all clips together.', 12, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
