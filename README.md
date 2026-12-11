# Faiq Imran — Personal Portfolio Website

A personal portfolio website for **Faiq Imran, Full Stack Developer at Arcignite Solutions**.
Built with plain PHP 8.1+ and MySQL/MariaDB, the same stack as the Jhang Elite Club site.

**Live site:** https://faiq-portfolio-production.up.railway.app/

## What is inside

- **Public pages:** Home (welcome screen + sliding hero banners), About, Projects, Services, Free Tools, Contact.
- **Free tools (7):** YouTube downloader, Facebook downloader, Instagram downloader, QR generator, PDF maker, Password generator, Word counter.
- **Admin CMS (`/admin/`):** hero banners, about/CV content, skills, projects (with gallery), services, tools, messages inbox, media library, site settings (contact, social links, SMTP email, logo), admin users, activity log.
- **Contact form:** saves to the CMS Messages inbox and emails the owner. Honeypot + rate limit (5/hour per IP) + simple maths captcha. A failed email never breaks the form.
- **Theme:** Midnight `#0F172A` + Ice Blue `#DBEAFE`, Emerald `#10B981` hover accents. Fonts: Book Antiqua (headings) + Bell MT (subheadings) + Poppins (body).

## Requirements

- PHP 8.1+ with extensions: pdo_mysql, gd, mbstring, curl, fileinfo, openssl.
- MySQL 8 / MariaDB 10.6+.
- Apache with mod_rewrite (or any server that can serve PHP). For video downloads, `yt-dlp` must be installed on the server; without it the downloaders show a friendly message instead of failing.

## Install (local test)

```bash
# 1. Create the database and import the schema + seed data
mysql -u root -p -e "CREATE DATABASE faiq_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p faiq_portfolio < install.sql

# 2. Set database credentials (env vars, or edit includes/config.php)
export MYSQLHOST=localhost MYSQLDATABASE=faiq_portfolio MYSQLUSER=root MYSQLPASSWORD=yourpassword

# 3. Run the built-in server from the website folder
php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000/ — the welcome screen shows for 2 seconds, then the hero banners start.

## Admin login

- URL: `/admin/login.php`
- Username: `faiq`
- First login forces a password change. The temporary password is given to Faiq separately (it is not stored in any file).

## Deploy on shared hosting (cPanel)

1. Upload this folder's contents to your hosting account (document root, or a subfolder).
2. Create a MySQL database + user in cPanel and import `install.sql` in phpMyAdmin. Then **delete `install.sql` from the server**.
3. Edit `includes/config.php` with the database details, or set the `MYSQLHOST`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` env vars.
4. Make `uploads/` writable.
5. Enable SSL — the site forces HTTPS.
6. First login at `/admin/login.php` as `faiq`, change the password, then go to **Admin → Settings** to add SMTP details (for contact emails) and check the contact/social settings.
7. If images are missing after upload, check `assets/img/` — logo and banners ship as `.webp` files.

## File layout

```
index.php            Home (welcome screen, hero slider, sections)
about.php            About + skills
projects.php         All projects
project.php          Project detail (?slug=)
services.php         Services
tools.php            Free tools listing
tool.php             Single tool (?slug=)
tools_api.php        Tools backend (QR image, video info/download)
contact.php          Contact form
sitemap.php          Dynamic sitemap (served as /sitemap.xml)
robots.php           Dynamic robots.txt (served as /robots.txt)
includes/            config, db, auth, csrf, functions, mailer, header, footer
admin/               Full CMS admin panel
assets/              css, js, images, CV pdf
uploads/             User uploads (member photos, media) — PHP execution disabled
install.sql          Database schema + seed data
scripts/             seed-covers.php (regenerates branded project/service/tool covers)
```

## Notes

- The hero slider works with 2 banners now. A third banner can be added later from **Admin → Hero Banners**.
- LinkedIn: https://www.linkedin.com/in/faiq-imran-8987a5430 (set in Settings → Social).
- Video downloaders: YouTube links are checked with the public oEmbed endpoint when yt-dlp is missing, so a title and thumbnail still show. Facebook/Instagram need yt-dlp for any check.
- No statistics, testimonials or client logos are invented anywhere on the site.
