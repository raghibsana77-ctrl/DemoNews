# Admin guide

Sign in at `/admin/login`. The first account created by `/setup` is an **Administrator**.

## Roles

| Capability | Administrator | Editor |
|---|---|---|
| Dashboard, stories, sections, media, comments, pages | ✅ | ✅ |
| Newsletter list, contact inbox | ✅ | ✅ |
| Site settings | ✅ | — |
| Team & roles | ✅ | — |
| Audit log | ✅ | — |

Editors cannot open administrator-only screens even by typing the URL. The last active administrator cannot be demoted, disabled or deleted.

---

## Dashboard

Shows published/draft/scheduled counts, total views, comments awaiting moderation, subscribers, unread messages, a 14-day publishing chart, recent stories and recent audit events.

## Publishing a story

**Stories → New story**

1. **Headline** — required. The slug is generated automatically; edit it if you want a custom URL.
2. **Content type** — article, video, podcast/audio, photo story or e-paper (PDF).
3. **Body** — use the visual editor or switch to HTML. Content is sanitised on save:
   - Allowed: paragraphs, headings, lists, tables, links, images, figures, blockquotes and YouTube/Vimeo embeds.
   - Removed: scripts, event handlers, inline styles, dangerous URLs, forms and unknown tags.
4. **Excerpt** — optional; auto-generated from the body when blank.
5. **Section and author** — choose from existing sections and team members.
6. **Featured media** — image, video or audio used in cards and at the top of the story.
7. **Attachment** — PDF (e-paper), document or ZIP download link.
8. **Tags** — comma-separated; a maximum of 12.
9. **Flags** — featured (home page), breaking (ticker) and allow comments.
10. **Status and date**:
    - **Draft** — not public, may be undated.
    - **Published** — public immediately if no date is set.
    - **Scheduled** — must be a **future** date/time in the newsroom timezone.
    - **Archived** — hidden from public lists but kept in the admin.
11. **SEO** — optional meta title/description; fallbacks are used automatically.

Use **Preview** from the story list to open the public URL. Quick status buttons let you publish, draft or archive without opening the editor.

### Timezone

All dates are entered in the timezone configured by `APP_TIMEZONE` (default `Asia/Kolkata`) and stored in UTC. The public site displays them in the same newsroom timezone.

### Media-specific layouts

- **Video**: attach an MP4, WebM, OGG or MOV as featured media. Without one, the story shows a helpful note.
- **Podcast/audio**: attach MP3, M4A, WAV, OGG or WebM audio as featured media.
- **E-paper/PDF**: attach a PDF. Readers get an inline viewer plus a download/open button.
- **Photo story**: attach an image as featured media and add the gallery in the body.

---

## Media library

**Media library** lists images, video, audio, PDFs and documents.

- Drag files onto the drop zone or click **browse**. Large files upload in 2 MB chunks and show progress.
- Allowed types: JPG, PNG, WebP, GIF, MP4, WebM, OGV, MOV, MP3, M4A, WAV, OGG, PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT and ZIP.
- The server verifies the real MIME type with `fileinfo`; renamed executables are rejected.
- Filenames are randomised and stored privately. Media is served through `/media/{id}` with correct headers and HTTP range support (seeking in audio/video).
- Add alt text for accessibility and captions for credits.
- Deleting media removes the file and clears it from any story or profile that used it.
- The **picker** inside the story editor lets you reuse existing media without leaving the page.

The upload limit is `UPLOAD_MAX_MB` (default 300 MB). Chunk size is `CHUNK_SIZE_MB` (default 2 MB).

---

## Sections and pages

- **Sections** control navigation and story categories. A section with stories cannot be deleted until those stories are moved.
- **Pages** are standalone documents (About, Privacy, Terms, Advertise, etc.). Content is sanitised exactly like stories. Pages appear in the footer when published.

## Comments

New comments are **pending** until approved.

- Filter by pending/approved/spam.
- Approve, return to pending, mark spam or delete.
- Reply threads are limited to one level deep; the reply button pre-fills the parent comment.
- Comments can be disabled globally in **Settings** or per story in the editor.

## Newsletter

- Subscriptions from the public footer/article pages appear here.
- Toggle a subscriber between active and unsubscribed, or delete them.
- **Export CSV** downloads email, name, status and signup date. Cells are neutralised against spreadsheet formula injection.
- Readers can unsubscribe through the signed token in their link; the admin never needs to handle it manually.

## Contact inbox

Messages from `/contact` are stored with status **new** or **read**. The form includes a honeypot and per-IP throttling. Mark messages read or delete them. Nothing is emailed automatically.

## Team & roles

- Create accounts with a name, email, role, password and bio.
- Change a password at any time; share it through a secure channel.
- Disable an account without deleting it (blocks sign-in immediately).
- Prevent removal of the final administrator.

## Settings

- Brand name, tagline, description and footer text.
- Contact email, phone and address.
- Social links (must be full `https://` URLs).
- Toggle comments, newsletter, breaking ticker and ads.
- Header ad text and a homepage note.
- Timezone label shown next to story timestamps (display only; the actual timezone comes from `APP_TIMEZONE`).

## Profile and audit

- **My profile** updates your own name/email/bio and password. Changing the password requires the current one and rotates your CSRF token.
- **Audit log** records sign-ins, sign-outs, content changes, uploads, moderation, settings and team changes with actor, IP hash and time.

---

## Editorial tips

- Keep headlines under ~70 characters for search results.
- Always add alt text to images.
- Use one featured image per story; reuse it for social cards.
- Schedule major stories a few minutes ahead and check the public page.
- Archive outdated live blogs instead of deleting them; URLs stay valid.
- Back up the database and `storage/uploads/` before bulk changes.
