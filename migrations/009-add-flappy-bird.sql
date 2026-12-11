-- ============================================================
-- Faiq Imran Portfolio — Migration 009
-- Add the Flappy Bird game to the free tools
-- (10th item; client-side only, no server backend needed).
-- The banner image ships in assets/img/tools/tool-flappy.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('Flappy Bird', 'flappy-bird', 'assets/img/tools/tool-flappy.webp', '100% Free', '#10B981', 'Tap to flap and fly through the pipes. How far can you go?', 10, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
