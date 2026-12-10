# Security notes

BharatPulse is built for small newsrooms on shared hosting. It removes most common web risks, but no PHP application is "unhackable". This page explains what is protected, what is not, and how to harden a deployment.

## Built-in protections

### Authentication and sessions
- Argon2id password hashing with automatic rehash on sign-in (bcrypt fallback).
- Password policy: at least 10 characters, including a letter and a number.
- Generic sign-in errors to avoid account enumeration.
- Per-email and per-IP login throttling (`LOGIN_MAX_ATTEMPTS`, `LOGIN_WINDOW_MINUTES`).
- Session ID regeneration on sign-in and every 30 minutes.
- Idle timeout (`SESSION_LIFETIME_MINUTES`), HttpOnly + SameSite=Lax cookies, Secure cookies on HTTPS.
- Accounts can be disabled instantly; the final administrator cannot be removed.
- Role checks are enforced in controllers, not only by hiding menu links.

### Request integrity
- Every state-changing request requires a CSRF token, including uploads and chunk assembly.
- The token is rotated on sign-in and password change.
- JSON and form responses are handled consistently; failed CSRF checks return 419 without executing the action.
- Post/redirect/get avoids accidental form resubmission.

### Data access
- PDO prepared statements with native prepares and exceptions.
- Sort columns/limits are never taken raw from user input.
- Search terms escape `LIKE` wildcards.
- IP addresses are stored as HMAC-SHA256 hashes, not plaintext.
- Audit log records security-relevant actions.

### Output and content
- A DOM-based allow-list sanitizer runs on story/page HTML at save time.
- Scripts, event handlers, `javascript:` URLs, inline styles, forms, embeds outside YouTube/Vimeo and unknown tags are removed.
- All other output is escaped with `htmlspecialchars` (`ENT_QUOTES`).
- CSP with per-request nonces, plus `X-Frame-Options: DENY`, `nosniff`, Referrer-Policy, Permissions-Policy and COOP.
- JSON-LD escapes `<`, `>`, `&`, quotes and apostrophes to prevent script-context breakout.
- Share links are URL-encoded.

### Uploads and media
- Allow-list of real MIME types via `fileinfo`; client-supplied extensions are ignored.
- Image dimensions are validated with `getimagesize`.
- Server-generated random filenames and extensions.
- Files live in `storage/uploads/`, outside `public/`, and are streamed through PHP with `Content-Type`, `nosniff` and range support.
- `storage/.htaccess`, the root `.htaccess` rewrite rules and an explicit private-folder block prevent direct access when the document root is the project root.
- Path traversal is checked against the real uploads directory before every read or delete.
- Chunk sessions are bound to the signed-in user, expire after 24 hours and verify the final size.
- ZIP/DOCX files are stored, not executed; PHP/Apache never run files from storage.

### Database and deployment
- SQLite and MySQL schemas are installed idempotently.
- Setup is locked as soon as an administrator exists.
- Production `.env` is generated from GitHub secrets; the real file is excluded from git.
- The app key lives in `storage/app.key` and is generated once.

## Deployment hardening checklist

- [ ] Serve the site over HTTPS; keep `SESSION_SECURE=true`.
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] Use a MySQL user limited to the app database (no global privileges).
- [ ] Ensure `storage/` is writable but not web-accessible; test `/storage/` returns 403.
- [ ] Restrict control-panel/FTP access and use a unique password, ideally with 2FA on the host and GitHub.
- [ ] Keep PHP, the host panel and this application updated.
- [ ] Back up the database and `storage/uploads/` regularly; test a restore.
- [ ] Set the real contact email and remove demo content before launch.
- [ ] Review the audit log after adding team members.
- [ ] Do not enable `APP_DEBUG` on the live site.

## Known limitations

- **No built-in email delivery.** Contact/newsletter data stays in the admin panel; connect SMTP deliberately if you add notifications.
- **No two-factor authentication (yet).** Use a strong unique password and host-level protections.
- **No malware/AV scanning.** Files are type-checked and stored non-executably, but a malicious PDF or DOCX is not scanned.
- **No CAPTCHA.** Public forms rely on a honeypot, rate limits and moderation. Add a privacy-friendly CAPTCHA if spam becomes a problem.
- **Moderation is manual.** Comments are pending by default; nothing reaches the public without approval.
- **PHP sessions use the host's session storage.** In a multi-server setup, configure shared session storage or a database session handler.
- **Shared hosting limits.** Some hosts disable `fileinfo`, block large uploads or ignore Apache directives. Check the host's PHP configuration.
- **The audit log is append-only from the app, not cryptographically tamper-proof.** A database administrator can alter it.

## Reporting a vulnerability

Contact the site owner privately with the affected URL, a short reproduction and any proof-of-concept. Do not publish details or test against a live newsroom without permission. Please avoid destructive testing, bulk scraping or accessing other users' data.
