-- ============================================================
-- Faiq Imran Portfolio — Migration 010
-- Add the Tic-Tac-Toe game to the free tools
-- (11th item; client-side only, no server backend needed).
-- Play X and O against the computer or a friend.
-- The banner image ships in assets/img/tools/tool-tictactoe.webp.
-- Idempotent: safe to run on a fresh install too.
-- ============================================================

INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('Tic-Tac-Toe', 'tic-tac-toe', 'assets/img/tools/tool-tictactoe.webp', '100% Free', '#10B981', 'Play X and O against the computer or a friend.', 11, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), cover_path = VALUES(cover_path), ribbon_text = VALUES(ribbon_text), ribbon_color = VALUES(ribbon_color), description = VALUES(description), sort_order = VALUES(sort_order), is_active = VALUES(is_active);
