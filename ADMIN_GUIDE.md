# Faiq Imran Portfolio — Admin Guide

Easy English guide for managing your portfolio website.

## How to log in

1. Open your website and add `/admin/login.php` to the address, for example:
   `https://your-domain.com/admin/login.php`
2. Username: `faiq`
3. Enter your password. The first time you log in, the site will ask you to set a new password.
4. If you forget your password, ask your developer to reset it. Passwords are never written down anywhere.

## Dashboard

After login you see the Dashboard. It shows how many banners, skills, projects, services and tools you have, your unread messages, and recent activity. Click any number to open that section.

## Hero Banners

**Admin → Hero Banners**

- The home page slider shows your banners one by one. Right now there are 2 banners.
- **Add a banner:** click Add Banner, type the heading and paragraph, upload a photo, set the order number, tick Active, and save.
- **Edit a banner:** click Edit, change the text or photo, and save.
- **Remove a banner photo:** tick "Remove current photo" when editing. The banner will show without a photo.
- To add the third banner later, just add a new banner here. The slider will show it on its own.

## About and CV

**Admin → About & CV**

- Change the About heading and text shown on the home page and About page.
- Upload a new About photo.
- Upload a new CV (PDF only). The "Download CV" button on the site will use the new file.

## Skills

**Admin → Skills**

- Add a skill: name, level (0 to 100), optional icon image.
- Edit or delete a skill from the list. Deleting asks you to confirm first.

## Projects

**Admin → Projects**

- Add a project: title, cover image, short description, full description, features (one per line), technologies (one per line), live link, GitHub link, ribbon text and colour.
- The project web address (slug) is made from the title on its own. You can change it, but the old link will stop working.
- **Gallery:** open a project and upload extra images. Delete any image you do not want.
- Only active projects show on the public site.

## Services

**Admin → Services** — same as projects: title, cover, ribbon, description, features, order, active.

## Free Tools

**Admin → Tools** — same pattern again. **Warning:** changing a tool's slug changes its web address, so do it only if you must.

## Messages (contact form inbox)

**Admin → Messages**

- Every message sent from the Contact page lands here and is also emailed to you.
- **Unread** messages are marked. Open one to read it; opening marks it as read.
- "Email sent" tells you whether the notification email went out. If it says No, the message is still safe here — only the email failed.
- **Reply by Email** opens your email app with the visitor's address filled in.
- Delete a message only when you are sure you do not need it.

## Media Library

**Admin → Media**

- Upload images or PDF files you want to reuse (for example a new logo or banner).
- **Copy Path** copies the file address so you can paste it into a banner, project or skill.
- Deleting a file here removes it from the server too. Do not delete a file that a page is still using.

## Settings

**Admin → Settings** has 5 sections:

1. **Site & SEO** — site title, tagline, welcome heading and text, about text, footer text, home meta description.
2. **Contact** — contact email, phone/WhatsApp, office address. The contact form sends mail to the contact email.
3. **Social** — Facebook, Instagram, LinkedIn, X/Twitter, TikTok, YouTube links. Only the links you fill in show in the footer. LinkedIn is already set to your profile.
4. **Email (SMTP)** — your email server details so the site can send contact notifications. Leave the password box empty to keep the saved password. Press **Send Test Email** after saving to check it works. If email is not set up, contact messages still save in the Messages inbox.
5. **Logo** — upload a new logo. The header, footer and admin panel will use it.

## Admins

**Admin → Admins** (super admin only)

- Add another admin with a username and password. New admins must change their password on first login.
- You cannot delete or deactivate yourself, or the last active super admin.

## Activity Log

**Admin → Activity Log** — shows the latest 200 admin actions (logins, saves, deletes). Use the filter box to search.

## Safety tips

- Never share your admin password.
- Log out when you finish, especially on a shared computer.
- Keep a backup of the database and the `uploads/` folder before big changes.
