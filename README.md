# BharatPulse

**India. In focus.**

A complete, self-hosted Indian news website with a modern editorial front end and an advanced admin newsroom. Built in plain PHP 8.3 with **no Composer or npm dependencies**, so it runs on almost any free PHP host.

![Stack](https://img.shields.io/badge/PHP-8.2%2B-777bb4) ![Database](https://img.shields.io/badge/SQLite%20%7C%20MySQL-supported-9e1b32) ![Dependencies](https://img.shields.io/badge/dependencies-none-2f6f4e)

**Live static preview:** <https://raghibsana77-ctrl.github.io/DemoNews/>  
GitHub Pages serves the exported public front end. The admin panel, comments, search and forms need PHP; see [the deployment guide](docs/DEPLOYMENT.md) to run the complete newsroom on any PHP 8.2+ host.

---

## What you get

### Public website
- Newspaper-style home page with breaking ticker, hero lead, latest grid, trending list and newsletter band.
- Sections, tag pages, author pages, search, pagination and related stories.
- Story layouts for **articles, video, audio/podcasts, photo stories and PDF e-papers**.
- Comments (moderated), contact form, newsletter subscribe/unsubscribe, RSS, XML sitemap and `robots.txt`.
- Responsive design, accessible markup, CSS-only visuals when a story has no image.
- Open Graph, Twitter cards and JSON-LD structured data for search engines.

### Admin newsroom
- Dashboard with traffic, publishing and audience stats plus 14-day chart.
- Visual story editor with HTML fallback, slug generation, scheduling, tags, featured/breaking flags and media picker.
- **Chunked uploads** for large files: images, video (MP4/WebM/MOV), audio, PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT and ZIP.
- Media library with search, filters, alt text/captions and safe delete.
- Sections, pages, comments moderation, newsletter list with CSV export, contact inbox.
- Team accounts with **Administrator** and **Editor** roles.
- Site settings (brand, social links, comments/newsletter toggles, ads) and a full audit log.
- Sign-in rate limiting, CSRF protection on every write, secure sessions and prepared SQL everywhere.

---

## Quick start (local)

Requirements: **PHP 8.2+** with `fileinfo`, `mbstring`, `pdo_sqlite`/`sqlite3` and `openssl` enabled.

```bash
# 1. Configure
cp .env.example .env
# Edit APP_URL if your port differs (default http://127.0.0.1:8080)

# 2. Run
php -S 127.0.0.1:8080 -t public public/router.php
```

### Windows shortcut

Double-click **`start-website.bat`**. It finds PHP, creates a local `.env` on first run, starts the server and opens the browser. Run `start-website.bat --no-browser` if you do not want the browser to open automatically.

Open <http://127.0.0.1:8080/setup> and create the first administrator. The wizard can install demo content (14 stories, sections, legal pages and a sample e-paper) or start with an empty newsroom.

> The first account created by the wizard is always an **Administrator**. Passwords need at least 10 characters with a letter and a number.

### Windows note

Use `php.exe` directly if the PHP folder is not on your `PATH`:

```powershell
& "C:\path\to\php\php.exe" -S 127.0.0.1:8080 -t public public/router.php
```

### Docker (optional)

```bash
docker build -t bharatpulse .
docker run --rm -p 8080:80 -v bharatpulse-data:/var/www/html/storage bharatpulse
```

---

## Deployment

The app works on any PHP host: InfinityFree, AwardSpace, Hostinger, cPanel, a VPS or Docker.

**Recommended free setup:** GitHub + GitHub Actions FTP deploy + InfinityFree MySQL.  
Follow the step-by-step guide in [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

In short:

1. Push this project to a GitHub repository.
2. Create a free InfinityFree account and MySQL database.
3. Add the repository secrets listed in the deployment guide.
4. Push to `main`; the workflow lints every PHP file, verifies the schema and deploys over FTP.
5. Open `https://your-domain/setup` once to create the administrator.

> GitHub Pages cannot run PHP. This project is designed for PHP shared hosting instead.

---

## Directory layout

```
app/
  Controllers/      Public + admin controllers
  Core/             Config, DB, auth, CSRF, router, uploader, sanitizer, seeder
  Models/           Data access for posts, media, users, comments, pages…
  views/            Public, admin and auth templates
database/           SQLite and MySQL schemas
public/             Web root (front controller, CSS, JS, favicon)
storage/            Private: database, uploads, chunks, logs, app key
docs/               Deployment and admin guides
```

Only `public/` needs to be web-accessible. The included `.htaccess` files protect everything else, and uploaded media is streamed through PHP with safe MIME types.

---

## Security highlights

- PDO prepared statements for every query; no string-built SQL with user input.
- Argon2id password hashing (bcrypt fallback) and password rehashing on login.
- CSRF tokens on all state-changing requests, including chunked uploads.
- Login throttling per email and IP, generic error messages, session regeneration on sign-in.
- Strict MIME allow-list using `fileinfo`, server-chosen extensions, random filenames and executable-type rejection.
- HTML sanitisation with a DOM allow-list for editor content; all other output is escaped.
- Content Security Policy with per-request nonces, `X-Frame-Options: DENY`, `nosniff`, Referrer and Permissions policies.
- Private storage outside the document root, path-traversal checks and authenticated admin routes.
- Audit log of sign-ins and content changes.

Found a security issue? Please report it privately to the site owner rather than opening a public issue.

---

## Documentation

- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) — GitHub Actions, InfinityFree/MySQL, FTP secrets, troubleshooting.
- [`docs/ADMIN-GUIDE.md`](docs/ADMIN-GUIDE.md) — publishing, uploads, moderation, roles and settings.
- [`docs/SECURITY.md`](docs/SECURITY.md) — threat model, hardening checklist and known limits.

---

## License

Private project template. Replace the brand, content and contact details before publishing. Demo stories are fictional.
