# Faiq Imran Portfolio — Railway deploy (temporary live site)

Same pattern as the Jhang Elite Club Railway deploy. No domain is
hardcoded anywhere: `SITE_URL` comes from env or
`RAILWAY_PUBLIC_DOMAIN`, and the database comes from env vars.

## Steps

1. **GitHub repo** — create a repo (e.g. `arcsale/faiq-portfolio`)
   and push this `website/` tree to `main`. Push with git CLI, not
   with a tool that cannot carry binary files: `assets/img/*.webp`
   and `assets/img/covers/*.jpg` are real binary files in this repo.
2. **Railway project** — create a project, add the **MySQL plugin**
   (it creates the database + a volume), then add a web service from
   the GitHub repo, branch `main`, **Dockerfile** builder.
3. **Link the database** — in the web service, link the MySQL service
   (Railway calls this "Connect" / service variables). That provides
   `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER` and
   `MYSQLPASSWORD` automatically. `RAILWAY_PUBLIC_DOMAIN` is set by
   Railway itself. No other env var is required; `SITE_URL` can be
   set explicitly if a custom domain is used later.
4. **Deploy** — Railway builds the image and starts it. On first
   boot the entrypoint waits for MySQL, then imports `install.sql`
   automatically (only if the `settings` table is missing). Check the
   deploy logs for `First-boot DB import: done.`
5. **Open the site** — the public domain is
   `https://<service>.up.railway.app`. Check Home, the 2-second
   welcome screen, both hero banners, and the footer.
6. **First admin login** — `/admin/login.php`, username `faiq`.
   The temporary password was given to Faiq separately; first login
   forces a password change. Then go to Admin → Settings → Email
   (SMTP), enter SMTP credentials and press **Send Test Email** so
   contact-form emails reach `faiqimran437@gmail.com`. Until then,
   messages still save in the CMS inbox.

## Things to know

- **Railway filesystem is ephemeral.** Uploaded photos, CV
  replacements and payment screenshots are lost on every redeploy.
  A permanent host needs object storage or a normal shared host.
- **Trial** — Railway trial credit runs out; this is a temporary
  live link only, same as the JEC site.
- **Video downloads** — the 3 downloader tools need `yt-dlp` on the
  server for direct downloads. It is not in this image; without it
  the tools show their honest "not set up yet" message. Add it to
  the Dockerfile later if downloads are wanted live.
- **Third banner** — the slider works with 2 banners now; add the
  third from Admin → Hero Banners when the photo is ready.
