-- ============================================================
-- Faiq Imran Portfolio — Database Installation Script
-- Shared hosting: cPanel, Apache, PHP 8.1+, MySQL 8 / MariaDB 10.6+
-- Charset: utf8mb4, Engine: InnoDB
--
-- HOW TO INSTALL (cPanel):
--   1. Create a MySQL database and user in cPanel > MySQL Databases.
--   2. Open phpMyAdmin, select the database, click Import, choose
--      this file, and click Go.
--   3. Edit includes/config.php with the database name, user and
--      password you just created.
--   4. Log in at /admin/login.php with the admin username seeded
--      below. The seeded account must change its password on first
--      login: the password itself is never written in this file,
--      only its bcrypt hash.
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+05:00';

-- ------------------------------------------------------------
-- Table: admins
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'staff') NOT NULL DEFAULT 'staff',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_login DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: settings (key/value site configuration)
-- Contact details, social links, welcome/about text, SMTP and
-- SEO are read from here everywhere; never hard-code them.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(100) NOT NULL PRIMARY KEY,
    value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: hero_banners
-- Each banner is a full background image for the hero slider
-- (photo_path); the heading, paragraph and button fields are
-- kept for the CMS form but the hero itself shows one fixed
-- overlay on top of the rotating backgrounds. Slide order and
-- an on/off switch. The slider starts after the 2 second
-- welcome screen and loops through active banners.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hero_banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    photo_path VARCHAR(255) NULL,
    heading VARCHAR(255) NOT NULL,
    paragraph TEXT NULL,
    button_text VARCHAR(100) NULL,
    button_link VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY heading (heading)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: skills
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon_path VARCHAR(255) NULL,
    category VARCHAR(50) NULL,
    level_percent INT NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: projects
-- features and tech_tags are stored as plain text, one item
-- per line. cover_path is the card image shown on top.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    cover_path VARCHAR(255) NULL,
    ribbon_text VARCHAR(50) NULL,
    ribbon_color VARCHAR(20) NULL,
    short_description VARCHAR(255) NULL,
    description TEXT NULL,
    features TEXT NULL,
    tech_tags TEXT NULL,
    live_link VARCHAR(255) NULL,
    github_link VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: project_images (gallery images for a project)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS project_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_project_images_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: services
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    cover_path VARCHAR(255) NULL,
    ribbon_text VARCHAR(50) NULL,
    ribbon_color VARCHAR(20) NULL,
    description TEXT NULL,
    features TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: tools (free tools; slug drives the tool page)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    cover_path VARCHAR(255) NULL,
    ribbon_text VARCHAR(50) NULL,
    ribbon_color VARCHAR(20) NULL,
    description VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: messages (contact form inbox)
-- email_sent = 1 when the notification email to Faiq was sent.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    ip VARCHAR(45) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    email_sent TINYINT(1) NOT NULL DEFAULT 0,
    email_error VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_created (created_at),
    INDEX idx_messages_ip (ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: media (media library files)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    mime VARCHAR(100) NULL,
    size INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: activity_logs (admin audit trail)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    action VARCHAR(100) NOT NULL,
    entity VARCHAR(50) NULL,
    entity_id INT NULL,
    details JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_admin (admin_id),
    INDEX idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: login_attempts (brute-force lockout tracking)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NULL,
    ip VARCHAR(45) NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_user_ip (username, ip),
    INDEX idx_login_attempts_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Settings (contact details are the real ones Faiq gave).
-- LinkedIn ships empty: the real profile URL is not known yet,
-- so the footer hides the LinkedIn link until it is entered.
INSERT INTO settings (`key`, value) VALUES
    ('site_title', 'Faiq Imran'),
    ('site_tagline', 'Full Stack Developer at Arcignite Solutions'),
    ('contact_email', 'faiqimran437@gmail.com'),
    ('contact_phone', '03188697700'),
    ('contact_whatsapp', '03188697700'),
    ('office_address', 'Arsalan Street, Jhang, Punjab, Pakistan'),
    ('personal_address', 'Jhang, Punjab, Pakistan'),
    ('social_linkedin', 'https://www.linkedin.com/in/faiq-imran-8987a5430'),
    ('social_facebook', ''),
    ('social_instagram', ''),
    ('social_tiktok', ''),
    ('social_github', ''),
    ('social_twitter', ''),
    ('welcome_heading', 'Welcome to My Portfolio'),
    ('welcome_text', 'Hi, I am Faiq Imran, a full stack developer from Jhang, Punjab. I build modern websites, POS systems and business software that help real businesses grow. Take a look at my work below.'),
    ('about_heading', 'About Me'),
    ('about_text', 'I am Faiq Imran, a full stack developer at Arcignite Solutions, based in Jhang, Punjab, Pakistan. I build websites, multi-tenant POS systems and business software, and I also completed a remote full stack development internship at DecodeSlab. My work is simple: clean code, honest delivery and software that actually works.'),
    ('about_photo', 'assets/img/about-photo.jpg'),
    ('cv_path', 'assets/cv/Faiq_Imran_CV_Enhanced.pdf'),
    ('footer_text', 'Full stack developer from Jhang, Punjab. I build websites, POS systems and business software for real businesses.'),
    ('footer_bottom_text', ''),
    ('smtp_host', ''),
    ('smtp_port', '587'),
    ('smtp_user', ''),
    ('smtp_pass', ''),
    ('smtp_encryption', 'tls'),
    ('smtp_from_email', ''),
    ('smtp_from_name', 'Faiq Imran'),
    ('resend_api_key', ''),
    ('resend_from_email', 'onboarding@resend.dev'),
    ('seo_title', 'Faiq Imran | Full Stack Developer at Arcignite Solutions'),
    ('seo_description', 'Portfolio of Faiq Imran, a full stack developer from Jhang, Punjab. Websites, POS systems and business software, plus free online tools.'),
    ('seo_keywords', 'Faiq Imran, full stack developer, Jhang, Arcignite Solutions, ArcSale, web developer Pakistan')
ON DUPLICATE KEY UPDATE value = VALUES(value);

-- Super Admin (username "faiq"). Only the bcrypt hash is stored
-- here; the password itself is never written in this file. The
-- account must change its password on first login
-- (must_change_password = 1).
INSERT INTO admins (name, username, email, password_hash, role, is_active, must_change_password) VALUES
    ('Faiq Imran', 'faiq', 'faiqimran437@gmail.com', '$2y$10$y9J42K6Mn74T.LBimv1FHOi5sJV8CEEjkYojAqeOnL9lN05uNH8ri', 'super_admin', 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email), role = VALUES(role);

-- Hero banners (the two approved banners; a third is added from
-- the CMS when Faiq sends the third photo).
INSERT INTO hero_banners (photo_path, heading, paragraph, button_text, button_link, sort_order, is_active) VALUES
    ('assets/img/banner-1.webp', 'Faiq Imran', 'Full Stack Developer at Arcignite Solutions. I build modern websites, POS systems and business software that help businesses grow.', 'View Projects', '/projects.php', 1, 1),
    ('assets/img/banner-2.webp', 'I Build Websites That Work', 'From POS systems to membership websites, I turn ideas into real working software for real businesses.', 'View Projects', '/projects.php', 2, 1)
ON DUPLICATE KEY UPDATE heading = VALUES(heading);

-- Skills (level bars are a display value; change them in the CMS).
INSERT INTO skills (name, category, level_percent, sort_order, is_active) VALUES
    ('HTML', 'Frontend', 90, 1, 1),
    ('CSS', 'Frontend', 90, 2, 1),
    ('JavaScript', 'Frontend', 85, 3, 1),
    ('Node.js', 'Backend', 80, 4, 1),
    ('Express', 'Backend', 80, 5, 1),
    ('PHP', 'Backend', 85, 6, 1),
    ('MySQL', 'Database', 85, 7, 1),
    ('MongoDB', 'Database', 80, 8, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Projects
INSERT INTO projects (title, slug, cover_path, ribbon_text, ribbon_color, short_description, description, features, tech_tags, live_link, github_link, sort_order, is_active) VALUES
    ('ArcSale', 'arcsale', 'assets/img/covers/arcsale.jpg', 'Featured', '#10B981', 'Multi-tenant POS system for pharmacies, fast food, bakeries and salons.', 'ArcSale is a multi-tenant point of sale system. One shared system, and every shop gets its own POS with its own items, prices, stock and branded receipts. It has barcode scanning, cart with discount and tax, cash and card payments with change, stock control, hold and resume, sales history, returns and reports, plus branches with stock and invoice numbering per branch.', 'Barcode scanning\nCart, discount and tax\nCash and card payments with change\nStock control per branch\nHold and resume sales\nSales history, void and returns\nReports\nPer-shop branding and invoice numbering', 'Node.js\nMongoDB\nExpress\nJavaScript', 'https://arcsale-production.up.railway.app', 'https://github.com/arcsale/arcsale', 1, 1),
    ('Jhang Elite Club', 'jhang-elite-club', 'assets/img/covers/jhang-elite-club.jpg', 'Featured', '#10B981', 'Membership discount club website with admin panel, member cards and QR verification.', 'Jhang Elite Club is a membership discount club website for Jhang, Punjab. Members register online, the admin approves them and issues a membership card with a QR code. Vendors offer discounts to members, and the admin panel manages members, payments, vendors, cards and settings.', 'Online registration and approval\nMembership card with QR verification\nVendor and discount management\nPayment by screenshot and transaction ID\nAdmin panel with reports\nGreeting email on approval', 'PHP\nMySQL\nBootstrap\nJavaScript', 'https://jhang-elite-club-production.up.railway.app', 'https://github.com/arcsale/jhang-elite-club', 2, 1),
    ('DecodeSlab Task 1', 'decodeslab-task-1', 'assets/img/covers/decodeslab-task-1.jpg', 'New', '#2563EB', 'Frontend courses website with join form, chatbot and animations.', 'A frontend-only courses website built with plain HTML, CSS and JavaScript. It has a courses list, a Join Now form, a rule-based chatbot, confetti on registration and a responsive layout that works on phone and desktop.', 'Courses listing\nJoin Now form\nRule-based chatbot\nConfetti on registration\nResponsive layout', 'HTML\nCSS\nJavaScript', '', 'https://github.com/arcsale/Task-1-FaiqImran', 3, 1),
    ('DecodeSlab Task 2', 'decodeslab-task-2', 'assets/img/covers/decodeslab-task-2.jpg', 'New', '#2563EB', 'Backend API for the courses website, built with Node.js and Express.', 'A backend API for the Task 1 courses website, built with Node.js and Express. It serves the courses list as JSON, accepts registrations with validation, returns proper status codes and has a custom 404 page. The Task 1 Join Now form connects to this API.', 'GET /courses returns all courses as JSON\nPOST /register with validation\nProper status codes\nCustom 404 page\nJoin Now form connected to the API', 'Node.js\nExpress\nJavaScript', '', 'https://github.com/arcsale/Task-2-FaiqImran-', 4, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- Services
INSERT INTO services (title, cover_path, ribbon_text, ribbon_color, description, features, sort_order, is_active) VALUES
    ('Web Development', 'assets/img/services/service-web.webp', 'Popular', '#10B981', 'Modern, fast and mobile friendly websites for your business, from a simple company site to a full web app with an admin panel.', 'Responsive design for phone and desktop\nAdmin panel to manage content\nContact forms and maps\nFast loading and SEO basics', 1, 1),
    ('AI Automation', 'assets/img/services/service-ai.webp', 'New', '#2563EB', 'Smart automation that saves time: chatbots, automatic replies, lead handling and simple AI tools fitted into your daily work.', 'Chatbots for your website\nAutomatic replies and follow ups\nLead and message handling\nSimple AI tools for daily work', 2, 1),
    ('SEO', 'assets/img/services/service-seo.webp', 'Popular', '#10B981', 'On-page SEO that helps customers find your business on Google: proper titles, speed, structure and local search.', 'On-page titles and descriptions\nGoogle Business and local search\nSpeed and mobile checks\nSitemap and basic schema', 3, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- Free tools
INSERT INTO tools (title, slug, cover_path, ribbon_text, ribbon_color, description, sort_order, is_active) VALUES
    ('YouTube Video Downloader', 'youtube-downloader', 'assets/img/tools/tool-youtube.webp', '100% Free', '#10B981', 'Paste a YouTube link and download the video in your chosen quality.', 1, 1),
    ('Facebook Video Downloader', 'facebook-downloader', 'assets/img/tools/tool-facebook.webp', '100% Free', '#10B981', 'Paste a Facebook video link and download it in HD or SD.', 2, 1),
    ('Instagram Downloader', 'instagram-downloader', 'assets/img/tools/tool-instagram.webp', '100% Free', '#10B981', 'Paste an Instagram post or reel link and download it.', 3, 1),
    ('QR Code Generator', 'qr-generator', 'assets/img/tools/tool-qr.webp', '100% Free', '#10B981', 'Make a QR code from any text or link and download it as a PNG image.', 4, 1),
    ('PDF Converter', 'pdf-maker', 'assets/img/tools/tool-pdf.webp', '100% Free', '#10B981', 'Turn your text or images into a clean PDF file in seconds.', 5, 1),
    ('Password Generator', 'password-generator', 'assets/img/tools/tool-password.webp', '100% Free', '#10B981', 'Make a strong random password with the length and characters you choose.', 6, 1),
    ('Word Counter', 'word-counter', 'assets/img/tools/tool-word.webp', '100% Free', '#10B981', 'Count words, characters, sentences and reading time as you type.', 7, 1),
    ('TikTok Video Downloader', 'tiktok-downloader', 'assets/img/tools/tool-tiktok.webp', '100% Free', '#10B981', 'Paste a TikTok video link and download it.', 8, 1),
    ('Select a Person', 'select-a-person', 'assets/img/tools/tool-picker.webp', '100% Free', '#10B981', 'Add names and let the tool pick one at random, perfect for deciding whose turn it is.', 9, 1),
    ('Flappy Bird', 'flappy-bird', 'assets/img/tools/tool-flappy.webp', '100% Free', '#10B981', 'Tap to flap and fly through the pipes. How far can you go?', 10, 1),
    ('Tic-Tac-Toe', 'tic-tac-toe', 'assets/img/tools/tool-tictactoe.webp', '100% Free', '#10B981', 'Play X and O against the computer or a friend.', 11, 1),
    ('Teen Goti', 'teen-goti', 'assets/img/tools/tool-teen-goti.webp', '100% Free', '#10B981', 'Play Teen Goti, the classic three pieces board game, against the computer or a friend.', 13, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- ============================================================
-- End of install.sql
-- ============================================================
