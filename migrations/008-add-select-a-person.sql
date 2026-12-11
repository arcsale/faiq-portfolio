-- ============================================================
-- Faiq Imran Portfolio — Migration 008
-- Add the "Select a Person" picker tool to the free tools
-- (9th tool; client-side only, no server backend needed).
-- Write names one per line, tap Pick a Person, and the tool
-- chooses one at random — for deciding whose turn it is.
-- The banner image ships in assets/img/tools/tool-picker.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('Select a Person', 'select-a-person', 'assets/img/tools/tool-picker.webp', '100% Free', '#10B981', 'Add names and let the tool pick one at random, perfect for deciding whose turn it is.', 9, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
