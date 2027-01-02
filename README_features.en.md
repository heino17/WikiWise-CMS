# WikiWise CMS – Features & Usage

This file describes the **actual feature set** and **usage** of the CMS as implemented in the code. It complements `README.en.md` (overview/installation) and `SECURITY.md` (security model).

- **Updated:** December 2026
- **Version:** 1.109.15
- **System:** file-based PHP CMS without a database
- **All data** lives in `data/` (JSON + uploads). A folder copy is a complete backup.

---

## Contents

1. [Basic principle & data storage](#1-basic-principle--data-storage)
2. [Installation & first login](#2-installation--first-login)
3. [Login, roles, account lock](#3-login-roles-account-lock)
4. [Admin dashboard](#4-admin-dashboard)
5. [Page management](#5-page-management)
6. [Page editor (TinyMCE)](#6-page-editor-tinymce)
7. [Tags](#7-tags)
8. [Page structure & menus](#8-page-structure--menus)
9. [Files (upload folder)](#9-files-upload-folder)
10. [Settings](#10-settings)
11. [Colour palettes, light/dark, backgrounds](#11-colour-palettes-lightdark-backgrounds)
12. [Languages & multilingual support](#12-languages--multilingual-support)
13. [River view](#13-river-view)
14. [Front-end usage](#14-front-end-usage)
15. [Themes](#15-themes)
16. [Cookie notice](#16-cookie-notice)
17. [Backup & restore](#17-backup--restore)
18. [Offline mode](#18-offline-mode)
19. [Markdown import & export](#19-markdown-import--export)
20. [Plugins, hooks & filters](#20-plugins-hooks--filters)
21. [Security behaviour (summary)](#21-security-behaviour-summary)
22. [Accessibility](#22-accessibility)
23. [Contact form & inbox](#23-contact-form--inbox)
24. [Search engines, sitemap & redirects](#24-search-engines-sitemap--redirects)
25. [Requirements & limits](#25-requirements--limits)

---

## 1. Basic principle & data storage

- No database server: pages, users, menus and settings are stored as JSON files in `data/`.
- Writes are atomic (temporary file + `flock` + `rename`), so concurrent access never produces half-written files.
- `data/` is blocked by `.htaccess` – **except** `data/uploads/` (publicly readable).
- Broken JSON files are detected while reading and preserved byte-for-byte as a `.kaputt` copy under `data/corrupt/` before they can be overwritten (at most 20 copies per file, protected by its own `.htaccess`); see section 17.
- All output is escaped (`e()`); page content is additionally sanitised server-side (HTML allowlist).

| File / folder | Content |
|---|---|
| `data/pages.json` | All pages including content, status, language, tags, structure |
| `data/users.json` | Users with password hash, role, email, lock status |
| `data/menus.json` | Menu assignment and labels (header/sidebar/footer) |
| `data/settings.json` | Global settings |
| `data/ratelimit.json` | Failed login attempts per IP identifier (runtime data, IP only as hash) |
| `data/login-log.json` | Login attempts of the last 30 days (runtime data, IP only as hash) |
| `data/stats.json` | Visitor statistics: views per day and page of the last 365 days (runtime data, no statistics cookies/IPs, at most one view per browser session) |
| `data/revisions.json` | Previous page revisions (last 20 per page, complete copy) |
| `data/uploads/` | Media & files (with protective `.htaccess`) |
| `data/snapshots/` | Server snapshots (ZIP, blocked by `.htaccess`) |
| `data/corrupt/` | Automatic `.kaputt` copies of damaged JSON files (blocked by `.htaccess`, not in backups) |
| `data/readme-cache/` | Cached README copies from the GitHub fallback (not in backups) |
| `demos/` | Bundled demo archives (`*.zip`), shown as a selection list; details in `demos/README.md` |

---

## 2. Installation & first login

1. Copy the project folder into the web root (e.g. `/cms-wikiwise/`).
2. Open the URL in a browser. As long as **no user** exists, the system automatically redirects to the installer (`/admin/install`) – every other path as well.
3. Fill in the installer form:
   - **Site title** (default: “WikiWise CMS”)
   - **Username** (required)
   - **Email** (optional)
   - **Password** + **Repeat password** (at least 8 characters, must match)
   - optional: **Demo** under “Start with demo content” – choose from `demos/` or upload a file (see section 17)
4. After submitting, the first **admin** is created and automatically:
   - a home page `home` (title “Startseite”, language German, **published**, in the header menu as “Start”),
   - a header menu containing this page,
   - the settings saved with the chosen site title.
   - If a demo file was uploaded, it replaces pages, menus, branding and appearance; the fresh state is saved as a snapshot beforehand.
5. Redirect to the login at `/admin/login`. The message states whether the demo was applied.

> The installer is only reachable while `users.json` is empty. Afterwards the normal login applies.

**Language before login:** the language switcher at the bottom of the sidebar is also active on the installer and login page. A switch applies immediately to the interface (all installed languages) and persists; the current page is reloaded.

**Write permissions on `data/`**
The web server (usually user `www-data`) must be allowed to create files in `data/`. After copying the folder, `data/` often still belongs to your own user; the installation then aborts with a corresponding message. Fix:

```bash
chgrp -R www-data data
chmod -R g+w data
```

The installer checks writability in advance and states this cause in plain text instead of only reporting “Could not create user”.

---

## 3. Login, roles, account lock

**Login** (`/admin/login`)
- Username + password, CSRF-protected.
- **Rate limit:** max. 5 failed attempts per IP in 15 minutes; afterwards “Too many attempts”. Only failed attempts are counted; a successful login resets the counter.
- Locked accounts are rejected with their own message.
- After a successful login, a welcome flash message and redirect to the dashboard.
- **Two-factor sign-in (2FA, since 1.105.0)** – optional per user under *Security → Two-factor sign-in* (every signed-in person, including editors). After the password, a code step (`/admin/login/2fa`) follows; only a valid code creates the session. Methods: **authenticator app** (TOTP, QR code + manual secret, 30-second codes) and/or **email code** (6 digits, valid 10 minutes, stored hashed only; sent via the existing mail setup). Both may be active at once. Plus 8 single-use **recovery codes** (shown once on setup, stored hashed only) for a lost phone. Wrong codes count towards the login rate limit and the sign-in log; after 5 failed attempts in the intermediate step, a fresh password sign-in is required. With 2FA enabled, “Keep me signed in” does **not** bypass it. Admins can wipe a person’s 2FA from the user list via *Reset 2FA* (emergency exit if a device is lost).
- **Login log:** every attempt is stored in `data/login-log.json` with time, attempted name, result (`Signed in`, `Failed attempt`, `Account locked`, `Rejected`) and browser; the IP is stored only as a hash. The file keeps 30 days or at most 500 entries and is not part of backups.
- **“Security” page** (`/admin/security`, admins only): metrics of the last 24 hours, last login, currently locked accounts with remaining time and the log; “Clear log” clears it after confirmation. Also the **Data integrity** section with check status of all `data/*.json`, list of damaged files (name, size, modification time, error) and the preserved `.kaputt` versions; “Check again” starts a new check.

**Logout** (`/admin/logout`) ends the session, starts a fresh anonymous session (so the logout message appears) and redirects to the home page.

**Roles**
- **admin:** everything – pages, menus, users, files, settings, backups.
- **editor:** create/edit/delete pages, tags, Markdown import/export. **No** access to menus, users, files, settings, backups (403 there).

**Locking**
- Only admins may lock/unlock other users.
- **Administrators can never be locked** (toggle is disabled, “Protected”).
- A lock takes effect **immediately**, including for active sessions (checked on every admin request).
- Your own account cannot be deleted; the **last admin** cannot be deleted.

**Password rules:** at least 8 characters (installer and user form). When editing, an empty password field means “unchanged”.

---

## 4. Admin dashboard

`/admin` shows cards and (admins only) server information.

**Cards**
- **Website status:** Online / Offline (link to settings).
- **Current home page:** title + slug, link “View page”.
- **Pages:** count, link to page list.
- **Menu items:** total plus breakdown per language.
- **Files (/uploads):** count, link to file manager.
- **Server snapshots:** count, link to backups.
- **Users:** count, link to user management.
- **Inbox** (admin only): unread messages as a large number, plus total and spam share; link “Open inbox”. The card appears as soon as the contact form is active or messages exist.
- **Cards reorder & remember (server-side):** The drag handle (⠿) on each card reorders the row (mouse, finger or stylus); with a mouse, pin and handle appear only on hover over the card, on touch devices they stay visible. order, visible cards and collapsed state are saved immediately per user in `data/dashboard-cards.json` – clearing the browser storage no longer loses them. The file is excluded from backups.
- **Cards collapsible:** The “Cards” button at the top right collapses/expands the whole card row; the pin button (📌) on each card decides whether it stays visible when collapsed or is hidden. Remembered server-side per user in `data/dashboard-cards.json` – without JS everything stays visible.
- **Total size:** sum of all files in the project folder (excluding `.git`), plus file count and shares for uploads, snapshots and update backups (`data/updates/`); button “↻ Measure again”. The value is cached for 10 minutes (`data/install-size.json`) and discarded after uploads, deletions and snapshots – so the dashboard does not measure the whole folder on every load. With unreadable subfolders it shows “partly (folder not readable)”.
- **Visitor statistics** (admin only): views today as a large number, plus the total of the last 30 days; link “Open statistics”. Signed-in users are not counted and at most one view is counted per browser session, so repeated visits of your own barely change the card.
- **Security** (admin only): failed attempts of the last 24 hours as a large number, plus the last login with username and “2 hrs ago” as well as currently locked accounts; link “View logins”. As soon as there are failed attempts or a lock, number and border turn red (`has-fails`). The card sits behind “Total size”.
- **Integrity warning** (all admin pages): if a JSON file in `data/` is empty, unreadable or not valid JSON, a red warning block appears at the top with filename, size, modification time and cause plus links to details and backups. On the Security and Backups pages the detailed blocks appear instead.
- **Demo content** (admin only): choose or upload a demo archive. Can be hidden under Settings → Extras.

**Server & PHP environment (admin only)**
- PHP version and SAPI, loaded `php.ini`
- Upload limits: `upload_max_filesize`, `post_max_size`, `max_file_uploads`, effective upload limit in MB
- `memory_limit`, `max_execution_time`
- Web server software and HTTP/HTTPS detection (including reverse proxy via `X-Forwarded-Proto`)
- Writability of `data/` and `data/uploads/`, free disk space
- Available extensions: `zip`, `fileinfo`, `mbstring`, `dom`, `gd` (✓/✗)

The admin sidebar shows: Dashboard, Pages, (Admin:) Menus, Users, Files, Inbox (with counter), **Visitor statistics**, Settings, Backups, Security, “View page”, Logout, language switcher and the light/dark toggle.

**“Visitor statistics” page** (`/admin/stats`, admins only)
- **Privacy-friendly:** no statistics cookie of its own, no IP address, no external request. Only daily numbers per page are stored in `data/stats.json`; entries older than 365 days drop out automatically.
- **Counted is** one genuine page view (GET) of a published page including the contact page – **at most one per browser session**: a marker in the existing PHP session prevents clicks, reloads or browsing through your own pages from multiplying the numbers. Not counted are signed-in users, obvious bots, empty browser identifiers, POST requests, preview links and browser prefetches/prerenders.
- **View:** metrics (today, yesterday, last 7/30 days, total), bar history of the last 30 days and the ten most popular pages of the last 30 days with views today, total and share bars. Deleted pages remain in the list with their slug (without link).
- **Reset:** “Reset statistics” empties the file after confirmation (CSRF-protected).
- **Off switch:** under Settings → Extras the counting can be disabled (`stats_enabled`, default: on). Recorded values remain; the page then shows a notice.
- `data/stats.json` is one of the runtime files and is excluded from backups and demo exports.

The lower group always sits at the bottom edge of the sidebar, even without navigation (installation, login). Order from top to bottom: **colour palette and light/dark toggle** (with logout), **language switcher**, and at the very bottom the **version number**. Long navigation lists scroll in between.

The sidebar is 180 px wide, narrow enough to give the content most of the space. The brand at the top is compact: logo at most 26 × 30 px, title on one line (titles that are too long are shortened with “…” and the full title appears as a tooltip), below it the slogan in a small font (about 10 px, wrapping if needed). The navigation list uses the full width; for wide sidebars its width can be limited via the CSS variable `--admin-nav-width` (default: `100%`):
```css
.admin-sidebar { --admin-nav-width: 170px; }
```
On phones (up to 670 px) the navigation sits as a fixed two-column grid with equal-sized cells (instead of wrapping by text length); brand and slogan are somewhat larger there. In addition, the whole menu (navigation including logout, palette, language and version number) can be **collapsed** there via the ☰ button next to the brand: it starts collapsed (a stored choice is kept), tapping a menu item collapses it again so the content is visible right away. On desktop everything stays visible as before.

With the keyboard, the first stop is the “Skip to content” link. Without it, you have to go through all navigation items – see [Accessibility](#22-accessibility).

---

## 5. Page management

`/admin/pages`

### Page list
- Table with title, slug, language flag, status, **Updated**, menu (yes/no) and actions.
- **Search** (title, slug, language, status, menu label, parent page, translations, date) and **language filter**.
- **Parent as draft:** switching a page to draft (or by schedule) temporarily takes its subpages with it – they stay published in `pages.json` unchanged but are unreachable publicly and absent from menus, search, river, feed, sitemap and theme cards/pagers. As soon as the topmost parent is published again they return without being toggled individually; missing parents or cycles are ignored (the page’s own status counts).
- **Sorting** by clicking column headers (title, slug, language, status, updated, menu; ascending/descending, ▲/▼); the selected sort order is kept for the session (tab).
- **Disabled languages:** Pages in languages switched off under Settings → Languages (e.g. leftover contact system pages) do not appear in the list. As soon as the language is enabled again, they are back immediately.
- Result counter “x / y pages”, empty state when there are no results.
- The home page is marked with 🏠.
- **Subpages:** For subpages a muted line **↳ parent page** appears below the title (links to the parent page’s editor); parent pages carry a badge **▾ n subpages** (direct subpages).
- **Translations:** Small flags of the registered translations appear next to the language flag (tooltip with language names).
- **Menu:** Tooltip states where the page appears in the menu (header, sidebar, footer).
- **Updated:** Date and time of the last change; clicking it opens the page’s revision list.
- Actions per row: **View** (new tab), **Edit**, **Delete** (with confirmation).
- Button **New page**, and – if tags exist – **Edit tags**.
- Below, collapsible: **Markdown import** and **Markdown export** (see section 19).

### Create/edit page
`/admin/pages/new` or `/admin/pages/edit?slug=…`

| Field | Meaning |
|---|---|
| **Title** | Required. Without a slug, the slug is generated from it. |
| **Slug (URL)** | URL short name; empty = from title. Normalised (lowercase, hyphens). `fluss` is reserved. |
| **Parent page** | Slug of the parent page (suggestion list, filtered by the selected language). Empty = top level. |
| **Status** | Draft / Published. Drafts and scheduled pages return 404 publicly, visible to signed-in users. |
| **Language** | The page belongs to one active language. |
| **Page title in content** | Default (settings) / Always show / Hide. |
| **Pagination** | Default (settings) / Always show / Hide, right beside “Theme for this page”. “Hide” removes the page completely from the previous/next sequence so neighboring pages skip over it; “Always show” overrides the global switch (see section 15). |
| **Translation (per other language)** | Slug of the translated page; suggestion list per target language. |
| **Tags** | Comma-separated; pill editor with suggestions (per language), Enter/comma confirms, × removes. Max. 50 characters per tag, max. 30 per page. |
| **Content** | TinyMCE editor (see section 6). |
| **Show in menu** | Toggle for **Header**, **Sidebar**, **Footer** (controls menu membership). |
| **Scheduled publishing** | Directly below the menu toggles: “Publish on” and “Back to draft on”, both optional (see below). |
| **Order** | Maintained via the page structure/drag & drop (hidden field). |

**Actions at the bottom**
- **Save** – stays in the editor (also after a slug change).
- **Save/close** – returns to the page list.
- **Cancel** – returns to the list.
- **Duplicate page** (only for an existing page) – creates a copy as a **draft**; content, language, tags and parent page are copied, **translations and menu assignments start empty**. Confirmation dialog.

**Slug rules**
- Duplicate slug → error message, unless it is the same page.
- When renaming, translation references pointing to the old slug are cleaned up.
- A page cannot be its own translation.
- New pages without an order receive `max + 10`.

**Preview / editing in the front end:** signed-in users see drafts and an “Edit page” link at the end of the page.

### Scheduled publishing
Below the menu toggles are two optional time fields. If one is missing, the plain status switch applies.

- **Publish on:** the page counts as **scheduled** (`Scheduled`) until this point and returns 404 publicly – afterwards it appears on its own. A future date automatically sets the status to “Published”; otherwise the field would have no effect.
- **Back to draft on:** from this point the page disappears again (404) and the page list shows “Automatically set back to draft since…”. The stored status remains “Published” – the field can be cleared at any time, then the switch applies again.
- **No background service:** the check happens on every page view, menu, river view and home page determination. There is no cron job a host would have to set up.
- **Time zone:** the server's local time is stored, exactly what is in the field – no conversion to UTC. Which zone applies is shown directly under the fields (“Server time applies: 13.12.2026, 18:42 (Europe/Berlin)”). For this, the CMS adopts the operating system's zone (`/etc/localtime`, `TZ` or `/etc/timezone`) unless php.ini sets a zone itself; without this, PHP would run in UTC on many hosts and an appointment at “9:00” would be off by an hour.
- **Effect:** scheduled and withdrawn pages also disappear from menus, the page structure, the river and demo export. Signed-in editors still see them.
- **Limits:** both times are independent; if “Back to draft” is earlier than “Publish”, the page stays closed. An invalid value is discarded and shown as a message; the remaining inputs are still saved.

### Preview link for drafts
In the editor, between tags and content, there is a separate **Preview link** box. It applies only to the page currently being edited.

- **Create preview link** generates a random key; the link is `/vorschau/<slug>?t=<key>`.
- Anyone with the link sees the page **even as a draft** – without signing in. That is the point: review by colleagues, clients or friends before publishing.
- The page then carries a coloured **Preview** banner at the top with a notice that it is not public. It also sends `X-Robots-Tag: noindex` and `Cache-Control: no-store`; search engines do not index it and there is no cache.
- **Copy** puts the link on the clipboard (on `http://` without `localhost` the button selects the field, then Ctrl+C). **Open** shows the preview in a new tab.
- **Create new link** replaces the key – previously shared links stop working. **Revoke link** deletes it completely.
- When **renaming** the slug, the key moves with it; when **deleting** the page, it disappears.
- The keys live in `data/preview.json` (not in `pages.json`, so they do not end up in page exports or demo archives) and are excluded from backups.
- Forms, such as the contact page, are **not** submitted by the preview – a test click on the draft does not send mail. A new draft gets the link only after the first save.

### Versions (earlier revisions)
At the very bottom of the editor sits the **Versions** box with the number of stored revisions and the **View versions** button (`/admin/pages/revisions?slug=…`).

- **Automatic:** every save stores the revision valid until then before the new one is written (per-page retention without cron jobs or manual buttons). If nothing changed, no duplicate is created – the timestamp does not count as a change.
- **Up to 20 revisions per page** (configurable at the bottom of `/admin/pages`: global 0–500, 0 = off; via filter `page_revisions_limit`) with date, user, title, language and status. Each revision is a complete copy of the page so it can be restored without rebuilding. When lowering the limit, excess revisions are deleted immediately.
- **Preview** opens the chosen revision in a new tab in the normal site layout before restoring – with a notice banner (date, user) and a link back to the version list. Previews are not counted and carry `noindex`.
- **Restore** (with confirmation) sets title, content, description, tags, menu toggles and schedule to the state of the selected revision; the slug stays current. The previously valid revision is itself saved as a version – so a restore is just as reversible as a normal save. For system pages (home page, contact page), locked fields stay unchanged.
- **Rename:** revisions move when the slug changes. **Delete** removes the page's revisions.
- Stored in `data/revisions.json`; the file is content and therefore – unlike statistics or logs – part of backups.

---

## 6. Page editor (TinyMCE)

Self-hosted **TinyMCE 6.8.5** under `assets/tinymce/`, no external requests.

- **Language** of the editor interface follows the admin language; English is in the core, the other seven installed languages use local language packs under `assets/tinymce/langs/` (`de`, `es`, `fr_FR`, `ja`, `ko_KR`, `ru`, `zh_CN`), otherwise English applies.
- **Skin** follows the active light/dark mode (oxide / oxide-dark).
- **Remembered editor height:** As in the Theme Workshop, the browser also remembers the height you dragged to here (localStorage `ww-page-editor-height`) – the next page form (new or edit) starts the editor at that height. Height only, never width. The “Content” field carries a `scroll-margin-top` aligned to the pinned action bar, so its label and the editor top stay visible when jumped to instead of sliding underneath it; “Save & stay” returns with the `#content-field` anchor, and a small correction repositions the label right below the sticky bar once TinyMCE has started. A switch right next to “Content” (“Anchor: jump to content after saving”, with tooltip) turns this jump off – the browser remembers the choice and it travels as a hidden field, so the redirect only appends the anchor when on; e.g. a pure Draft→Published save then lands at the top again.
- **Address cloaking:** In the editor, wrap selected text with the 🔒 button (a Unicode glyph instead of an SVG drawing) (right after the callout-block button) into a protected address block – only an encrypted data block is stored (`div.ww-cloak` with `data-ww-cipher`); name, postal address and email appear only via JavaScript in the browser (email automatically as a `mailto:` link, web addresses (http/www.) as links opening in a new window (shown linked in the editor card, too); real editor links in the selection – even with custom text and “new window” – travel along encrypted). Without JavaScript a notice remains. Double-click a cloak card in the editor to edit it in place (click elsewhere or Esc closes; every keystroke re-encrypts) – a single click selects the whole card and lets you drag it to another position (like an image); deleting with Del still works. The **“Protect address blocks (cloaking)”** switch under Settings → Appearance turns decoding off (blocks then stay visible as text instead of code).
- **Two toolbar rows:** Undo/Redo · Formats · Bold/Italic/Underline · Alignment · Lists · Link/Unlink · Image · Gallery · Media · Table · Callout block; second row font family/size, text/background colour, clear formatting, find/replace, special characters, emoticons, date, code, fullscreen.
- **Plugins:** lists, link, image, table, media, code, fullscreen, help, wordcount plus accordion, charmap, emoticons, insertdatetime, searchreplace.

**Media library (image/media button)**
- Dialog with all images/videos/PDFs from `data/uploads/` **including subfolders** (e.g. `gallery/…`, shown with path; newest first, max. 200 entries).
- Search field; depending on how it is opened (image / media / file) only matching types are offered.
- Selecting inserts the file with alt/title (image) or link text (file).
- **Copy/move gallery images between folders (copy since 1.104.69, move since 1.104.70, rename since 1.104.73):** In the **Files → Galleries** tab you can tick images (single, several, or “all visible”) and copy or move them into another gallery folder via the copy bar (a two-row icon card: row 1 “Copy to folder: N image(s) selected”, row 2 target dropdown + 📋 copy / ✂️ move / ❌ clear selection) — copying keeps the original, moving removes it; if ticked images include in-use ones (🔒) a popup asks first (you can cancel; in-use ones stay put — the server additionally refuses to move them). Contents already present are skipped, name collisions get `-2`, `-3`, …; umlaut filenames are preserved. Unused images can also be renamed right in their row (pencil → inline form; extension kept, umlauts preserved; in-use images 🔒 are protected and existing names are never overwritten).
- **File subfolders (since 1.104.74):** In the **Files** tab you can create, rename and delete simple one-level subfolders (e.g. `rechnungen/`); the list filters via the folder dropdown (or “All folders” with a folder column), and uploads land in the folder currently shown. The main folder stays the default; the gallery area (`gallery/`) is reserved and never counted here. Renaming rewrites references in pages/settings automatically; a folder containing in-use files (🔒) cannot be deleted.
- **Select, copy and move files (since 1.104.75; rename since 1.104.79):** In the **Files** tab files can be selected by checkbox (single, multiple or “all visible”) and copied or moved between the main folder and subfolders via the two-row icon card (☑ column, target dropdown, 📋/✂️/❌) — also mixed from “All folders”. Identical contents are skipped, collisions get `-2`, `-3`, …; in-use files (🔒) may be copied but never moved (popup first). Unused files can also be renamed inline in the row (✏️, extension kept, umlauts preserved; in-use 🔒 protected), as in the gallery tab.
- **Delete gallery folders in the dialog:** the currently selected subfolder (never the base `gallery/` folder) can be deleted or renamed from the gallery dialog via the 📝/🗑️ icon buttons (with tooltips) after confirmation – deleting including its images, unless a page still uses them (then the folder stays); renaming updates embedded image URLs automatically.

**Internal links**
- The link dialog offers published pages as a suggestion list, **grouped by language**, current language first. Absolute links pointing exactly at this installation are automatically relativized to the plain slug on save (like uploads) – moving folders/domains does not break them. Foreign hosts stay unchanged.

**Upload in the editor**
- The upload button in the editor uploads via `/admin/upload?ajax=1` (CSRF-protected, progress indicator).
- Allowed: JPG, PNG, GIF, WebP, PDF, MP4, WebM, OGV, MOV as well as audio (MP3, M4A/M4B, AAC, AIFF, CAF, WAV, FLAC, OGA, OPUS, WMA).
- Limit: only `upload_max_filesize` / `post_max_size` from `php.ini` – no own value in the code. On error, the message states the limit actually in effect.
- **Duplicate detection:** identical files (SHA-256) are not stored twice; the existing filename is reused.
- Filenames are assigned randomly (no original names in editor uploads).

**Image gallery (toolbar button “Image gallery”, right after “Image”)**
- Dedicated dialog: add images via file selection or drag & drop, or choose from the media library.
- **Library images count the same.** If an image from the media library is larger than 1920 × 1080, the dialog fetches it once, scales it down in the browser and stores the smaller version. Within the same dialog this copy is reused instead of creating it again.
- **Scaling already in the browser** to at most **1920 × 1080 pixels**, proportional and without cropping; additionally the file is made manageable (target under 900 KB). A 14 MB camera photo thus ends up in `data/uploads/` at a few hundred kilobytes.
- **What already fits stays untouched.** If an image is within these limits and no rotation from the EXIF header is needed, the file is adopted byte for byte. Animation (GIF), colour palette and browser quality are preserved, and nothing is encoded twice.
- **The same limit server-side** as a safety net, provided PHP has the **GD** extension. A large photo can therefore be uploaded directly – the server scales it down to 1920 × 1080 itself. Without GD the pre-scaled image is stored unchanged; the response reports this honestly (`server_resize: false`).
- Limits: the **PHP upload limits** (`upload_max_filesize` / `post_max_size` of the respective installation), **60 megapixels** per image and the formats JPG, PNG, WebP, GIF. Everything else is rejected with a clear message; too many pixels are reported separately because they strain memory, not the connection.
- A **caption** per image (also serves as alt text), order with ↑/↓, remove with ×.
- **Display:** grid with 2, 3 or 4 columns – or slideshow with auto-advance (off / 4 / 6 / 9 seconds). The browser remembers the last choice.
- Stored as **plain HTML** (`div.ww-gallery` with `figure`, `img`, `figcaption`) – no second data source. The images appear in the file manager and in every backup. To edit, **double-click** the gallery (or click into it and open the button again).
- **Text above and below:** simply click into the paragraph before or after the gallery and start typing – the paragraphs are preserved. In the editor the gallery appears as a **compact grid** of small preview images (two columns on phones), so text and gallery fit in view together.
- In the editor the gallery counts as **one piece**: clicking into it selects it instead of placing the cursor between images. If it sits at the end of the page, an empty paragraph is created automatically behind it as a writing space; on save it disappears again if empty. So exactly what is also shown in the front end is saved.
- Limits can be adjusted via filters `gallery_max_width` and `gallery_max_height`.

**Callout and collapsible blocks (toolbar button “Callout block”, right after “Table”)**
- A button with four entries: **ℹ️ Note** (blue), **💡 Tip** (green), **⚠️ Warning** (orange) and **▸ Collapsible block**.
- After inserting, the placeholder (`Your text …` or `Heading`) is **selected** – simply start typing and it disappears. For a collapsible block you can first type the heading; the text below goes into the box.
- Stored as **pure HTML**: `div.ww-note` with a class for the kind (`ww-note-info`, `ww-note-tip`, `ww-note-warning`) or `details.ww-collapse` with `summary`. No second data source, no script needed – the content remains readable even if a theme does not know the styling.
- The **icon** is drawn by the stylesheet (via `--ww-note-icon`), it is not part of the text. That keeps the content clean and lets the decoration be swapped per theme.
- If the cursor is already inside a note or collapsible block when inserting, the new block lands **next to it** instead of inside – so notes do not stack inside each other.
- **Colours** are defined in `assets/css/site.css` as `--ww-note-accent` and `--ww-note-bg` per kind; `body.dark-mode` has its own, lighter tones. The collapse arrow rotates when opened (omitted with `prefers-reduced-motion`), and it does not appear in print.
- Styling in the editor (`assets/css/editor.css`) and front end (`assets/css/site.css`) is deliberately identical so you see while writing what will appear on the page later.

**Security hardening in the editor:** `sandbox_iframes`, `convert_unsafe_embeds`, `xss_sanitization` active; `invalid_elements` blocks script/style/svg/form elements etc. Details in `SECURITY.md`.

## 7. Tags

`/admin/tags` (button on the page list as soon as tags exist)

- Shows all assigned tags **alphabetically** (umlauts sorted like their base letters).
- **Grouping without case sensitivity:** “Reise” and “reise” appear as one entry; differing spellings are shown as “Spellings: …”.
- Per tag: count and linked pages.
- **Search** across tag names, spellings and page titles.
- **Rename**:
  - The new name can contain several tags (comma-separated) → the old tag is replaced by them.
  - Renaming to an existing tag **merges both without duplicates**.
  - All affected pages are updated (`updated` timestamp).
- **Remove** deletes the tag from **all** pages (confirmation dialog with count).
- Tags on a page are links into the front end: `/fluss?tag=…&from=<page-slug>` (river filtered, with a way back to the page). If tags or the river are disabled under Settings → Appearance, the links disappear in the front end; admin management stays unchanged.
- Limits: max. 50 characters per tag, max. 30 tags per page; separators are comma, semicolon and line break.

---

## 8. Page structure & menus

`/admin/menus`

### Page structure (tree)
- Shows all pages as a tree (depth-first, indented by level). Each row is labelled with the **menu label** from the table below (stored menu label, otherwise the page’s `menu_label`, then the page title) – e.g. “What it can do” instead of “CMS README”. The “Menu entries” table itself is unchanged.
- **Drag & drop** on the handle `⠿`:
  - top/bottom zone of a row = before/after at the same level,
  - middle zone = as a **child page** of the target row.
  - The entire subtree moves along.
- **Keyboard:** `Alt + ↑/↓` move, `Alt + →` indent, `Alt + ←` outdent; without Alt, ←/→ collapse/expand subtrees, and `Enter` or `Space` on a row does the same as the arrow next to it. Each row is **one** tab stop; the expand arrow itself is no longer one.
- **Autosave:** every change is saved immediately via `POST /admin/page-tree` (CSRF, status indicator “saved/failed”).
- **Language filter** in the tree (selection is stored in the browser).
- **Cycle protection:** a page cannot be moved into its own subtree; a cycle is rejected server-side.
- The tree is also visible and editable for signed-in **admins in the front-end sidebar** (same autosave logic).

> The tree order is the global `order` of the pages and determines menu order, river order and sidebar order.

### Menu assignment
- Three areas: **Header**, **Sidebar**, **Footer**.
- Only **published** pages are listed.
- Per row: checkbox “Include” + freely editable **label**.
- The checkbox corresponds exactly to the menu toggles in the page form; changes are synchronised in both directions.
- “Save” applies selection and labels; the structure (parents/children) comes from the tree.
- The action bar with **Save** and the **Pin to top** switch sits at the top of the page and can stay fixed while scrolling (state is remembered in the browser).
- **Header and sidebar** output submenus nested; the **footer menu** is output flat.
- Menus are language-aware: the front end only shows pages of the current language.

---

## 9. Files (upload folder)

`/admin/files` (admin only)

### Upload
- **Drag & drop zone** or file selection; **multiple files** at once.
- The **effective limit** is shown: `min(upload_max_filesize, post_max_size)`. There is no own upper bound in the code – to allow more, change only `php.ini`.
- Filenames are cleaned (no paths/special characters, max. 120 characters); collisions get a random suffix.
- **Duplicates** are detected by SHA-256 and not stored again.
- **Blocked** are active formats: among others PHP/PHTML/PHAR, CGI/Perl/Python/Ruby/Shell, JSP/ASP, EXE/DLL/SO, JS/MJS, HTML/HTM/XHTML, SVG, XML/XSL. In addition, `data/uploads/.htaccess` blocks execution of these types and sets `X-Content-Type-Options: nosniff`.
- The blocklists can be extended via the filter `admin_files_config`; `maxSize` limits additionally if needed (default `0` = PHP limits only).

### List
- Columns: file (with thumbnail or type icon), type (image/video/audio/PDF/file), size, modification date, actions.
- **Search** by filename, result counter.
- **Preview** opens a dialog: image, video (with controls), audio (own player with musical note), PDF (iframe) or a notice for files that cannot be displayed inline; link “Open in new tab”.
- **Audio formats** are detected by type and played in the player: MP3, M4A/M4B, AAC, AIFF, CAF, WAV, FLAC, OGA, OPUS, WMA – including what iPhone, iPad and Mac deliver. Playback itself is handled by the browser; exotic codecs (e.g. WMA in Firefox) remain silent depending on the browser.
- **Delete** with confirmation; path is checked server-side against the upload folder.
- **Protection for referenced files:** files referenced in page content or in settings (logo, light/dark background image) carry a 🔒 with usage hint; deletion is blocked until the reference is removed. This also applies to gallery images and entire gallery folders containing used images.
- Public URL: `data/uploads/<filename>`.

---

## 10. Settings

`/admin/settings` (admin only) – eight tabs, one shared form with a pin-able action bar at the top (**Save**, **Pin to top**). The **Contact** tab is described in section 23, **Plugins** in section 20.

### “General” tab
| Field | Effect |
|---|---|
| **Site title** | Title in header, admin sidebar, browser title, footer copyright. |
| **Slogan** | Optional line under the title (max. 160 characters), front end + admin. |
| **Home page slug** | Page served at `/`; suggestion list of all pages; invalid input falls back to the previous value. |
| **Site offline** | Online/Offline toggle (see section 18). |
| **Logo in header** | On/off, file from `data/uploads` (text field + upload + preview + remove), position left/right next to the title, max. height 20–120 px. Shown in the front end and in the admin sidebar; there it is limited to 26 × 30 px. |

### “Appearance” tab
| Field | Effect |
|---|---|
| **Overall width (px)** | 320–3000 px, maximum width of the front-end frame around header, content and footer; at least as wide as the text column. Default: 1500 px. |
| **Sidebar width (px)** | 160–480 px, front-end sidebar. |
| **Text column width (px)** | 320–2400 px, centred article width. |
| **Sticky header** | Header stays at the top while scrolling; while scrolling a milky “frost” settles over the header. Not sticky on phones. |
| **Show page title in page content** | Global default; can be overridden per page. |
| **Show sidebar** | Global on/off. Without published sidebar menu items (and without admin login) it does not appear. |
| **Open on first visit** | Default state for visitors without a stored choice; phones always start collapsed. |
| **Show back-to-top button** | Round arrow at the bottom right in the front end with a progress ring; appears only after scrolling (default: on). |
| **Search in the front end** | Search field in the header area and the search page `/suche` or `/search`; when off, both return 404 (default: off). |
| **Open on first visit** (toolbar) | Default state of the toolbar on desktop when browser storage is empty (default: on = open). When off, it starts collapsed while the handle stays visible; phones still start collapsed. |
| **Light/dark toggle** | Shows the sun/moon button in the toolbar (default: on). When off, the mode is fixed to the default mode (1st visit): old cookies/sessions and direct `/theme/mode` links have no effect, the admin toggle disappears as well, and `color-scheme` prevents the browser from darkening automatically. |
| **Colour palette switcher** | Shows the 🎨 button in the toolbar (default: on). Hidden keeps the selected colour palette. |
| **River in the front end** | Shows the river button in the header and the page `/fluss`; when off, `/fluss` returns 404 and tags are hidden in the front end (default: on). |
| **Tags in the front end** | Shows tag links under pages/contact/search results and the filter in the river. In the admin, tags always remain editable. Without the river it is greyed out and has no effect (default: on). |
| **RSS button** | Shows the feed button in the toolbar (default: on). Hidden only removes the button – `/feed.xml` and the links in the page head remain reachable. If the feed is off under Extras, the button always stays hidden. |
| **Theme** | No dropdown under Appearance anymore – the active theme is switched centrally in the **Theme Workshop** (own tab); here only the active name with a link there. Pages set to “Standard theme” follow the workshop setting immediately, fixed page themes stay put. |

### “Colours / Background” tab
- **Colour palette:** Pergament, Nord, Wacholder, Sol, Flexoki, Vanille, Wüste, Dämmerung, **Night**, **Custom**.
- **Default mode (first visit):** Light or Dark. While the light/dark toggle is on, the value only applies to new visitors (until an own mode is stored in a cookie); when the toggle is off, it is fixed for everyone.
- **Custom colours** (only for “Custom”):
  - template from a built-in palette,
  - “Take from palette” copies all colours of both modes,
  - “Reset” clears all overrides; each individual colour field also has its own **single-field reset (`↺`)** so it inherits from the template again,
  - **Export / import JSON:** saves or loads a custom palette (including template and texture strength) as a `.json` file; importing fills the fields for preview first and only persists on “Save”,
  - **Live preview cards (light and dark side by side)** with automatic **WCAG contrast check** (text/surface, link/surface, button text/accent),
  - per mode (light/dark) **19 colours** in five groups: **Surfaces & borders** (base colour, background, secondary surface, hover, active, border), **Text** (text, secondary text, muted text), **Accent & links** (accent, hover, accent text, links), **States** (danger, hover, success) and **Code, tables & quotes** (code surface, table header, blockquote line); each field sits in a subtly bordered card with a colour picker and an editable **hex input**,
  - surfaces, borders, accents, states as well as code/table/blockquote colours have an **opacity slider** (0–100 %) and a **transparent** checkbox (0 % equals `transparent`; below 100 % `rgba(...)` is stored). The last chosen colour is remembered when switching to 0 % / “transparent” and returns immediately when moving back above 0 %,
  - **Header font** (per light/dark, Custom palette only): the same choice as in the editor (system font, Arial, Georgia, Verdana, Courier New plus six self-hosted OFL fonts: Cinzel, Marcellus, Cormorant Garamond, Italiana, Great Vibes, Metal Mania) for the site title and header menu (with “Header menu colours in the sidebar” on, the sidebar takes only the colours, not the font); stored as `header_font_family` per mode, emitted as `--header-font-family`; all bundled themes (docs, handbuch, editorial, minimal, portfolio, tagebuch) follow these header values like default (no more fixed 16px/1rem title size, editorial stays centred as a masthead). Plus two neighbour sliders in one stacked card: **font size** (80–150 %, `--header-font-scale`) and **letter spacing** (−0.05–0.30 em, `--header-letter-spacing`) – both with live preview and export/import.
  - **Header shadow** (per light/dark, Custom palette only, card in the header font group next to header font and font size/letter spacing): colour with hex input, **blur** (0–80 px), **spread** (−40–80 px), **opacity** (0–100 %, 0 = off) and **inset** for an inner shadow and **bottom only** (clips the shadow at the top and side edges via `--header-shadow-clip`, top corners follow the header radius; disabled while inset is active); stored per mode as `header_shadow_color`, `header_shadow_blur`, `header_shadow_spread`, `header_shadow_opacity`, `header_shadow_inset`, `header_shadow_bottom`, emitted as `--header-shadow` (only when opacity > 0) and applied to `.site-header` (including sticky); individual reset (`↺`), live preview and export/import included.
  - **text, link and base colours** (`text_primary`, `text_secondary`, `text_muted`, `on_accent`, `link_color`, `bg_base`) deliberately have neither an opacity slider nor a transparent checkbox and remain fully opaque; `transparent` is also ignored on save.
- **Background image:** one card per light/dark (light left, dark right; stacked on narrow windows) with filename from `data/uploads`, upload, preview and opacity 0–100 % (applied directly to the image). The background colour sits on top with its own opacity – above the opaque **base colour** (`--bg-base`), so even 2 % or 70 % in “Custom colours” has a visible effect.
- **Surface textures:** hatching in the header, dot grid in content & sidebar (follow colour palette and mode) plus a **texture strength slider** (25–300 %, default 100 %) with live preview for all colour palettes.
- Changes are shown **immediately as a preview** in the form; permanently only after “Save”.

### “Languages” tab
- **Default language:** always active, cannot be disabled.
- **Active languages:** list of all installed languages (`lang/<code>.php`); the default language is automatically kept active.
- **Show language switcher in the front end:** automatically hidden when only one language is active.
- If the language currently selected in the session is disabled, the session switches to the default language immediately.

### “Extras” tab
- **Enable cookie banner:** shows cookie flyout and footer button (see section 16).
- **Visitor statistics** (on/off, default: on): switches the privacy-friendly counting of page views on or off (at most one view per browser session). When off, nothing is counted; recorded values remain.
- **RSS/Atom feed** (on/off, default: on): publishes the pages under `/feed.xml` (RSS 2.0) and `/atom.xml` (Atom 1.0). When off, both addresses return 404 and the page head no longer links them.
- **Demo data feature** (on/off, default: on): turns off export, import and the demo library.
  - The demo card on the dashboard and the “Demo data” section under Backups are hidden.
  - The controls themselves are disabled as well: direct POSTs to demo export/import are rejected with a notice that the feature is off.
  - Files in `demos/`, snapshots and all content remain untouched; a demo import does not change the toggle, and an existing `settings.json` without the key counts as “on”.
  - Admin only.

---

## 11. Colour palettes, light/dark, backgrounds

- **Colour palette** and **mode** are stored as session + cookie (`ww_palette`, `ww_dark`) so they apply per browser.
- **Front-end switchers:**
  - 🌙/☀️ switches light/dark,
  - 🎨 cycles to the next colour palette.
  - Both stay on the current page (parameter `from`).
- **Admin:** light/dark toggle at the bottom of the sidebar; the colour palette is chosen in the settings.
- **Custom palette:** stored colours override the base palette; separately per mode. Missing values or fields reset with `↺` inherit from the template. All 19 solid colour variables can be configured, including the **base colour** (`--bg-base`) and an optional **link colour** (`--link-color`, default: `var(--accent-color)`); texture strength can be adjusted separately from 25–300 % (`--textur-staerke`). All 10 built-in palettes now also define their own harmonious `--success-color`. This lets the sidebar, menu links and body links match across all seven themes and the admin.
- **Night:** built-in black world – in dark mode pure black with a warm gold accent, in light mode a pale moon white with the same gold accent.
- Background images are included as `data/uploads/<file>`, anchored at the top and displayed format-filling (`cover`); opacity directly controls the image transparency, with the background colour layered above it (in custom colours with adjustable opacity over the template colour).

---

## 12. Languages & multilingual support

- **Installed languages** = files in `lang/` (currently `de`, `en`, `ru`, `es`, `fr`, `ja`, `ko`, `zh-CN`). Additional language: create `lang/<code>.php`, then activate it in the settings.
- **Default language** and **active languages** are managed in the settings.
- **Page language:** every page belongs to exactly one language.
- **Translations:** in the page form, the slug of the translated page is stored for each other language.
- **Language switcher in the front end** (`/lang/switch?to=…&from=…`):
  1. If a **published** translation exists for the current page in the target language, it jumps there.
  2. Otherwise the home page of the target language is determined: home page slug, if published in the target language → otherwise its translation → otherwise the first published page of that language.
  3. If there is **no** page in the target language, the language remains unchanged and a notice appears.
- **Home page per language:** `home_slug_for_lang()` resolves `/` dynamically (see above). The home page can be a different page per language. In the page list (`/admin/pages`) the home page of **every** language carries the 🏠 badge – resolved via `translations[lang]` on the stored parent slug (`home_slug`), even while still a draft; the badge tooltip names the language.
- **Menus, sidebar, river, tags** are filtered by the current language.
- **Admin interface:** the language switcher in the admin sidebar only changes the interface language (not page content). It is also available on the **installer and login page** and returns to the same page after switching (`/lang/switch?to=…&redirect=admin/install`).
- **TinyMCE:** all installed languages via local language packs (`assets/tinymce/langs/`; English in the core); if a pack is missing, English applies.

---

## 13. River view

`/fluss`

- Shows **all published pages of the current language** one after another.
- Order = **page tree** (parents before children, siblings by `order`).
- **Headings:** the menu label instead of the page title (saved menu labels from `menus.json`, otherwise the page `menu_label`, then the title) – e.g. “What it can do” instead of “CMS README”.
- **Toggle:** Settings → Appearance → “River in the front end” (default: on). When off, `/fluss` returns 404 and tags disappear in the front end.
- **Tag filter** via dropdown (all tags of the language, only when tags are enabled); URL: `/fluss?tag=…`.
- **Print** button (`window.print()`).
- **Leave river:** button in the river header returns to the page from which the tag was clicked (`from` on the tag links); without `from` to the home page of the current language. The river button in the header also closes via `from`.
- **Language switch** stays in the river and keeps the tag filter, provided the tag exists in the target language.
- Empty states: “No pages available” or “No page carries this tag”.

---

## 14. Front-end usage

A “Skip to content” link is the first tab stop; details under [Accessibility](#22-accessibility).

### Header
- **Brand:** logo (optional, left/right), site title, slogan; links to `/`.
- **Favicon:** The phoenix (`assets/favicon.ico`, 16/32/48/64 px, facing right) and an Apple Touch icon (`assets/apple-touch-icon.png`) are included via `favicon_links()` in all seven site themes (including preview/offline) and in the admin.
- **Header menu:** published pages with `show_in_header`, nested by parent page; submenus open as a dropdown and are shifted automatically at the window edge.
- **Toolbar on the right:**
  - **River button** (🌊) – opens `/fluss` or closes it,
  - **Light/dark** (🌙/☀️),
  - **Colour palette** (🎨, cyclical),
  - **Language switcher** (dropdown, only with >1 active language and enabled option),
  - **Admin link** (signed-in only),
  - **Handle** to expand/collapse the toolbar (state is stored per width; desktop open by default – or closed via the “Open on first visit” switch, phone closed by default).
- **Toggles:** light/dark, colour palette, river and tags can each be turned off under Settings → Appearance (default: on). If all tools are off (and no language choice is visible), toolbar and handle disappear entirely; the admin link remains visible when signed in.

### Search
- **Toggle:** Settings → Appearance → “Search in the front end” (default: off). Without the toggle there is neither a search field nor a search page.
- **Search field in the header area:** narrow row in the toolbar on the right; submit with Enter or 🔍. On phones it sits behind the handle like the other tools.
- **Live suggestions:** while typing (from two characters) up to six results appear below the field with their menu label and a highlighted excerpt; arrow keys select, Enter opens, Escape closes, “Show all results” leads to the search page with the total count. The suggestions are an addition only: without JavaScript (or if the request fails) the form keeps using the normal search. The data comes as JSON from the search page itself (`?format=json`), so there is no second search path.
- **Search page:** `/suche` (German) and `/search` (English) – both paths are equivalent, the path is only cosmetic. If search is off, both return 404; if a page with the slug `suche` or `search` exists, it is shown instead. When search is on, these two slugs are reserved.
- **What is searched:** only published pages of the current language (scheduled, withdrawn and pages under a switched-off parent are left out) – title, menu label, tags and visible text. HTML tags and class names do not count.
- **Multiple words:** all terms must occur; results matching only one part appear further down. Case and umlauts do not matter, word parts suffice (`druck` finds “Drucker”).
- **Order:** title first, then tags, then text; on a tie the page order. At most 50 results.
- **Result heading:** like in menus and the river, the menu label from `menus.json` (e.g. “What it can do” instead of “CMS README”); without a menu entry the page title stays.
- **Marked at the destination:** clicking a result carries the query along as `?q=`; on the target page the terms are highlighted in the article text and the first match is scrolled into view (content only, not header/menu/footer; no change without `?q=`).
- **Excerpt:** shows the first match highlighted; without a match in the text (e.g. a pure tag match) the start of the text.
- **Other languages:** if the current language finds nothing, the page names the result counts of other languages and switches with one click including the search term.
- **Search engines:** the search page sends `X-Robots-Tag: noindex`.
- **Limit:** without a database, every search runs through all pages. With a few hundred pages this is uncritical; with a few thousand an index would be needed.

### Image gallery
- **Grid:** all images the same size (4:3, centre-cropped), click opens the large view. The images sit on a soft shadow and lift slightly on hover (mouse/stylus) or keyboard focus; on dark backgrounds a fine light edge provides separation. In print the shadow is omitted.
- **Slideshow:** one image per area, swipeable sideways. The photo gets the same shadow as in the grid, but as a drop shadow at the real photo edge – the frame is fixed, the image fits inside it, so the shadow always sits directly on the image for portrait, landscape and flat formats. It is kept short and quiet and wraps the photo on all four sides, even at full width. With JavaScript additionally arrows, dots and – if set – auto-advance; it pauses on hover, keyboard focus and after manual navigation.
- **Large view:** dark dialog with counter, caption, arrows and close — it fades in and out softly (with a real magnifier cursor (own small SVG graphic, hotspot at the lens centre) on the images — the bare `zoom-in` keyword falls back to a plain arrow in Firefox/Chromium depending on platform and is easy to miss); with reduced motion it is instant as before. ←/→ navigate, Escape closes, focus returns to the clicked image. **Swiping** also switches: drag the image left (next) or right (previous) with finger, mouse or stylus. A short flick suffices, the image follows the pointer slightly; at the first and last image there is only a short give. Vertical scrolling remains untouched, and a swipe does not close the view.
- **Page fade-in:** The whole view fades in softly on every load — setting **“Fade in page on load”** in milliseconds under Settings → Appearance → Page & sidebar (default 500 = half a second, 0 = off; with an optional **pre-delay** (“Delay fade-in”, 0–1000 ms, default 0) the page first stays invisible and only then fades in), pure CSS without JavaScript; immediate with reduced motion.
- **Without JavaScript** both remain usable: the grid shows all images, the slideshow can be scrolled, a click opens the image file directly. With `prefers-reduced-motion` no auto-advance starts.
- **Loose images:** Images outside a gallery (simply inserted screenshots or a hand-pasted image grid, e.g. in a table) also open the large view on click — neighbouring loose images can be browsed in it, a single image opens without arrows. Toggle **“Open loose images large”** under Settings → Appearance → Page & sidebar (default on); an individual image can be excluded with `class="no-lightbox"`. Caption from `figcaption`, otherwise `alt`.
- The gallery brings its own CSS and a small script (`assets/css/site.css`, `assets/js/gallery.js`); themes do not need to add anything. The shadow can be replaced via the variables `--ww-gallery-shadow` (grid) and `--ww-gallery-drop` (slideshow) or disabled with `none`.

### Sidebar
- Shows the **sidebar menu** (published pages with `show_in_sidebar`, current language, nested).
- **Signed-in admins** instead see the **complete page tree** of the current language and can reorder it directly via drag & drop/Alt+arrows (autosave).
- Expand/collapse via the burger button; state is stored **separately for desktop and phone** – also for signed-in admins with the page tree (default there: open until collapsed).
- On phones it opens as a drawer with a background overlay; Escape or clicking the background closes it; a navigation click also closes it.
- The active page and its path are expanded automatically.
- Indentation is 9 px per level (8 px base), so even deep menus keep their room in the narrow sidebar; the admin page tree uses the same spacing.

### Content
- Page title (depending on setting/page option), tags as links into the river, content.
- Signed-in users see “Edit page”.
- Upload addresses are stored relatively as `data/uploads/…` when saving and rewritten to the current installation URL on output (including old absolute addresses and `../data/uploads/…`).
- **Jump marks** (`#section`) do not land under the sticky header: the measured header height is set as `scroll-padding-top`, so headings remain fully visible. On phones, where the header scrolls along, the offset is omitted.

### Footer
- Footer menu (flat), copyright line (extendable via filter `site_footer_text`), optional cookie button to open the notice again.

### Back-to-top button
- Round arrow button **bottom right**, can be disabled under **Settings → Appearance** (“Show back-to-top button”, default on).
- Appears only after the page has been scrolled about 320 px; on short pages it stays invisible.
- **Progress ring:** the border of the button shows how far the page has been scrolled. It starts at the top (12 o'clock) and fills clockwise; halfway it reaches 6 o'clock, at the very bottom it is closed. The ring calculates with the actually scrollable distance, so it reaches exactly 100 % even on pages of different heights. The colour follows the accent (light and dark).
- A click jumps to the top of the page and sets keyboard focus to the first heading.
- With reduced motion enabled (`prefers-reduced-motion`) it jumps without animation and the ring follows without transition; in print and without JavaScript it does not appear.

### Error pages
- Unknown slug or draft without login → **404** with the theme template.
- No home page in the language → “No content available”.
- Offline → dedicated 503 page (see section 18).

---

## 15. Themes

Theme folder: `themes/<name>/` with `site/` (and optionally `admin/`). If a template file is missing, it falls back **per file** to `themes/default/`.

| Theme | Special features |
|---|---|
| **default** | Classic layout; article, tags, sidebar, header/footer menu, cookie banner. |
| **minimal** | Breadcrumb from parent pages, card grid of published **direct child pages** with text excerpt (“Read more”), **previous/next page** between siblings (at root: every root page clickable through), multi-column footer. |
| **editorial** | Book/magazine look: section/parent page, estimated **reading time** (≈200 words/min, min. 1), ornaments, **previous/next page** between siblings. |
| **docs** | Documentation look: breadcrumb, **automatic table of contents** from H2/H3 with scroll spy; sidebar follows the “Open on first visit” switch. |
| **handbuch** | Handbook/docs look: calm reading area, header line with **reading time** and **updated date**, **automatic table of contents** from H2/H3 with scroll spy; sidebar follows the “Open on first visit” switch. Header/sidebar exactly like `default`. |
| **portfolio** | Portfolio/images look: **images first** — with a chosen **portfolio gallery folder** (page editor, only shown for the `portfolio` theme, with an explaining line above it; create folders under **Files → Gallery** or in the editor gallery dialog; a chosen folder is kept when switching themes and simply ignored by other themes) the first folder image becomes an **overlay header image with the title** and the remaining images form the page’s own portfolio gallery — foreign `ww-gallery` images never mix in. These folder images also travel with a demo export (they count as used, not just images embedded in the content) and are protected from deletion in the file manager. Captions come from readable filenames — since 1.104.66 gallery uploads keep a cleaned original name (`duenen2.webp`; umlauts stay in the name, camera names like `IMG_1234` still get a random name), so e.g. `Dünen.webp` → “Dünen” and `duenen.webp` → “Duenen”; the general editor upload, demo names and gallery folder names also keep umlauts (since 1.104.68); pure random upload names never appear as a caption. The page content then only needs text (do not add images there as well, or they would appear twice). Without a folder there is no cover and the content stands unchanged (no more duplicate). Plus calm image areas with captions and child-page cards with a **thumbnail** — the card image comes from the child page’s portfolio folder (its header image), or from its first content image when it has no folder. Header/sidebar exactly like `default`. |
| **tagebuch** | Diary/travel look: serif reading card, **date** in the header line (from created/updated date), reading time, **previous/next page** as journeying onward, only between siblings with the same theme and parent page. Header/sidebar exactly like `default`. |

- **Previous/next page navigation (pagination, since 1.106.0):** all seven themes and the shared contact template (`themes/default/site/contact.php`) show a pager at the end of the page linking to published, visible siblings of the same language and parent, ordered by `order` and slug (the `tagebuch` theme additionally limits the sequence to pages with the same `page_theme`). The pager shows the **page title** from the “Seite” column of `/admin/menus` (`pages[].title`), not the menu label. The global **“Show previous/next page”** switch (`pager_enabled`, default on) sits in **Settings → Theme Workshop** right below the theme cards and saves immediately; per page, the **“Pagination”** field (`show_pager = default|show|hide`, beside “Theme for this page”) controls participation: `hide` removes the page from the sibling sequence so neighboring pages skip over it, `show` forces the pager regardless of the global switch. The shared logic lives in `app/helpers.php` (`page_pager_neighbors()`, `render_page_pager()`), styling in `assets/css/site.css` (`.ww-pager`).
- **Theme Workshop** under **Settings → Theme Workshop** (admins only): copy an existing theme (the good start) and edit the copy (with `.bak` backup and PHP lint rollback on error), then activate or delete it. The bundled repo themes (`default`, `minimal`, `editorial`, `docs`, `handbuch`, `portfolio`, `tagebuch`) are read-only — they can be copied but never edited, deleted or overwritten; the active theme is additionally delete-protected. Your own themes (copies) survive self-updates. Additionally, each individual page can pick its **own theme** (page editor: “Theme for this page” between the menu box and the schedule; empty = standard theme) — layout and content of the single page then appear in the chosen theme (e.g. a long README in `docs`), and the preview already shows it in drafts; if the theme is missing, the standard theme applies again. River, search and error pages always stay in the standard theme. All seven bundled themes (`default`, `minimal`, `editorial`, `docs`, `handbuch`, `portfolio`, `tagebuch`) are fully palette-compatible — they use the same CSS variables as `site.css`/`palettes.css`, including the “Custom” palette header colours (`--header-bg`, `--header-text`, `--header-nav-bg`, `--header-link` …), so a page in a different theme appears exactly in the chosen palette (light/dark).
- Each theme can bring its own CSS (`themes/<name>/style.css`).
- Admin templates are only overridden if the theme contains an `admin/` folder.

---

## 16. Cookie notice

Can be enabled under **Settings → Extras → Enable cookie banner**.

- On the first visit a flyout appears (delayed), provided no consent is stored yet.
- Buttons: **Accept all**, **Necessary only**, **Save selection** (appears when the details are expanded).
- Details distinguish **necessary cookies** (always active: language, colour palette, mode, session) and **optional cookies/external content**.
- Consent is stored as `ww_consent` in **cookie + localStorage** (JSON with `necessary`, `optional`, `v`).
- When set, `window.WW_CONSENT` is updated and the event **`ww:consent-changed`** is fired (for plugins/theme code).
- The 🍪 button in the footer lets you reopen the notice.
- The CMS itself loads **no** external embeds solely based on optional consent; the decision is available to extensions.

---

## 17. Backup & restore

`/admin/backups` (admin only; requires `ZipArchive`)

### Integrity check & `.kaputt` backups
- All `data/*.json` files are checked for readability and valid JSON (objects/arrays). Missing files are not an error.
- **While reading** (`read_json()`), an empty or syntactically broken file is detected: its previous content is preserved byte-for-byte as `data/corrupt/<file>.<YYYYMMDD-HHMMSS>.kaputt` (identical content is not saved twice, at most 20 copies per file), then the CMS returns the default value as before. This way a later save can no longer overwrite the broken version.
- **Warning:** on all admin pages a red warning block appears at the top for damaged files with filename, size, modification time and cause; on `/admin/security` and `/admin/backups` the detailed blocks appear.
- **Security → Data integrity:** check status (“All JSON files readable” or “x of y damaged”), table of damaged files, collapsible list of all checked files and the preserved `.kaputt` versions, button “Check again”.
- **Backups:** short status block at the top (readable / damaged) with a link to the details.
- `data/corrupt/` is blocked by `.htaccess` and not included in data/full backups, snapshots or demo exports.

### Server snapshots
- **Create snapshot:** ZIP of `data/` (without `data/snapshots/` and `data/corrupt/`) in `data/snapshots/`.
- Filenames: `wikiwise-snapshot-YYYY-MM-DD-HHMMSS.zip`; before restores additionally `wikiwise-pre-restore-…zip`.
- **Retention: 20 snapshots** in total; older ones are deleted automatically.
- List shows name, date, size, file count, mark “Automatic before restore” and “Unreadable” for defective archives.
- Actions: **Download**, **Restore** (collapsible confirmation), **Delete** (permanent, with confirmation).
- Before every restore a **safety snapshot** of the current state is created automatically. If writing fails, it is rolled back.

### Data backup (download)
- ZIP with `data/` prefix: pages, users, menus, settings, messages, uploads – **without** snapshots, `data/corrupt/`, backup lock, temporary restore folders as well as `mail.json`, `install-size.json`, `ratelimit.json`, `login-log.json` and `stats.json`.

### Full backup (download)
- ZIP of the **entire project folder** (code, themes, assets, `data/`) – without `.git/`, `data/snapshots/`, `data/corrupt/` and `data/.backup.lock`.
- Intended for server migration/complete backup.

### Restore by upload
- Accepts `wikiwise-backup-*.zip` (with `data/` prefix or files directly in the archive root).
- Required checkbox “I understand that the current data will be replaced …”.
- Max. upload: **256 MB**, additionally limited by `upload_max_filesize`/`post_max_size`.
- **Safety checks:**
  - only paths inside `data/`, no `..` escapes, no symlinks, no dotfiles,
  - no active file types in `uploads/`,
  - required files `pages.json`, `users.json`, `menus.json`, `settings.json`,
  - valid JSON, at least one valid admin user,
  - limits: max. 5,000 files, 2 GB unpacked, 64 MB per JSON, 128 MB JSON total.
- **Not in the archive / not restored:** `mail.json` (SMTP credentials), `install-size.json`, `ratelimit.json`, `login-log.json` and `stats.json` (runtime data). `uploads/.htaccess` always remains.
- If the archive contains **no** `uploads/` folder, existing uploads remain untouched.
- After restoring, the session is checked against the new user list; if the user is missing, a new login is required.
- A **backup lock** prevents parallel backups/restores.

### Update (`/admin/update`)
- **How it works:** The dashboard queries the tags of the GitHub repository (`heino17/WikiWise-CMS`) when entered (cached for one hour in `data/update-check.json`); this page shows the latest stable version (`vX.Y.Z`) from the same cache and asks freshly only via the **Check again** button. The **Update to … now** button downloads the matching GitHub archive (HTTPS, GitHub hosts only, max. 100 MB) and copies the program files over the installation.
- **What is replaced:** only `app/`, `assets/`, `demos/`, `lang/`, `plugins/`, `themes/` and `index.php`, `.htaccess`, `.gitignore`, the README files, `CHANGELOG.md`, `LICENSE.md` and `SECURITY.md`. `data/` stays untouched, as do local files such as `AGENTS.md` or `config.local.php`. Files are only overwritten, never deleted.
- **Backup and rollback:** Before copying, `data/updates/code-v<old version>-<date>.zip` is created with every file that will be replaced. If copying fails, the files already replaced are restored automatically from this backup.
- **Requirements:** admin role, write access to the program folders (and `data/updates/`), PHP `ZipArchive` extension, `curl` recommended (otherwise `allow_url_fopen`). Admins only; CSRF protection; errors about GitHub, download, archive or permissions are shown on the page.
- **Backups limited & deletable:** After a successful update only the two newest backup ZIPs remain in `data/updates/`; older ones are removed automatically. A table at the bottom of the page lists all backups (size, date) with a delete button per file.
- **Badge in the sidebar:** When a newer version is available, the “Update” link in the admin sidebar shows a colourful badge with the new version number. The **dashboard** (`/admin`) triggers the fresh check when entered (`update_check_on_dashboard()` → `update_latest_tag(false)`) — within one hour (5 minutes on error) it is answered from the `data/update-check.json` cache, so it stays at one GitHub call per hour net; the sidebar itself only reads the cache (`update_available_cached()`) and never queries on its own. That way the badge is already there at first sight instead of appearing only after clicking “Update”. It sits on its **own line** under icon and label (indented like the text), so icon + label + badge cannot run past the 200 px sidebar and create a horizontal scrollbar in the navigation. The `/admin/update` page uses the same cache; the **Check again** button forces a fresh query. Admins only.
- **Stable tags only:** pre-releases without an `X.Y.Z` tag are skipped; **Check for updates** forces a fresh check. The `update_repo` filter changes the repository.

### Demo data (export and import)
A demo archive shows beginners a ready-made site instead of a blank page. System pages such as the contact form are not exported; they are recreated when the feature is enabled. It is a normal ZIP archive with an additional `demo.json` in the root directory; this marker enables the demo rules on import. Admins only.

The whole demo feature can be turned off under Settings → **Extras** (see section 10); then the card and the backup section disappear, and only the normal backup remains.

**Export** (Backups → Demo data)
- **Demo name:** freely chosen, pre-filled with `wikiwise-demo-<theme>` (without date, e.g. `wikiwise-demo-editorial`). The name becomes the filename (`<name>.zip`) and is stored together with the theme and version in `demo.json`.
- **Preview before export:** theme, page count, number and size of uploads as well as the five largest files in `data/uploads/` (unused ones are marked as such). System pages such as the contact form are not exported.
- **Only used files** (default on): only uploads referenced by page content or the settings (`site_logo`, `bg_light`, `bg_dark`) are included – including gallery images under `gallery/`. Without the checkbox, all files from `data/uploads/` end up in the archive.
- Included are: pages, menus, uploads, **site title, slogan and logo** (including alignment, height and on/off), theme, colour palette, custom colours, light/dark, background images including opacity, textures, sticky header, title in content, width of the frame, sidebar and text column, sidebar behaviour as well as the home page.
- **Not included:** user accounts, `ratelimit.json`, offline status, cookie notice and language selection.
- Titles and slogans remain UTF-8 safe – emoji such as `🐦‍🔥 WikiWise CMS` survive export and import undamaged.
- Caution when sharing: still check all included files for private content.

**Update README pages** (Backups → Demo data)
- The button fetches `README.md` and `README_features.md` (German) plus `README.en.md` and `README_features.en.md` (English) first from the installation folder (kept current there by every deploy); only if a file is missing there does it query the public GitHub repo (`raw.githubusercontent.com/heino17/WikiWise-CMS/main/`, filter `demo_readme_github_base`), converts them to HTML via the Markdown converter and replaces the content of the pages `cms-readme`, `readme-features`, `cms-readme-en` and `readme-features-en`. If a file is missing locally, it is fetched from GitHub and cached under `data/readme-cache/` (the installation folder stays untouched and belongs to deployment); the page reports the fetch as a note (“may be outdated”), the caching as success, and if GitHub is unreachable the sync falls back to this copy. The status line shows “File missing locally – GitHub fallback” as long as the file is missing in the installation folder.
- **Missing pages are created:** if `cms-readme`, `readme-features`, `cms-readme-en` or `readme-features-en` do not exist yet, they are created in the target language (German for the German files, English for the English files) as published pages with the titles “CMS README” and “CMS README features”, without menu entry and with sequential order. Existing pages keep title, slug, language, status, tags, menu assignment and order; on real changes the previous revision is saved as a version.
- **Links in the converted pages:** relative links to Markdown files are rewritten during the sync (`demo_readme_rewrite_links()`): if a matching page exists (`README.md` → `cms-readme`, `README.en.md` → `cms-readme-en`, `README_features.md` → `readme-features`, `README_features.en.md` → `readme-features-en` or a published page with a matching slug), the link points to that page including anchor; remaining `.md` files such as `SECURITY.md`, `CHANGELOG.md` and `LICENSE.md` point to `https://github.com/heino17/WikiWise-CMS/blob/main/<file>` (filter `demo_readme_github_blob_base`). Anchors (`#…`), external links and other files such as `assets/tinymce/license.txt` remain unchanged. The Markdown converter now also accepts `#` anchors after relative targets; previously, for example, `README_features.md#…` remained as plain text.
- Next to it, the page shows per file whether the source and the page exist and whether the page is up to date (“up to date”, “update available”, “page missing – will be created”). The GitHub fetch only happens on click, not when the page loads.
- If neither GitHub nor the local file is reachable, the button reports that.

**Import** – three ways, same rules:
1. **On first start**: in the installer under “Start with demo content (optional)” choose a demo or attach a file – a blank page becomes a finished site.
2. **Later in the dashboard**: card “Demo content” → “Import demo file” (selection or upload).
3. **On the backup page**: Demo data → “Import demo data” (selection or upload).

- Beforehand, a snapshot of the current state is created automatically; if applying fails, it is rolled back. The same size and security limits apply as for restore.
- **User accounts remain unchanged.** The demo needs no `users.json` and contains no password.
- Branding, pages, menus, uploads and appearance come from the demo; everything can be brought back via snapshot.

**Library: the `demos/` folder**
Demo archives in the project folder under `demos/` appear in the installer, in the dashboard card and on the backup page as a selection list – with **filename (without `.zip`)**, theme, page count and size from `demo.json`, without unpacking the file. The filename is the identifier that also sits in the folder; sorting is by it. Upload remains an alternative next to it and takes precedence.

- Only flat `.zip` files with simple names are allowed (letters, digits, dot, underscore, hyphen).
- Files without a valid `demo.json` are ignored and do not appear in the selection; path escapes such as `../` are rejected.
- Two archives are bundled: `demos/wikiwise-demo-default.zip` (calm entry point, 16 pages) and `demos/wikiwise-demo-marjan.zip` with its own content in the `default` theme (18 pages in German and English, gallery, audio and video preview, custom colour palette). Names without date, aligned with the theme (with its own suffix for `marjan`); details in `demos/README.md`. Previously there was one archive per theme (`-docs`, `-editorial`, `-minimal`) — they contained the same content and differed only in the preset theme; since the Theme Workshop is the central switching place, you simply switch the theme after importing, so they are gone. The newer themes follow the same path: load a demo, switch the theme in the workshop.
- The archives are reachable via HTTP (`.zip` is not blocked, `Options -Indexes` prevents listing) – intended for sharing, so do not put anything confidential inside.
- In the repo, files remain in the Git history permanently; therefore commit once when a demo is finished instead of at every intermediate state.
- If the demo references a logo missing from the archive, the logo is turned off instead of showing a broken image.
- Older demo archives without branding fields do not overwrite title, slogan and logo.
- Languages are only activated if `lang/<code>.php` exists; your own default language remains active.
- The home page is set to a demo page that actually exists (otherwise the first published one).
- A demo archive is also recognised via normal restore; conversely, demo import rejects normal backups with “not a demo file”.

> Snapshots sit on the same disk and do not protect against server/disk loss. The ZIP downloads are the actual emergency backup.

---

## 18. Offline mode

Under **Settings → General → Site offline** (green = online, red = offline).

- Public front-end requests respond with **HTTP 503**, `Retry-After: 3600`, `Cache-Control: no-store`, `X-Robots-Tag: noindex` and the offline page.
- **Still reachable:** admin area, login, settings; assets (CSS/JS) and uploads.
- **Signed-in users** still see the front end as a preview (editing remains possible).
- The toggle is a simple checkbox: only when it is checked is “offline” sent along. If the value is missing when saving, the site counts as online – no additional hidden field is needed for this.

---

## 19. Markdown import & export

### Import (`/admin/pages`, section “Import Markdown”)
- Drag & drop zone or file selection; **multiple** files, also mixed.
- Allowed: `.md`, `.markdown`; **max. 1 MB per file**, **max. 50 files** per operation.
- Encoding: UTF-8 (BOM is removed), UTF-16 is converted, invalid UTF-8 is interpreted as Windows-1252; unreadable text is rejected.
- **YAML front matter** at the start (`--- … ---`) is removed, but not adopted as metadata.
- **Title** = filename without extension (`_`/`-` become spaces).
- **Slug** = slugified filename; collisions get `-2`, `-3`, …; `fluss` is skipped.
- Each file is created as a **draft** in the **default language**, without tags, without menu assignment, at the end of the order.
- **Headings automatically get anchors** following GitHub rules (lowercase, punctuation removed, spaces become hyphens, umlauts remain). This makes tables of contents and jump marks such as `#19-markdown-import--export` work in the imported page too; headings with the same name are kept unique with `-1`, `-2`, ….
- Imported pages are saved immediately and trigger `page_saved`.
- Errors are collected and reported as a flash message (e.g. wrong type, too large, no text).
- **Supported Markdown:** headings (ATX/Setext), paragraphs, bold/italic/strikethrough, inline code, code fences with language class, indented code, lists (nested, ordered), blockquotes, tables, horizontal rules, links, images, reference links, autolinks.
- **Security:** raw HTML is escaped; links/images only `http(s)`, `mailto`, `tel` and relative targets; the generated HTML additionally passes through the server-side allowlist.

### Export (`/admin/pages`, section “Export Markdown”)
- ZIP download `wikiwise-pages-YYYYmmdd-HHMMSS.zip` (only with `ZipArchive`).
- One `.md` file per page under `<language>/<slug>.md`.
- Contains front matter: `title`, `slug`, `lang`, `status`, optionally `parent`, `tags`, `updated_at`.
- HTML is converted to Markdown via DOMDocument (fallback: regex) (headings, lists, tables, code, links, images, emphasis).
- Sorted by language/slug; name collisions are avoided with `-2` etc.

---

## 20. Plugins, hooks & filters

- Every subfolder in `plugins/` with a `plugin.php` is a plugin and active by default. Under **Settings → Plugins** each plugin can be switched on/off individually (`plugins` in `settings.json`; off = `plugin.php` is not loaded at startup, files and toggle remain, new plugins without an entry are on).
- Name and description in the plugin list optionally live in `plugins/<name>/plugin.json` (`description` as text or per language); without the file the folder name serves as the name.
- Example: `plugins/hello/plugin.php` (shown as “Powered by” in the plugin list) appends “Powered by OpenCode & Freecode” to the footer and logs `page_saved`.
- Bundled plugin `welcome`: shows a welcome card on the home page of the respective language – visitors (not logged in) see an invitation to WikiWise CMS with a GitHub link, ZIP download and docs link, admins see a first-steps card (create page, choose theme, manage demo, plugins, security) and editors a short task overview. Not shown in draft preview, can be disabled under Settings → Plugins.
- Bundled plugin `bildnachweis`: shows an “Image credits” link at the very bottom of the footer (below the copyright/Hello line) that opens a dialog with author, source, licence and change notes including links. The entries live in `plugins/bildnachweis/plugin.php` – each image is an entry in `credits`, and several authors of one image can be given as a list in `author`. If you prefer a simple link (e.g. to your own page), set `external_url` there. Interface texts are available in all eight languages; can be disabled under Settings → Plugins.

**Actions**
| Hook | Arguments | Trigger |
|---|---|---|
| `page_saved` | `$slug, $page` | Page saved, duplicated or imported |
| `page_deleted` | `$slug` | Page deleted |
| `user_saved` | `$username` | User created/changed/locked |
| `user_deleted` | `$username` | User deleted |
| `menus_saved` | `$menus` | Menu selection saved |
| `settings_saved` | `$settings` | Settings saved |
| `pages_reordered` | `$pages` | Page tree saved via drag & drop |
| `site_footer_after` | – | After the copyright line in the footer (for custom footer additions) |

**Filters**
| Filter | Arguments | Effect |
|---|---|---|
| `site_footer_text` | `$text` | Copyright/footer text |
| `page_content` | `$content, $page, $context` | Page content before output (`$context['preview']`, `$context['settings']`) |
| `admin_editor_config` | `$config, $page` | Complete TinyMCE configuration (plugins, toolbar, features) |
| `gallery_max_width` | `$breite` | Maximum width of a gallery image (default 1920) |
| `gallery_max_height` | `$hoehe` | Maximum height of a gallery image (default 1080) |
| `gallery_max_pixels` | `$pixel` | Maximum pixel count per image (default 60 million) |
| `admin_files_config` | `$config` | Upload policy of the file manager (`maxSize` = 0 for “PHP limits only”, blocklists) |
| `page_html_iframe_hosts` | `$hosts` | Allowed iframe hosts in page content |

**Minimal plugin**
```php
<?php
declare(strict_types=1);

add_filter('site_footer_text', function (string $text): string {
    return $text . ' · My addition';
});
```

---

## 21. Security behaviour (summary)

- **CSRF tokens** in all admin forms and JSON endpoints.
- **Passwords** with `password_hash()` (PASSWORD_DEFAULT), login rate limit (only failed attempts count), login log with hashed IP. **2FA (since 1.105.0):** optional authenticator app (TOTP) and/or email code per user, single-use hashed recovery codes, remember-me does not bypass an enabled 2FA.
- **Sessions:** HttpOnly, SameSite=Lax, Secure on HTTPS, session ID regeneration after login/logout/restore.
- **Page content:** server-side HTML allowlist on write **and** read; removes scripts, styles, SVGs, forms, event handlers, `data-mce-*`, dangerous URLs; iframes only from allowed video hosts, with `sandbox`/`referrerpolicy`.
- **Uploads:** MIME check, size limits, random/security names, active formats blocked, `.htaccess` protection.
- **Backups:** path/symlink/type/JSON/admin checks, lock, automatic safety snapshot, rollback.
- **Data integrity:** all `data/*.json` are checked for valid JSON; damaged files are preserved before being overwritten as a `.kaputt` copy under `data/corrupt/` (blocked, not in backups) and reported in the admin.
- **Offline mode:** 503 + noindex, admin/login remain reachable.
- **Visitor statistics:** privacy-friendly, without statistics cookies, IP addresses or external services, at most one view per browser session; only daily numbers per page in `data/stats.json`, 365 days retention, not in backups.
- **TinyMCE 6.8.5** is patched locally, but discontinued from a security perspective; the server allowlist is the actual boundary. Details and residual risk: `SECURITY.md`.

---

## 22. Accessibility

- **Skip link:** “Skip to content” is the first focus stop on every public page and in the admin area. It sits outside the visible area and appears only when selected via Tab – mouse users never see it. Pressing Enter moves focus into `<main>`; the next Tab continues in the content. In the admin this skips the sidebar (10 to 13 steps depending on role and feature), on the website the header and page structure.
- **Focus rings:** All controls show a visible ring when tabbing through (`:focus-visible`). Two places (tag field, river filter) deliberately replace it with a coloured shadow.
- **Order:** Tab order follows the visible arrangement. There are no positive `tabindex` values; only the jump target `<main>` has `tabindex="-1"` so focus actually moves there.
- **Dialogs:** Media picker and file preview use `<dialog>` with `showModal()`. Focus is trapped inside and returns to the triggering button when closed.
- **Hidden areas:** Collapsed menu branches, the “Back to top” button before scrolling and unselected settings tabs are out of the tab order (`display: none` or `visibility: hidden`).
- **Forms:** Required fields are marked `required`, errors carry `role="alert"`, counters (results, tags) use `aria-live="polite"`.
- **Page structure:** Each row is exactly **one** tab stop. In the sidebar that is the link in the title, in the admin the row itself – there `Enter` and `Space` expand and collapse, ←/→ as well. The expand arrow remains clickable with the mouse but is no longer in the tab order (`tabindex="-1"`), and `aria-expanded` reports the state to screen readers. The active entry carries `aria-current="page"`.
- **Focus ring in the tree:** Because the title has `overflow: hidden` (ellipsis), the whole row draws the ring as soon as the link inside has keyboard focus. After a mouse click no ring appears.

**Known limits:** Contrast is not checked automatically (the colour palettes are tuned by hand). In the classic menu list (Settings → Appearance → “Page structure” off) the expand arrow remains its own tab stop because there is no arrow-key operation there – this only affects pages with subpages and only this view.

---

## 23. Contact form & inbox

Settings → **Contact** (admin only). The toggle creates and publishes a real page per active language: German under `/kontakt`, other languages under `/contact` (future languages also use `contact`). You edit title, intro text and tags in the page editor; slug, language, status, translations and menu items stay locked there. When switched off, the pages become drafts, `/kontakt` responds with 404 and the menu items disappear. The content is kept for switching on again later. Like other pages, contact pages take part in **pagination** (“Pagination” field in the page editor, global switch in the Theme Workshop).

### Settings
- **Contact form active:** off = draft and 404; on = published and visible in the chosen menus.
- **Recipient address:** target of the notification. If left empty, messages are only stored in the inbox.
- **Subject prefix:** e.g. `[Website]`, prepended to the subject.
- **Link to privacy policy:** relative path such as `/datenschutz` or full address; empty = consent text without link.
- **Show in menus:** header, sidebar, footer. The same entries appear under Menus.
- **Email delivery:** SMTP (STARTTLS 587 or SSL 465, AUTH LOGIN/PLAIN), PHP `mail()` or “Inbox only”. The sender remains your own domain (SPF/DMARC), the visitor address goes in `Reply-To`. **Send test mail** saves first and then sends to the recipient address.

### Form
- Required fields: name (at least 2 characters), valid email address, message (at least 10 characters) and the privacy checkbox. The subject is optional.
- Spam protection without captcha: invisible honeypot, time trap (submitting under 2 seconds), rate limit (8 per IP and hour, 3 per address) and a check for many links or typical spam words.
- Suspicious messages are stored as **spam**, not discarded – a false positive can be recovered in the inbox.
- The IP address is stored only as an HMAC hash with `contact_salt`.

### Inbox
- `/admin/messages` (admin only): filters All/New/Read/Answered/Spam, detail view, “Not spam”, delete, CSV export and replying directly from the CMS.
- Opening marks a message as read; unread messages appear as a counter next to “Messages” in the sidebar and as a card on the dashboard.
- Messages live in `data/messages.json`; the email is only a notification. If sending fails, the message stays in the inbox and shows “not sent”.
- Retention: at most 2,000 messages; older ones drop out at the end. In addition, the deletion period from the settings applies (see below).

### Replying from the CMS
- The form in the detail view sends an email to the visitor address. The subject is pre-filled with `Re: …` if the message had a subject.
- The original message is appended as a quote with date and sender; `Reply-To` is your own recipient address so the visitor's reply lands back with you.
- After successful sending the message is **Answered** and the history shows all replies with time and username.
- If sending fails, the text is still saved and shown with the error message; the status remains unchanged. So no written text is lost.
- If no sending is configured (“Inbox only”), the button is disabled and a notice points to Settings → Contact. “Reply in mail program” still works.

### Acknowledgement
- Settings → Contact → **Automation and retention**: toggle “Send acknowledgement”, own subject and text.
- Placeholders: `%name%` (full name), `%vorname%` or `%firstname%` (first word), `%site%` (site title), `%subject%` (subject of the message).
- Empty fields use a default in the page's language (all installed languages). Spam receives no acknowledgement; without configured sending nothing is sent.

### Deletion period and CSV
- **Retention (days):** `0` means never delete. The period applies when opening the inbox and immediately after saving the settings – no cron job needed. A notice reports how many messages were removed.
- **Export CSV:** The button above the list exports the current selection (the filter is applied). The file is a semicolon CSV with UTF-8 BOM so Excel opens it without an import dialog; columns are received, name, email, subject, message, status, language, page and reply count.
- Cells starting with `=`, `+`, `-` or `@` get a leading `'` so Excel does not execute them as a formula (formula injection protection).

### Credentials
- SMTP credentials live in `data/mail.json` (permissions 0600), not in `settings.json`, and are excluded from backups, snapshots and demo exports.
- The environment variable `WW_SMTP_PASSWORD` takes precedence and keeps the password entirely out of the project folder.
- An empty password field leaves the stored password unchanged; “Delete password” removes it.

## 24. Search engines, sitemap & redirects

WikiWise generates the data for search engines and sharing fresh from the
existing data on every request. There is no second store that could become stale.

### robots.txt

Lives at `/robots.txt` and is generated by the router (no file in the project
folder). Blocked are admin, preview links, search and the switchers for
language and colour palette:

```
User-agent: *
Disallow: /admin
Disallow: /vorschau
Disallow: /suche
Disallow: /search
Disallow: /lang
Disallow: /theme
```

Images under `data/uploads/` remain allowed so they can appear in image search.
If **offline mode** is active, it says `Disallow: /`; the file itself remains
reachable, otherwise the block would never arrive.

> **Subfolder installation:** Crawlers read `robots.txt` only in the domain
> root. If the CMS lives in `/cms-wikiwise`, the paths are `/cms-wikiwise/admin`
> etc. – then the same file must additionally live in the root directory (e.g.
> `https://example.org/robots.txt`) and point to the generated version. The
> content can be viewed and copied at
> `https://example.org/cms-wikiwise/robots.txt`. The same applies to the
> sitemap: the line `Sitemap:` in it states the full address, which also works
> from a subfolder.

### sitemap.xml

Lives at `/sitemap.xml` and – like `robots.txt` – is built fresh on every
request. There is **no file to maintain and no button**: if a page is renamed,
deleted, published or released by schedule, the sitemap is already correct on
the next request.

- **Content:** all published pages of all languages, the home page of the
  default language as `/`. Drafts and scheduled pages are missing because they
  return 404 for visitors.
- **`lastmod`** comes from the page's modification date (W3C date format).
- **Language versions** appear as `xhtml:link` on every address – the same pairs
  as the `hreflang` entries in the page head, plus `x-default`.
- **`changefreq` and `priority`** are deliberately missing; search engines no
  longer evaluate them, and guesses would be guesses.
- **Cache:** one hour (`Cache-Control`), plus `Last-Modified` from the latest
  change. If a crawler already knows the state, the server responds with
  `304 Not Modified`. Nevertheless the content is never stale, because every
  change yields a new `Last-Modified`.
- **Offline mode:** The file still responds, but then delivers an empty list –
  just as `robots.txt` then reports `Disallow: /`.

**Getting found:** `robots.txt` contains the line `Sitemap: …`, which is enough
for most crawlers. In addition, the address can be submitted in Google Search
Console and Bing. On **Pages** the block “Sitemap” sits at the bottom with the
address, the number of included pages and the latest change – for checking, not
for triggering.

### RSS and Atom feeds

Under `/feed.xml` (RSS 2.0) and `/atom.xml` (Atom 1.0) the published pages are
available as a feed – built fresh from `pages.json` on every request, without a
separate file.

- **Language:** Without a parameter the default language appears; with `?lang=en`
  (or any active language code) the version of that language. An unknown code
  falls back to the default language. The feed addresses in the page head
  point directly to the language of the currently open page.
- **Content:** only published pages of that language, latest modification
  first, at most 20 items (via filter `feed_limit`, 1–200). Drafts, scheduled
  pages and system pages such as the contact form are missing.
- **Per entry:** title, permanent address (home page of the default language as
  `/`), description with the same fallback as in the front end, tags, creation
  and modification date as well as the full content. Relative addresses in
  images and links are made absolute in the feed so feed readers can open them;
  anchors, `mailto:` and `tel:` remain as they are.
- **Head data:** The page head links both feeds as
  `<link rel="alternate" type="application/rss+xml">` and
  `application/atom+xml` – as long as the feed is enabled.
- **RSS button in the header:** In all seven themes the toolbar contains a small
  feed button (📡 symbol) titled “Subscribe to RSS feed”. A click opens the
  **“Subscribe to feed”** dialog (see below); without JavaScript the button
  opens `/feed.xml` directly in the language of the currently open page in a new
  tab. Feed readers and mail programs also recognise the address from the head
  data. A disabled feed or offline mode hides the button. Under
  **Settings → Appearance → “RSS button”** the button can additionally be shown
  or hidden by itself – the feed itself and the head data remain unaffected.
- **“Subscribe to feed” dialog:** Shows the RSS and Atom address matching the
  page's language (with `?lang=…` if different), each with a **Copy** button
  (brief feedback “Copied!”; clicking/focusing selects the entire address so it
  can also be copied by hand). Below it a short note that many feed readers
  also find the feed via the website address. Close via ×, “Close”, Esc or
  clicking the background; the dialog follows the site's colours (light and
  dark).
- **Cache & offline:** one hour `Cache-Control`, `Last-Modified` from the latest
  change and `304 Not Modified` via `If-Modified-Since`. In offline mode the
  feeds remain reachable but deliver no entries.
- **Switch:** Under **Settings → Extras** the feed can be turned off; afterwards
  `/feed.xml` and `/atom.xml` respond with 404 and the page head no longer links
  them.

### Description per page

In the page editor, the **Description** field sits below the tags. It appears
under the title in Google and when sharing in chats. Up to 300 characters are
stored, the counter below shows the state (“x of 155 characters”) – around 155
characters fit into one search result line.

The whole block (field, hint and SERP preview) is **collapsed by default** so the
editor stays tidy. A click on the header “Meta description for search
engines” opens it; if a description is already set, its character count appears
as a small badge next to it.

If the field is left empty, the page automatically takes its **text start**
(155 characters, cut at the word boundary, with “…”). If there is no text
either, the slogan from the settings applies.

### SERP preview in the page editor

Directly below the description field a card shows how the page appears in
Google search: at the top the favicon circle, page title and address, below it
the blue title and the description. The preview updates **live** while typing –
for title, slug, language, description and also the content in the TinyMCE
editor.

- **Fallback like in the front end:** Without its own description the text start
  appears, without text the slogan; with no text at all a note says that the
  text start will appear here.
- **Truncation like Google:** The title is cut at around 60 characters at the
  word boundary, the description at 155 characters – the counter below the card
  shows both lengths (“Title x/60 · Description y/155 characters”).
- **Address:** The address of the home page of the default language appears as
  the root, all other pages with their slug; the spelling follows the slug field
  and the selected language.
- The card deliberately stays **light** – even in the dark admin – so it matches
  the search result on Google.

### Head data in the front end

All seven bundled themes include the same file
(`themes/default/site/head_meta.php`), directly after `<title>`:

- `<meta name="description">` – own description or text start
- `<link rel="canonical">` – the current address of the page
- `<link rel="alternate" hreflang="…">` – the language versions as soon as
  there are at least two, plus `x-default` pointing to the default language.
  Besides the entered translations the reverse direction is also searched: if
  only one page sets the reference, you still get a clean connection. Only
  published versions count.
- `og:site_name`, `og:title`, `og:description`, `og:url`, `og:type`,
  `og:locale` and `twitter:card`, `twitter:title`, `twitter:description`
- `og:image` and `twitter:image`: the **first image** of the page, otherwise the
  active logo. If neither exists, the line is omitted – an empty image would
  only produce a broken preview.
- `<script type="application/ld+json">`: structured data as `@graph` from
  `Organization` (name, address, logo), `WebSite` (name, address, language, with
  `SearchAction` when search is active) and `WebPage` (title, description,
  address, language, `datePublished`/`dateModified`, image if present, tags).
  Everything comes from the same data as the meta entries (`seo_json_ld()` in
  `app/seo.php`); a `</script>` in the text cannot break out because the JSON
  output is escaped accordingly.

Preview links, search and 404 page receive **none** of these entries; they
carry a `noindex` header anyway.

### Redirects (301)

If a page's slug is changed, the old address remains valid and permanently
leads to the new one. This also applies to bookmarks and search hits. It is
remembered in `data/redirects.json`:

```json
{
    "old-address": { "to": "new-address", "created": "2026-12-14T02:07:26+01:00" }
}
```

- **Chains** do not arise: if entries already pointed to the old address, they
  are immediately redirected to the new target (`a → b`, then `b → c` results in
  `a → c` and `b → c`).
- A **target must be published**. If a redirect points to a draft or a deleted
  page, it remains a 404 instead of redirecting into nothing.
- When **deleting** a page, the CMS cleans up its entries – both those coming
  from it and those pointing to it.
- Request parameters travel along (`?utm_source=…` is preserved).
- At the bottom of **Pages** the block “Redirects” shows old address, target and
  date. The trash icon removes an entry; the old address then responds with
  “not found” again.

## 25. Requirements & limits

**Required**
- PHP 8.1+ (7.4+ possible)
- `ext-dom` (HTML sanitising, Markdown), `ext-mbstring` (UTF-8), `ext-zip` (backups/export), `ext-fileinfo` (MIME check)
- Apache with `mod_rewrite` or `FallbackResource`
- Write permissions on `data/` and `data/uploads/`

**Hard limits in the code**
- Editor upload: only `upload_max_filesize` / `post_max_size` (no own limit in the code)
- File manager: only `upload_max_filesize` / `post_max_size` (no own limit in the code)
- Gallery: 1920 × 1080 pixels, 60 megapixels and the PHP upload limits per image; what already fits is adopted unchanged (server-side scaling only with GD)
- Backup upload: 256 MB or effective PHP limit; 5,000 files, 2 GB unpacked
- Markdown import: 50 files, 1 MB per file
- Media library in the editor: max. 200 entries
- Tags: 50 characters, 30 per page
- Snapshots: 20
- Login: 5 attempts / 15 minutes per IP
- Upload request beyond `post_max_size`: HTTP 413 with notice (PHP discards the body before the form arrives)

**Usage notes / quirks**
- If a page is deleted or its slug changed, `parent` references of child pages keep pointing to the old slug; these pages then appear as root entries. Check the structure before renaming/deleting. **The old address itself remains reachable after a rename as a 301** (see chapter 24), but child-page references do not move automatically.
- Drafts and scheduled pages never appear in menus/river and are 404 for visitors – direct URLs only work when signed in.
- Search reads all pages on every request; there is no index.
- The footer menu is flat; nested menus exist in header and sidebar.
- Languages are recognised from the files in `lang/`; without a matching file there is no new interface language.
- A theme can omit individual templates; missing files fall back to `default`.

---

*This documentation was created from the source code and the existing files. `README.md` and `SECURITY.md` were not changed in the process.*
