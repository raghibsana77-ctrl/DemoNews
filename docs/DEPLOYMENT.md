# Deployment guide

This guide deploys BharatPulse to **free PHP shared hosting** with **GitHub Actions**. The reference host is [InfinityFree](https://infinityfree.net), but the same steps work for AwardSpace, cPanel hosts, Hostinger and most PHP providers.

> **Live static preview:** <https://raghibsana77-ctrl.github.io/DemoNews/> — the public front end is exported from `docs/` to GitHub Pages. Pages only serves static files, so the admin panel, comments, search and forms are disabled there. Use this guide to put the **full PHP newsroom** online.

---

## 0. Before you deploy

- A GitHub account and a repository containing this project.
- A PHP host with **PHP 8.2+** and `fileinfo`, `mbstring`, `pdo_mysql` (or `pdo_sqlite`) enabled.
- A MySQL database (recommended) or a writable `storage/` directory for SQLite.
- Your site URL (for example `https://bharatpulse.infinityfreeapp.com` or `https://yourdomain.in`).

The project is dependency-free: there is no `composer install` or `npm build` step.

---

## 1. Push the project to GitHub

From the project folder:

```bash
git init
git add .
git commit -m "Initial BharatPulse newsroom"
git branch -M main
git remote add origin https://github.com/raghibsana77-ctrl/DemoNews.git
git push -u origin main
```

`.env`, SQLite files, the app key and uploads are ignored by git on purpose. The workflow generates a production `.env` during deployment.

---

## 2. Create the hosting account and database

### InfinityFree

1. Create an account and add your domain or free subdomain.
2. Open **Control Panel → MySQL Databases** and create a database.
3. Note these values from the control panel:

   | Setting | Example | Where to find it |
   |---|---|---|
   | MySQL host | `sql301.infinityfree.com` | Database details |
   | Database name | `if0_12345678_bharatpulse` | The full name you created |
   | Username | `if0_12345678` | Usually the account prefix |
   | Password | your choice | Set when creating the database |
   | FTP host | `ftpupload.net` | FTP details |
   | FTP username | `if0_12345678` | FTP details |
   | FTP password | your choice | FTP details |
   | Upload folder | `htdocs/` | InfinityFree document root |

4. Keep the database and FTP details handy for the next step.

> On cPanel, the equivalents are **MySQL Databases** and **FTP Accounts**, and the upload folder is usually `public_html/`.

---

## 3. Add GitHub repository secrets

In GitHub: **Settings → Secrets and variables → Actions → New repository secret**. Add:

| Secret | Required | Example / notes |
|---|---|---|
| `APP_URL` | yes | `https://your-domain.example` — no trailing slash, include subdirectory if any |
| `DB_CONNECTION` | yes | `mysql` (or `sqlite` for a small site) |
| `DB_DATABASE` | yes | MySQL: full database name. SQLite: `storage/bharatpulse.sqlite` |
| `DB_HOST` | MySQL | `sql301.infinityfree.com` |
| `DB_PORT` | no | `3306` (default) |
| `DB_USERNAME` | MySQL | `if0_12345678` |
| `DB_PASSWORD` | MySQL | database password |
| `FTP_SERVER` | yes | `ftpupload.net` or your FTP hostname |
| `FTP_USERNAME` | yes | FTP username |
| `FTP_PASSWORD` | yes | FTP password |
| `FTP_SERVER_DIR` | yes | `htdocs/` (cPanel: `public_html/`) |
| `FTP_PROTOCOL` | no | `ftps` (default). If the host rejects TLS, use `ftp` |
| `FTP_PORT` | no | `21` (default) |

The deploy job refuses to run if `APP_URL`, `DB_CONNECTION` or `DB_DATABASE` is missing.

> In GitHub, secret values are encrypted and masked in logs. For a free host that only offers plain FTP, use a unique FTP password and do not reuse it elsewhere.

---

## 4. Deploy

Push to `main` (or run **Actions → Test and deploy → Run workflow**). The workflow:

1. **Lints** every PHP file with `php -l`.
2. **Installs the SQLite schema** in a temporary database and checks the table count.
3. **Writes a production `.env`** from your secrets.
4. **Uploads the project over FTP** to `FTP_SERVER_DIR`.

Files intentionally not uploaded: `.git`, `.github`, runtime uploads/logs/databases, tests, docs, Docker files and `README.md`. The `storage/.htaccess` protection file and everything else the app needs **are** uploaded.

Wait for the deploy step to finish, then visit:

```
https://your-domain.example/setup
```

Create the administrator account and choose whether to install demo content. Setup creates the tables automatically when the database user has `CREATE` permission.

### If automatic table creation fails

Import `database/schema.mysql.sql` in phpMyAdmin, then run `/setup` again. The installer is idempotent.

---

## 5. First-run checklist

- [ ] `/setup` completed; you can sign in at `/admin/login`.
- [ ] `APP_URL` matches the live HTTPS URL (check CSS, admin links and RSS).
- [ ] Upload a test image, PDF and a short audio/video file from **Media library**.
- [ ] Publish a story with a featured image; check `/story/your-slug`.
- [ ] Send a test contact message and a newsletter subscription.
- [ ] Approve a test comment in **Comments**.
- [ ] Open `/feed.xml`, `/sitemap.xml` and `/robots.txt`.
- [ ] Change the demo contact details and social links in **Settings**.
- [ ] Confirm `storage/` is **not** browsable: `https://your-domain/storage/` must return 403.

---

## Document root options

### A. Host document root is the account root (InfinityFree default)

Upload the whole project to `htdocs/`. The root `.htaccess` rewrites requests into `public/` and blocks `/app`, `/database`, `/storage`, `/docs`, `/tests` and dotfiles.

Requirements: Apache with `mod_rewrite` and `AllowOverride` enabled (standard on shared hosts).

### B. Host lets you set the document root to `public/`

Recommended when available. Point the domain/document root at the `public` folder and upload the project one level above it. `public/.htaccess` handles routing. Runtime files and uploads then sit outside the web root.

### C. Subdirectory install (for example `https://example.com/news`)

1. Upload the project to `public_html/news`.
2. Set `APP_URL="https://example.com/news"`.
3. If links misbehave, uncomment `RewriteBase /news/` in `public/.htaccess`.
4. For the root `.htaccess` approach, ensure the rewrite still reaches `public/`.

The router strips the `APP_URL` path automatically.

---

## HTTPS

Use the free automatic SSL certificate provided by your host (InfinityFree, cPanel AutoSSL, Cloudflare). Once HTTPS works:

- Keep `SESSION_SECURE=true`.
- HSTS is sent automatically on HTTPS requests.
- Do not serve the admin panel over plain HTTP.

---

## Backups

- **MySQL:** export from phpMyAdmin or the host control panel.
- **SQLite:** download `storage/bharatpulse.sqlite` (and `-wal`/`-shm` while the site is idle).
- **Media:** download `storage/uploads/` over FTP. Uploaded media is deliberately excluded from deployments, so redeploying code never deletes it.
- **Key:** back up `storage/app.key`. Losing it invalidates signed IP hashes and existing remember-me-style tokens (sessions simply require a new sign-in).

---

## Email

BharatPulse does **not** send email by itself: the contact form and newsletter store data in the admin panel. To send notifications or newsletters, connect your host's SMTP service or a provider such as Brevo/Mailgun from a small custom script. This keeps the core dependency-free and avoids spam issues on free hosts.

---

## Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| 500 error after deploy | Missing extension, bad DB credentials, or `storage/` not writable. Set `APP_DEBUG=true` temporarily, reproduce, then read `storage/logs/php-error.log`. Turn debug off again. |
| Redirect loop to `/setup` | Database has no tables or no users. Check DB credentials and `CREATE` permission; import the schema manually. |
| CSS/JS or images missing | `APP_URL` is wrong. It must be the exact public base URL, including `https://` and any subdirectory. |
| Uploads fail with "fileinfo required" | Enable the `fileinfo` PHP extension in the host panel. |
| Large uploads fail | The browser uses chunked uploads; ensure `UPLOAD_MAX_MB` and the host's `upload_max_filesize`/`post_max_size` are at least one chunk (`CHUNK_SIZE_MB`, default 2 MB). |
| "Security token expired" | Cookies blocked or the session expired. Refresh, allow cookies, and sign in again. |
| FTP deploy authentication error | Recheck `FTP_SERVER`, username, password and `FTP_SERVER_DIR`. Try `FTP_PROTOCOL=ftp` if FTPS is unsupported. |
| FTP deploy uploads but site shows old files | Check the remote folder. On InfinityFree it must be `htdocs/`, not the account root. |
| Images return 404 | Uploaded media is not deployed from your local machine. Upload media in production, or copy `storage/uploads/` over FTP after taking a backup. |
| Admin login rate-limited | Wait `LOGIN_WINDOW_MINUTES` (15 minutes by default) or clear rows in `login_attempts` from phpMyAdmin. |

---

## Updating the live site

```bash
git add .
git commit -m "Update headlines layout"
git push
```

The workflow redeploys changed files. Database tables, uploads and `.env` are preserved. If a release changes the schema, add the new SQL manually or write a migration before deploying.
