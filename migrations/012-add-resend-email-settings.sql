-- Resend HTTPS email API settings. Railway blocks outbound SMTP on
-- Free/Trial/Hobby plans, so contact notifications go through the
-- Resend API (port 443) when an API key is saved in Admin Settings.
INSERT IGNORE INTO settings (`key`, value) VALUES
    ('resend_api_key', ''),
    ('resend_from_email', 'onboarding@resend.dev');
