# 🐦‍🔥 WikiWise CMS

A lightweight, file-based CMS in pure PHP — **with no database**.
All content, users and settings live in a single folder. Copying the folder
is therefore a complete backup, and moving to another server is just a file copy.

> 📖 **Detailed documentation:** Every feature and how to use it is described in
> [`README_features.en.md`](README_features.en.md). The German version is
> [`README.md`](README.md) / [`README_features.md`](README_features.md).
> 🛡️ The CMS security model (including the TinyMCE hardening) is described in [`SECURITY.md`](SECURITY.md).

**Version:** 1.109.18 · **Updated:** January 2027 · Changes: [`CHANGELOG.md`](CHANGELOG.md)

## 🖼️ Screenshots

| Light (German) | Dark (English) |
| --- | --- |
| ![Frontend light (German)](docs/screenshots/Frontend_DE_light.jpg) | ![Frontend dark (English)](docs/screenshots/Frontend_EN_dark.jpg) |
| ![Dashboard light (German)](docs/screenshots/Dashboard_DE_light.jpg) | ![Dashboard dark (English)](docs/screenshots/Dashboard_EN_dark.jpg) |

![Image gallery in dark mode](docs/screenshots/A_Gallery_EN_dark.jpg)

## ✨ What the WikiWise CMS can do

### ✍️ Managing content
- 📄 **Pages & drafts:** create, edit and duplicate pages, save them as drafts or publish them – with a **pinnable action bar** at the top of the editor (“Pin to top” toggle; also in Settings and Menus).
- 🖊️ **WYSIWYG editor:** TinyMCE 6 (bundled locally – no external requests), including a toolbar button for **image gallery, image/video, callout and collapsible blocks** (note, tip, warning, `<details>`).
- 🖼️ **Image gallery:** images are scaled down to 1920 × 1080 pixels when inserted (images that already fit stay unchanged), displayed as a grid or slideshow; the large view supports **swiping (touch & mouse)**, arrows and keyboard navigation.
- 📎 **Media & internal links:** upload images, videos, audio and PDFs directly in the editor; media library and internal page link picker.
- ⏰ **Scheduling & draft previews:** publish or withdraw pages on a schedule (no cron job needed) and share unpublished drafts via secret preview links (`/vorschau/<slug>?t=…`).
- 🗒️ **Editorial notes & tags:** internal notes per page (visible in the admin only) plus central tag management (rename, merge, remove).
- 🌳 **Page tree & Markdown:** arbitrarily nested tree via drag & drop or keyboard (autosave), plus Markdown import (multiple `.md` files) and Markdown export as ZIP. If a parent page becomes a draft, its children are temporarily hidden from the public (menus, search, river, feed and sitemap) until the parent is published again.
- 🕰️ **Versions:** every save automatically stores the previous revision – the last 20 per page (adjustable under **Pages**: global 0–500, 0 = off), with date, user and title; any revision can be restored with one click.

### 🎨 Presentation & front end
- 🧭 **Menus & themes:** language-aware, nestable menus for header, sidebar and footer, plus 7 bundled themes (`default, minimal, editorial, docs, handbuch, portfolio, tagebuch`).
- 🎨 **Colour palettes & dark mode:** 10 colour palettes (including custom colours), light/dark toggle, background images and textures.
- 👋 **Welcome cards:** The bundled `welcome` plugin shows visitors to the home page an invitation to WikiWise CMS (GitHub, ZIP download, docs) and logged-in admins the first steps.
- 🖼️ **Image credits:** The bundled `bildnachweis` plugin adds an “Image credits” link at the bottom of the footer that opens a dialog with author, source, licence and change notes – the entries live directly in the plugin.
- 🐦‍🔥 **Favicon:** Bundled phoenix as `favicon.ico` (16/32/48/64 px) plus an Apple Touch icon, centrally included in all seven site themes and in the admin.
- 🔎 **Full-text search:** built-in search in the front end (`/suche` or `/search`), optionally right in the header; the search term is kept when switching languages. Typing in the header field shows live suggestions. Result headings follow the page's menu label, and on the target page the search terms are highlighted in the article text (first match is scrolled into view).
- 📜 **River view & back-to-top button:** all published pages of a language one after another with the menu label as heading (filterable by tag, printable) and an optional back-to-top button with a reading progress ring.
- ↔️ **Page pagination:** previous/next navigation between siblings in **all** themes (and on contact pages), switchable globally in the Theme Workshop and per page to “Always show” or “Hide” (which removes the page from the sequence); the pager shows the page title.
- 🌍 **Multilingual support & language fallback:** translation links, language switcher, central **translation overview** (`/admin/translations`) and an optional language fallback with a notice bar.
- ✉️ **Contact form:** a real page per language (`/kontakt`, `/contact`) with required fields, honeypot and privacy consent.
- ♿ **Accessibility & cookie notice:** “Skip to content” link, keyboard navigation in the page tree, `prefers-reduced-motion` and cookie banner with necessary and optional categories.

### 🔍 Search engines & technical details
- 🏷️ **Meta data & social previews:** meta description per page (with character counter and automatic fallback), `canonical`, `hreflang`, Open Graph and Twitter Cards.
- 🔎 **SERP preview & JSON-LD:** Google search preview right in the page editor (title, address and description update live) and structured data (JSON-LD) for every published page.
- 🗺️ **Sitemap & robots.txt:** automatic `/sitemap.xml` (including language versions and cache headers) and `/robots.txt` with no manual maintenance.
- 📡 **RSS & Atom feed:** published pages per language as `/feed.xml` (RSS 2.0) and `/atom.xml` (Atom 1.0), automatically linked in the page head, with an RSS button in the toolbar (opens a “Subscribe to feed” dialog with addresses to copy; can be shown/hidden under Settings → Appearance) and can be turned off under Settings → Extras.
- ↪️ **301 redirects:** when a slug changes, the WikiWise CMS remembers the old address and automatically redirects to the new page with a 301 (easy to manage under `/admin/pages`).

### ⚙️ Administration & security
- 👥 **Roles & account locking:** **Admin** (everything) and **Editor** (pages, tags, Markdown), immediate account locking and protection of the last admin.
- 🛡️ **Security area & device management:** login log (`/admin/security`), “Security” dashboard card, optional **“Remember me”** (adjustable duration) and **“Sign out all devices”** to end all sessions immediately.
- 📈 **Visitor statistics (privacy-friendly):** count page views without statistics cookies, IP addresses or external services – at most once per browser session, with 30-day history, most popular pages, dashboard card and a toggle under Settings → Extras.
- 📬 **Contact inbox & SMTP:** filters (New/Read/Answered/Spam), unread counter, direct replies from the CMS, acknowledgement emails, retention period, CSV export and inbox card on the dashboard; mail sending via host SMTP (STARTTLS/SSL) or PHP `mail()` including test mail. With “Inbox only”, the contact form can store the message directly in the CMS inbox without sending any mail.
- 🗂️ **File management & total size:** upload manager for all files with search and preview (including audio), plus a dashboard card for the total size of the installation.
- 💾 **Backups & demo data:** server snapshots, data and full backup as ZIP, restore by upload and exportable demo archives.
- 🧩 **JSON file integrity check:** every `data/*.json` file is checked for readability and valid JSON; damaged files are preserved as a `.kaputt` copy under `data/corrupt/` before they can be overwritten. Warning in the admin, check status under Security and Backups.
- 🚧 **Offline mode & extensions:** lock the front end for visitors while admin access stays available; extensible via plugins (actions & filters, individually switchable under Settings → Plugins) and custom themes without core changes.

## 🚀 Installation

1. Copy the project folder into the web root (e.g. `/cms-wikiwise/`).
2. Open the URL in a browser. As long as no user exists, the installer appears automatically.
3. Enter the site title, username and password (at least 8 characters).
   Optionally choose or upload a demo right away – then you start with
   ready-made pages, menus and branding instead of a single home page.
   The `demos/` folder holds two ready-made demo archives:
   `wikiwise-demo-default` (calm entry point) and `wikiwise-demo-marjan`
   with its own content (“Normal ist langweilig...” – “Normal is boring...”).
   Switch the desired theme in the Theme Workshop after importing –
   per-theme archives are no longer needed.
4. After creating the first admin, sign in at `/admin/login`.

The installer also creates a published home page `home` and a
matching header menu. After that, the installer is no longer reachable.

> ⚠️ **If the first login fails:** the web server must be able to write to `data/`.
> After copying the folder, it often still belongs to your own user:
>
> ```bash
> chgrp -R www-data data
> chmod -R g+w data
> ```
>
> The installer checks permissions in advance and reports missing permissions explicitly.

## 🧭 First steps

- 📊 **Dashboard** (`/admin`): status of the website, pages, menu items, files, snapshots, users, inbox, security and total size; for admins also PHP and server information.
- 📄 **Pages** (`/admin/pages`): list with search, language filter and sorting. Create, edit and delete pages here, import/export Markdown, check the sitemap and manage 301 redirects.
- 🌍 **Translations** (`/admin/translations`): progress per language, filter for incomplete pages and one-click creation of missing language versions.
- 🌳 **Page structure & menus** (`/admin/menus`): sort the tree and choose which pages appear in header, sidebar and footer.
- 🏷️ **Tags** (`/admin/tags`): manage tags grouped alphabetically; appears as soon as tags are assigned.
- 🗂️ **Files** (`/admin/files`): uploads via drag & drop, search, preview (including audio) and delete.
- 📬 **Inbox** (`/admin/messages`): filter incoming contact requests, reply directly or export as CSV.
- 🛡️ **Security** (`/admin/security`): login log, locked accounts, “Remember me” duration and “Sign out all devices”.
- ⚙️ **Settings** (`/admin/settings`): eight tabs for General, Appearance, Colours/Background, Languages, Contact, Extras, Plugins and the **Theme Workshop** (theme switching, copying and editing your own themes).
- 💾 **Backups** (`/admin/backups`): snapshots, ZIP backups and demo data.
- 👁️ **View page**: opens the front end; signed-in users also see drafts and an edit link.

## 👥 Roles

| Role | Permissions |
|---|---|
| **Admin** | Everything: pages, translations, tags, menus, users, files, inbox, security, settings, backups |
| **Editor** | Create/edit/delete pages, translations, tags, Markdown import/export; no access to menus, users, files, inbox, security, settings or backups |

Admins cannot be locked, and neither the last admin nor your own account can
be deleted. A lock takes effect immediately, including for active sessions.

## 🎨 Front end

The header contains the logo, site title, slogan and header menu. On the right are
the tools: search field, river view, light/dark, colour palette, RSS feed, language switcher
(when multiple languages are active) and – when signed in – the admin link; each tool can be disabled separately. The sidebar
shows the sidebar menu; signed-in admins see the complete page tree there and
can edit it directly. The footer contains the flat footer menu, the
copyright text and optionally the cookie button. Header, content and footer sit in a
frame with an adjustable overall width (default 1500 px), so the layout does not
spread too far on wide screens.

When scrolling, a round back-to-top button appears at the bottom right; its border shows the
reading progress of the page. Can be disabled under **Settings → Appearance**.

Colour palette and light/dark are remembered per browser; the sidebar stores its
state separately for desktop and phone.

## 🖼️ Themes

Themes live in `themes/<name>/` with a `site/` folder and optionally `admin/`.
If a template file is missing, the version from `themes/default/` is used
automatically – so a theme only needs to provide the files it actually changes.

| Theme | Character |
|---|---|
| `default` | Classic layout with article, tags, sidebar, cookie banner and previous/next navigation |
| `minimal` | Breadcrumb, card grid of direct child pages and previous/next navigation between siblings |
| `editorial` | Magazine look with reading time and previous/next navigation |
| `docs` | Documentation with automatic table of contents, scroll spy and previous/next navigation |
| `handbuch` | Calm handbook look: header line with reading time and updated date, table of contents with scroll spy and previous/next navigation |
| `portfolio` | Images first: large cover image, gallery, child-page cards with thumbnails and previous/next navigation |
| `tagebuch` | Diary look: serif reading card, date and reading time in the header line, journeying onward between siblings of the same theme |

Previous/next navigation (pagination) is available in all seven themes as well as on contact pages: the global “Show previous/next page” switch sits in the **Theme Workshop** (`Settings → Theme Workshop`, right below the theme cards), and the per-page “Pagination” field next to “Theme for this page” in the page form overrides it.

Choose the theme in the **Theme Workshop** (Settings). A demo starts in the `default` theme; switch to the desired theme there afterwards.
Individual pages can also be set to a specific theme if needed.

## 🌍 Multilingual support

Every page belongs to exactly one language; in the page form you enter the slug of
the translation for each additional language. The **translation overview** (`/admin/translations`)
shows at a glance which pages are missing in which language and creates missing
versions linked with one click.

The language switcher jumps to the published translation, otherwise to the
home page of the target language. Under **Settings → Languages** an optional
**language fallback** can be enabled: untranslated pages then stay readable via menus and links
in their original language with a notice bar.

Eight languages are included: German, English, Russian, Spanish, French, Japanese,
Korean and Simplified Chinese. An additional language is added as
`lang/<code>.php` and then activated in the settings.

## 🔍 Search engines & redirects

The points on meta data, the SERP preview & JSON-LD, sitemap/robots.txt, feed and 301 redirects are summarised above under **“What the WikiWise CMS can do” → “Search engines & technical details”**.

## 💾 Backup & restore

Copying or zipping the `data/` folder backs up all content, users,
settings and uploads. More conveniently, use **Admin → Backups**:

- 📸 **Create snapshot**: ZIP in `data/snapshots/`; the last 20 are kept.
- ♻️ **Restore snapshot**: replaces content and uploads; a safety snapshot is created automatically beforehand and rolled back on write errors.
- 📦 **Data backup**: ZIP of `data/` for download.
- 🧳 **Full backup**: ZIP of the entire project folder for migration or emergencies.
- ⬆️ **Restore by upload**: imports a `wikiwise-backup-*.zip` (max. 256 MB).
- 🎁 **Demo data**: exports your installation as a demo archive – with a freely chosen name (suggested `wikiwise-demo-<theme>.zip`), pages, menus, title, slogan, logo, appearance and by default only the uploads in use, but without user accounts. Before export, the page shows theme, page count, file size and the largest files; the **Update README pages** button fetches `README.md` and `README_features.md` (German) plus `README.en.md` and `README_features.en.md` (English) first from the installation folder (otherwise from the public GitHub repo; the copy is cached under `data/readme-cache/`), updates the pages `cms-readme`, `readme-features`, `cms-readme-en` and `readme-features-en` and creates missing pages; relative `.md` links then point to matching CMS pages or the GitHub repo. Can be imported on first start, in the dashboard or under Backups; the two bundled archives in `demos/` (`wikiwise-demo-default`, `wikiwise-demo-marjan`) appear as a selection list. Can be disabled under **Settings → Extras** once the site is ready.

During restore, runtime and access data (`ratelimit.json`, `login-log.json`,
`remember.json`, `preview.json`, `stats.json`, `mail.json` and `uploads/.htaccess`) always remain untouched.
Active file types (PHP, HTML, JavaScript, SVG etc.), unsafe paths, symlinks and
oversized archives are rejected. If the archive lacks an `uploads/` folder,
existing uploads are kept.

Snapshots live on the same disk and do not protect against server or
disk loss – the ZIP downloads are the actual emergency backup.

## 🚧 Offline mode

Under **Settings → General → Site offline** the front end can be locked for
visitors. Public pages then respond with HTTP 503 and a short
offline page; assets such as CSS and uploads remain reachable. Admin area, login and
settings keep working; signed-in users see the front end as a preview. To unlock, turn the switch off again (green = online, red = offline).

## 📝 Markdown

Under **Pages**, multiple `.md` files can be imported at once
(max. 1 MB per file, 50 files). The filename becomes title and slug, each file is
created as a draft in the default language; YAML front matter is removed. Export
returns a ZIP with one `.md` file per page including front matter.

## ⚙️ Requirements

- PHP 8.1+ (7.4+ possible)
- `ext-dom` (HTML sanitising, Markdown), `ext-mbstring` (UTF-8), `ext-zip` (backups, export), `ext-fileinfo` (MIME check)
- Apache with `mod_rewrite` or `FallbackResource`
- Write permissions on `data/` and `data/uploads/`

## 🛡️ Security

Page content passes through a server-side HTML allowlist before saving and when
reading. Active elements (`script`, `style`, `object`, `embed`, `svg`,
forms), event handlers and dangerous URLs are removed. Iframes are limited to
known video providers; additional hosts can be added via the filter
`page_html_iframe_hosts`.

In addition: CSRF tokens in all admin forms, `password_hash()` for passwords,
a login rate limit (5 failed attempts per IP in 15 minutes), a login log with
hashed IPs, split-token cookies for “Remember me”, immediate sign-out on all
devices and an `.htaccess` that blocks `data/` and prevents execution of
active formats in `uploads/`. SMTP credentials are stored separately in `data/mail.json`
(0600) and are not included in backups or demo exports.

TinyMCE is bundled locally as 6.8.5 and patched; the 6.x series no longer receives
security updates. The server-side allowlist is therefore the actual
security boundary. Details and residual risk: [`SECURITY.md`](SECURITY.md).

## 📏 Limits

| Area | Limit |
|---|---|
| Editor upload | limited only by `upload_max_filesize` / `post_max_size` |
| File manager | limited only by `upload_max_filesize` / `post_max_size` |
| Backup upload | 256 MB, 5,000 files, 2 GB unpacked |
| Markdown import | 50 files, 1 MB per file |
| Media library in the editor | 200 entries |
| Tags | 50 characters, 30 per page |
| Page revisions | 20 per page (adjustable 0–500) |
| Snapshots | 20 |

Further quirks (for example orphaned child pages after renaming a slug)
are described in [`README_features.en.md`](README_features.en.md#25-requirements--limits).

## 🧩 Extensions

- **Themes:** new folder under `themes/<name>/`; create only the templates that differ, the rest falls back to `default`.
- **Plugins:** subfolder in `plugins/` with `plugin.php`, loaded at startup by default and individually switchable under **Settings → Plugins** (off = not loaded, files and toggle remain). Optionally `plugins/<name>/plugin.json` describes the name and description (also multilingual).
  - Actions: `page_saved`, `page_deleted`, `user_saved`, `user_deleted`, `menus_saved`, `settings_saved`, `pages_reordered`, `site_footer_after`
  - Filters: `site_footer_text`, `page_content`, `admin_editor_config`, `admin_files_config`, `page_html_iframe_hosts`, `gallery_max_width`, `gallery_max_height`, `gallery_max_pixels`, `page_revisions_limit`, `feed_limit`, `update_repo`, `demo_readme_github_base`, `demo_readme_github_blob_base`

A minimal plugin:

```php
<?php
declare(strict_types=1);

add_filter('site_footer_text', function (string $text): string {
    return $text . ' · My addition';
});
```

## 🏷️ Version

The current version is defined centrally as `WIKIWISE_VERSION` in `app/bootstrap.php` and
shown at the bottom of the admin sidebar. It follows [SemVer](https://semver.org/):
major for incompatible changes, minor for new features, patch for bug fixes.
The version history is in [`CHANGELOG.md`](CHANGELOG.md) (Keep a Changelog).

## 📄 License

This project is licensed under the [MIT License](LICENSE.md).
Bundled third-party component: TinyMCE 6.8.5 (also MIT, see [`assets/tinymce/license.txt`](assets/tinymce/license.txt)).
