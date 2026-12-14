-- ============================================================
-- Faiq Imran Portfolio — Migration 013
-- Add Teen Goti (Three Men's Morris) as the 13th item and the
-- third free game. Traditional board game: place 3 pieces each,
-- then move along the lines; first to make a straight line of
-- three wins.
-- The banner image ships in assets/img/tools/tool-teen-goti.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('Teen Goti', 'teen-goti', 'assets/img/tools/tool-teen-goti.webp', '100% Free', '#10B981', 'Play Teen Goti, the classic three pieces board game, against the computer or a friend.', 13, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
