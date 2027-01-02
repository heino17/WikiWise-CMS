# Changelog

Alle nennenswerten Änderungen an **WikiWise CMS**. Das Format orientiert sich an
[Keep a Changelog](https://keepachangelog.com/de/1.1.0/), die Versionierung folgt
[SemVer](https://semver.org/lang/de/). Die ausführliche Bedienungsdokumentation steht
in [`README_features.md`](README_features.md).

## [Unreleased]

## [1.109.18] – 2027-01-02

### Fixed

- **Tagebuch and editorial sidebars opaque below 900 px** — both themes now give the sidebar a solid `--bg-secondary` background on narrow windows (or `--header-nav-bg` when header menu colours are applied to the sidebar), so content such as TinyMCE images no longer shows through the translucent sidebar (`themes/tagebuch/style.css`, `themes/editorial/style.css`).

## [1.109.17] – 2027-01-02

### Fixed

- **Handbuch sidebar opaque below 900 px** — the handbuch theme sidebar is no longer transparent on narrow windows; it uses `--bg-secondary` when header menu colours are not applied to the sidebar, and `--header-nav-bg` when that option is enabled (`themes/handbuch/style.css`).

## [1.109.16] – 2027-01-02

### Fixed

- **Docs sidebar opaque below 900 px** — the docs theme sidebar is no longer transparent on narrow windows; it uses `--bg-secondary` when the header menu colours are not applied to the sidebar, and `--header-nav-bg` when that option is enabled (`themes/docs/style.css`).

## [1.109.15] – 2027-01-02

### Changed

- **Bright collapsed toggle dots in light mode** — when the tools panel is collapsed in light mode, the three dots are now white with a subtle dark drop-shadow outline so they remain visible on both light headers and darker background images (`assets/css/site.css`).

## [1.109.14] – 2027-01-02

### Changed

- **Mid-tone tools toggle border in light mode** — the light-mode border is now mixed from `--text-primary` and white (`color-mix(... 50%, #fff)`), so the switch stays visible on both light and darker headers (`assets/css/site.css`).

## [1.109.13] – 2027-01-02

### Changed

- **Tools panel toggle uses accent colours** — the `.nav-right-toggle` button now has an accent border, primary-coloured icon, and when the panel is open an accent icon on the hover background; in light mode an additional dark border (`--text-primary`) makes it stand out more clearly (`assets/css/site.css`).

## [1.109.12] – 2027-01-02

### Changed

- **Sidebar phone opacity set to 100 % at the central spot** — the mobile custom-palette rule in `background.css` now uses 100 % so it is easy to find and adjust later.
- **Portfolio sidebar below 900 px uses the header menu background** — the opaque portfolio sidebar rule now takes `--header-nav-bg` when set (custom palette with header menu in sidebar) and falls back to the secondary background, matching the other themes (`themes/portfolio/style.css`).

## [1.109.11] – 2027-01-02

### Changed

- **Mobile custom-palette sidebar now actually 45 % opaque** — the `var(--header-nav-bg, color-mix(...))` fallback never applied the 45 % when a header menu background was set. The rule now mixes the header menu background with transparency (`color-mix(in srgb, var(--header-nav-bg, ...) 45%, transparent)`), so the background image shows through the drawer (`assets/css/background.css`). Easy to revert if it does not look right.

## [1.109.10] – 2027-01-02

### Fixed

- **Header background image no longer spills into the content on phones** — below 720 px the header was set to `position: static`, so the absolutely positioned `::after` layer holding the header background image lost its containing block and stretched across the whole page. The mobile header is now `position: relative` while still scrolling with the page, keeping the image inside the header (`assets/css/site.css`).

## [1.109.9] – 2027-01-02

### Changed

- **Less transparent background sidebar** — the shared background stylesheet now gives the sidebar 96 % opacity and drops the backdrop blur (no longer milky), leaving the custom-palette phone rule unchanged (`assets/css/background.css`).
- **Portfolio sidebar opaque below 900 px** — in the portfolio theme the sidebar is no longer transparent on narrow windows; it uses the secondary background colour so text stays readable when the sidebar overlays the content (`themes/portfolio/style.css`).

## [1.109.8] – 2027-01-02

### Fixed

- **Header dropdown no longer closes while moving the mouse down into it** — top-level dropdowns start 6 px lower and slide up over 0.15 s, so slow downward mouse movement left the hover area during the animation. An invisible 12 px bridge above the top-level `.menu-children` keeps the pointer inside the hover chain; below 1180 px the tools panel offset is now `top: calc(100% + .8rem)` (`assets/css/site.css`).

## [1.109.7] – 2027-01-02

### Changed

- **Tools panel frame also on wide screens** — `.nav-right` now has the same bordered, rounded frame with matching padding and secondary background above 1180 px as the floating panel on narrow screens; below 1180 px the panel sits slightly further below the menu (`top: calc(100% + .75rem)`) (`assets/css/site.css`).

## [1.109.6] – 2027-01-02

### Fixed

- **Live search suggestions no longer clipped in the mobile tools panel** — on narrow windows (`max-width: 1180px`) the opened `.nav-right` panel used `overflow-x: auto`, which also clipped vertical overflow and hid the suggestion dropdown below the panel. The panel now wraps its items onto multiple lines with `overflow: visible` instead of scrolling horizontally, and on phones (`max-width: 720px`) the suggestion list opens left-aligned from the search field so it stays inside the viewport (`assets/css/site.css`).

## [1.109.5] – 2027-01-01

### Fixed

- **Header font size and letter spacing values match the shadow card** — the `<output>` values (90 %, 0.04em) were unstyled browser defaults, oversized and wrapping inside the narrow card. They now use the same small muted tabular style as the shadow outputs, and the range inputs fill the remaining width (`assets/css/admin.css`).

## [1.109.4] – 2027-01-01

### Changed

- **Wider shadow sliders with tighter spacing** — the header shadow sliders now use `auto minmax(0, 1fr) auto` columns with smaller gaps, so each slider gets more width and sits closer to its label and value output (`assets/css/admin.css`).

## [1.109.3] – 2027-01-01

### Changed

- **Header shadow card moved into the header font group** — the shadow card now sits in the `header-font` group as a third card beside the font and size/letter-spacing cards (three cards side by side on desktop, previously a full-width card between header background and header menu background); the full-width grid rule was removed (`themes/default/admin/settings.php`, `assets/css/admin.css`).

## [1.109.2] – 2027-01-01

### Fixed

- **Corner radius now actually reaches the bottom-only shadow clip** — the previous fix put `--header-shadow-clip-radius` on `.site-shell > .site-header`, but the inline `--header-shadow-clip` is declared on `body`, so its `var()` was resolved against `body` (falling back to `0px`) before inheriting to the header. The radius variable now lives on `body` (11 px desktop, 0 on mobile/print), so the rounded clip really matches the header corners and the shadow “horns” are gone in Firefox and Chromium (`assets/css/site.css`).

## [1.109.1] – 2027-01-01

### Fixed

- **No shadow “horns” at rounded header corners with “Bottom only”** — the `--header-shadow-clip` value now uses `round` with the header's top corner radius (`--header-shadow-clip-radius`, 11 px on `.site-shell > .site-header`, 0 on mobile/print) instead of a square clip rectangle, so the shadow slivers in the rounded top corners disappear while the bottom shadow stays intact (`app/helpers.php`, `assets/css/site.css`, `themes/default/admin/settings.php`).

## [1.109.0] – 2027-01-01

### Added

- **“Bottom only” option for the header shadow** — a new checkbox next to “Inset” in the header shadow card clips the shadow to the bottom edge via `clip-path: inset(0 0 -100vh 0)`. Stored per mode as `header_shadow_bottom`, emitted by `palette_css_vars()` as `--header-shadow-clip` only when opacity > 0, inset is off and the option is checked; `.site-header` applies `clip-path: var(--header-shadow-clip, none)` (`app/helpers.php`, `app/router.php`, `assets/css/site.css`). The checkbox is disabled and cleared while Inset is active; live preview, reset (`↺`) and export/import include it; one new label in all eight language files.

## [1.108.0] – 2027-01-01

### Added

- **Header shadow in the custom palette** — a new “Header shadow” card in `/admin/settings#colors` (Custom palette, header group, between header background and header menu background) casts a configurable shadow under `.site-header`, separately for light and dark. Controls: colour with hex input, blur (0–80 px), spread (−40–80 px), opacity (0–100 %, 0 = off) and inset; stored per mode as `header_shadow_*`, emitted as `--header-shadow` only when opacity > 0 and applied to `.site-header` including the sticky header (`app/helpers.php`, `app/router.php`, `assets/css/site.css`). The admin card (`themes/default/admin/settings.php`, `assets/css/admin.css`) has live preview, reset (`↺`) and export/import support; seven new labels in all eight language files.

## [1.107.2] – 2027-01-01

### Changed

- **Sidebar menu indentation further reduced** — one more notch finer: 9 px per level (was 11 px) from the 8 px base, in the sidebar and the admin page tree (`assets/css/site.css`, `assets/css/tree.css`).

## [1.107.1] – 2027-01-01

### Changed

- **Finer sidebar menu indentation** — sidebar menus and the admin page tree now indent 8 px base plus 11 px per level instead of 18 px per level, so deeply nested entries keep more room in the narrow sidebar (`assets/css/site.css`, `assets/css/tree.css`).
- **Header toolbar links use the accent colours** — links in the header toolbar take `--accent-color` / `--accent-hover` instead of the header link colours.

## [1.107.0] – 2027-01-01

### Added

- **Live search suggestions in the header** — typing in the header search field (`form.kopf-suche`) now shows up to six matching pages in a dropdown below the field, fetched as JSON from the search page (`?format=json`) with a 180 ms debounce. Each suggestion shows the menu label and a highlighted excerpt; arrow keys select, Enter opens, Escape closes, and “Show all results” leads to the search page with the total count. Works in all seven themes without changing the form: without JavaScript (or if the request fails) it stays a normal GET search. New script `assets/js/search-suggest.js`, styles in `assets/css/site.css`, two new labels in all eight language files.

### Documentation

- **Pagination documented in all four READMEs** — `README.md`, `README.en.md`, `README_features.md` and `README_features.en.md` now cover the global `pager_enabled` switch in the Theme Workshop, the per-page `show_pager` select, and pager availability in all seven themes and on contact pages. Outdated theme-table claims (pager only in `minimal`/`tagebuch`, “no pager” in `editorial`, pager showing the menu label) were corrected.

## [1.106.1] – 2027-01-01

### Changed

- **Pagination select moved next to the page theme** — in `/admin/pages/new` and `/admin/pages/edit`, “Pagination” now shares the form row with “Page theme”, so both selects sit side by side on wide screens.
- **Contact pages have a pager too** — the shared contact template (`themes/default/site/contact.php`, used by all themes) renders the same previous/next navigation after the form and respects `show_pager` and the global `pager_enabled` switch.


## [1.106.0] – 2027-01-01

### Added

- **Previous/next page navigation in all themes** — a shared pager (`page_pager_neighbors()` and `render_page_pager()` in `app/helpers.php`, styled via `.ww-pager` in `assets/css/site.css`) now appears at the end of pages in all seven bundled themes. It links to siblings of the same language and parent, ordered by `order` and slug; tagebuch additionally limits the sequence to pages with the same page theme. The pager shows the page title from the “Seite” column.
- **Per-page pagination switch** — `/admin/pages/new` and `/admin/pages/edit` have a three-way “Pagination” select (`show_pager = default|show|hide`) next to the page title visibility. `hide` removes the page from the sibling sequence entirely, so neighboring pages skip over it rather than linking to it. `show` forces the pager on even when the global switch is off.
- **Global pagination switch in the theme workshop** — `/admin/settings#themebuilder` has a “Show previous/next page” toggle (`pager_enabled`, on by default) right between the theme cards and the copy fieldset. It saves immediately via `/admin/theme-builder` with `action=pager`; new translations were added to all eight language files.


## [1.105.19] – 2027-01-01

### Changed

- **Page title and menu label are now separate** — `page_display_title()` (`app/search.php`) returns the real page title from the “Seite” column of `/admin/menus` (`pages[].title`) instead of the menu label. All seven bundled themes (including breadcrumbs, child cards and pagers) now show that page title in headings, while navigation menus, footer links, search results and the river keep using the “Beschriftung” label from `menus.json` / `pages[].menu_label`.
- **tagebuch heading follows the global title switch** — removed the forced display of the page heading in the tagebuch theme; `show_title` and the global “Show page title” setting now work the same as in every other theme (an explicit per-page `show_title = hide` still wins).

## [1.105.18] – 2027-01-01

### Changed

- **Menu language filter lists only enabled languages** — the language dropdown in `/admin/menus` (`themes/default/admin/menus.php`) now uses `available_langs()` directly instead of adding every language found on existing pages. Pages in deactivated languages remain visible under “All” but can no longer be selected as a separate filter option.

## [1.105.17] – 2027-01-01

### Fixed

- **Editor alignment no longer lost on save** — the server-side HTML sanitizer (`app/sanitize.php`) now allows the CSS `display` property (restricted to harmless layout values such as `block`, `inline-block`, `flex`, etc.). TinyMCE centers images/media via `display:block; margin-left:auto; margin-right:auto;`; because `display` was stripped, the saved image lost its block layout and the auto margins stopped working, so it snapped back to the left after saving. Inline alignment styles are now preserved.
- **Removed forced audio centering** — dropped the hard CSS centering of `<audio>` players in page content and in the TinyMCE editor preview (`assets/css/site.css`, `assets/css/editor.css`) so audio follows the alignment chosen in the editor instead of being centered by the theme.

## [1.105.16] – 2027-01-01

### Fixed

- **Centered audio also in the editor preview** — the TinyMCE content CSS (`assets/css/editor.css`) now centers `<audio>` players the same way as the frontend. TinyMCE wraps audio in a narrow inline-block preview span, so the wrapper itself becomes a full-width block that centers the player; the editor now shows what the page will look like instead of leaving the player at the left edge.

## [1.105.15] – 2027-01-01

### Fixed

- **Audio players are centered in page content** — `<audio>` elements are inline by default, so `margin: auto` (as inserted by the editor) had no effect and the player stuck to the left. Audio in `.page-content` is now `display: block` with auto side margins, centering every player without any per-element inline style.

## [1.105.14] – 2026-12-31

### Changed

- **Handbuch TOC eases out at the target** — the smooth scroll to a heading now runs as a requestAnimationFrame glide with a `cubic-bezier(0.1, 0.1, 0.25, 1)` ease-out, so it lands softly at the anchor instead of stopping abruptly (duration scales with distance; `prefers-reduced-motion` still jumps instantly).
- **Footer slogan indented (portfolio, minimal)** — the footer slogan under the brand name now sits `margin-left: .5rem` indented, reading as a quiet sub-line set into the brand block.

## [1.105.13] – 2026-12-31

### Changed

- **Handbuch TOC glides like the docs TOC** — clicking a link in the handbuch theme's “On this page” jump list now scrolls smoothly to the heading instead of jumping, respecting the sticky-header offset and `prefers-reduced-motion` (same treatment the docs theme got in 1.105.8, plus the CSS `scroll-behavior` fallback).
- **Calmer footer slogan in portfolio and minimal** — the footer slogan under the brand name drops from `.86rem` to `.78rem` in both themes, back to a quiet sub-line under the 1rem footer brand instead of rivaling it.

## [1.105.12] – 2026-12-31

### Changed

- **Editorial brand title gets its own larger step** — in the editorial theme the centered brand title now renders at `1.4em` of the header base size (other themes: `1.25em`) while the slogan keeps its readable `0.88em`. The hierarchy title > navigation > slogan is restored without shrinking the slogan back down.

## [1.105.11] – 2026-12-31

### Changed

- **Slogan back to a readable share of the header** — the brand slogan now takes `0.78em` of the header base size again (editorial `0.88em`), as a relative size that scales with the header-font slider and per-font base instead of the fixed `rem` it had before. The earlier `0.62em` read too small at realistic sizes (e.g. Georgia at 90%), especially the thin strokes of script fonts.

## [1.105.10] – 2026-12-31

### Changed

- **Brand title and slogan scale with the header** — the site title now renders 25% larger than the header base size (a clear hierarchy step above the navigation) and the slogan is sized relative to the header (`0.62em`, editorial `0.7em`) instead of a fixed `rem`, so both grow and shrink together with the header-font slider and the per-font base (Great Vibes etc.) in every theme instead of staying tiny while the navigation scales.

## [1.105.9] – 2026-12-31

### Changed

- **Per-font base size for the header font size slider** — fine script/display fonts (Great Vibes and friends) no longer need the slider cranked up just to be legible: each font now has a fixed base (Great Vibes 150%, Italiana 115%, Cinzel/Cormorant 110%, Marcellus 105%, everything else 100%) and the slider shifts from there (slider 110% with Great Vibes = 160% actual). The percentage shown next to the slider is the actual rendered size. Existing sliders/settings are unchanged in meaning.

## [1.105.8] – 2026-12-31

### Changed

- **Gentle anchor scrolling in the docs theme** — clicking a link in the “On this page” table of contents now glides smoothly to the heading instead of jumping, respecting the sticky header offset and the visitor's `prefers-reduced-motion` setting (instant jump when reduced motion is requested). Native in-page anchor links on docs pages glide the same way via CSS.

## [1.105.7] – 2026-12-31

### Changed

- **The tagebuch theme always shows the page heading** — the diary theme now permanently displays the heading (menu label) in the page content, independently of the global “Show page title” switch, which can stay off for all other themes/pages. A per-page “hide title” (`show_title = hide`) still wins.

## [1.105.6] – 2026-12-31

### Changed

- **Headings, breadcrumbs, cards and pagers show the menu label** — every bundled theme now prints the `/admin/menus` label (e.g. “Tag 1 – Aufbruch” for a diary page) as the page heading instead of the raw page title, following the same chain as menus/search/river: label from menus.json first, then the page's own `menu_label`, then the title. Applies to the h1 in all seven themes (including the portfolio hero and the contact page), to breadcrumbs/parent crumbs and child-card titles (editorial, minimal, portfolio, tagebuch), and to the tagebuch/minimal pagers, which were already using it and now share one helper (`page_display_title()`). Pages without a menu entry keep showing their title. The browser tab title deliberately still uses the real page title.

## [1.105.5] – 2026-12-31

### Changed

- **English is the automatic fallback step** — when no fallback language is chosen in Settings → Languages (“Default language”), an enabled English now comes before the default language in the fallback chain instead of going straight to the default (e.g. a Russian visitor on a German-default site with no Russian translation now sees the English page first, with the notice naming American). A deliberately chosen fallback language still takes precedence, and if English is not enabled the chain is unchanged. No settings were changed on existing installs.

## [1.105.4] – 2026-12-31

### Added

- **Configurable fallback language for the language fallback** — under Settings → Languages, next to the “Enable language fallback” switch, a “Fallback language” selector chooses which language is shown first when a translation is missing (e.g. English for a Russian visitor on a German-default site). The chain is now: requested language → fallback language → default language. It applies to the language switcher, same-page redirects, the home page lookup and menus (missing pages now fill in from the fallback language first, with the correct badge). “Default language” keeps the previous behaviour exactly; an unconfigured fallback language behaves as before, so existing installs are unchanged until you pick one.

## [1.105.3] – 2026-12-31

### Added

- **Fullscreen button in the lightbox** — a ⛶ button now sits left of the ‹/› arrows in the large view (gallery and loose images) and toggles native fullscreen on the dialog, like pressing F11: the view fills the whole screen, and clicking the button again, pressing Esc, or closing the view exits fullscreen again. The button hides itself automatically in browsers without the Fullscreen API (or inside frames without permission).

## [1.105.2] – 2026-12-31

### Changed

- **Gallery images glow white on dark backgrounds** — in dark mode the gallery images no longer carry a black drop shadow (invisible on dark ground): the grid images now get a soft white halo from a layered bright glow plus a fine light edge, and the slideshow's drop shadows follow the photo's visible edge with the same white light instead of black. Hover/focus glow is slightly stronger; light mode is unchanged.

## [1.105.1] – 2026-12-31

### Changed

- **Lightbox closes on click anywhere** — in the gallery large view (and for loose images), clicking the image itself or the area beside it inside the dialog now closes the view with the soft fade, just like clicking the dark backdrop outside or the × button. The ‹/› buttons keep navigating, and the 350 ms guard so a swipe/drag does not count as a closing click is preserved. The image cursor now shows a hand (pointer) instead of grab; while dragging it still shows grabbing.

## [1.105.0] – 2026-12-31

### Added

- **Two-factor sign-in (2FA), per user** — optional second factor after the password, manageable by each user under Admin → Two-factor sign-in: authenticator app (TOTP, RFC 6238, with QR code + manual secret) and/or a 6-digit code by email (10 minutes, stored hashed only). Both methods can be active at once; the login step accepts either, plus single-use recovery codes (8, shown once, stored hashed). “Keep me signed in” deliberately does not bypass an enabled 2FA, and admins can reset a user’s 2FA completely from the user list (the emergency exit if a device is lost). Wrong codes count towards the existing login rate limit, attempts are capped, and everything is self-contained (pure-PHP QR library vendored in `app/qr/`, MIT – see `app/qr/NOTICE.txt`; no Composer, no database).

## [1.104.80] – 2026-12-31

### Fixed

- **Internal page links stored relatively** — like uploads, absolute links pointing exactly at this installation (same host + install path) are now rewritten to the plain slug on save (editor and Markdown import, via <code>content_internal_links_relative()</code> in <code>app/helpers.php</code>), so moving a backup between folders/domains no longer leaves dead <code>http://localhost/…</code> links behind. Foreign hosts, other installs and upload URLs are untouched. A one-off cleanup relativized the existing absolute page/upload links in the live pages (`home`, `home-en`, `tagebuch-theme`, `medienvorschau-en`); page revisions were left as-is and relativize themselves when restored/re-saved.

## [1.104.79] – 2026-12-31

### Added

- **Rename unused files in the Files tab** — like the gallery tab, unused files (any type) can now be renamed inline (✏️ → inline form, original extension kept, umlauts preserved). In-use files (🔒) stay protected server-side; name collisions are refused instead of overwritten.

## [1.104.78] – 2026-12-31

### Changed

- **Dropzone fills the available width** — in the compact header of both Files tabs the dropzone (<code>.files-dropzone-compact</code> inside <code>.files-top-upload</code>) now stretches across the whole remaining space (desktop and phone, root folder and subfolders alike); the empty upload-status line no longer reserves width.

## [1.104.77] – 2026-12-31

### Fixed

- **Dropzone text overflow in the compact Files header** — the one-line label (“… or drop images here” / “Dateien hierher ziehen …”) no longer spills out of the dropzone on desktop or phone; long labels now wrap inside the box.

## [1.104.76] – 2026-12-31

### Changed

- **Compact header in both Files tabs** — the folder dropdown, “new folder” form and the upload dropzone now share one row (desktop); the separate upload box and its summary are gone, the hints stay as one small line underneath. On narrower screens the row wraps again.

## [1.104.75] – 2026-12-31

### Added

- **Select, copy and move in the Files tab** — the **Files** tab now has the same selection card as the gallery tab (two-row icon card: how many files are selected, target folder dropdown, 📋 copy / ✂️ move / ❌ clear). Files can be copied or moved between the main folder and the one-level subfolders — also from mixed sources in the “All folders” view. Identical contents are skipped, name collisions get `-2`, `-3`, …; in-use files (🔒) may be copied but are never moved (confirmation popup first).

## [1.104.74] – 2026-12-30

### Added

- **Subfolders in the Files tab** — **Files → Files** now supports one level of subfolders (e.g. `rechnungen/`, `formulare/`): create, rename and delete folders from the folder bar, filter the list by folder (or “All folders”), and uploads go to the folder currently shown. The main folder stays the default, the gallery area is untouched (its `gallery/` folder is reserved and never counted here), folder renames update page/settings references automatically, and a folder containing in-use files cannot be deleted.

## [1.104.73] – 2026-12-30

### Changed

- **Gallery copy/move bar is now a two-row icon card** — **Files → Galleries**: row 1 shows “Copy to folder: N image(s) selected”, row 2 holds the target dropdown plus three large icon buttons (📋 copy, ✂️ move with the in-use confirmation, ❌ clear the selection). All carry tooltips and accessible labels, and the two-row layout also holds on phones.

## [1.104.72] – 2026-12-30

### Added

- **Rename unused gallery images** — in **Files → Galleries**, every unused image now has a pencil (✏️) action that opens an inline rename form under its row (name stem editable, extension is kept; umlauts are preserved, everything is cleaned like an upload name). In-use images (🔒) get no rename button, and the server refuses renaming them anyway; a name that already exists in the folder is refused instead of overwritten.

## [1.104.71] – 2026-12-30

### Changed

- **Move button stays usable, with a safety prompt** — instead of greying out, “Move” now asks for confirmation when ticked images include in-use ones (🔒): you can cancel, or proceed knowing the in-use ones stay put (the server still refuses to move them). The disabled state is also styled clearly in both light and dark mode (pale + not-allowed cursor). The selection column is now headed by a checkbox icon (☑) instead of the word, making it even narrower.

## [1.104.70] – 2026-12-30

### Added

- **Move gallery images between folders** — next to “Copy” in the file manager's gallery tab there is now a “Move” button: it moves the ticked images to the chosen folder and removes the originals. If any ticked image is in use (🔒), the button greys out; the server additionally refuses to move used images, so no page can end up linking into the void.

### Changed

- **Narrow selection column** in the gallery tab — the checkbox column is slimmer now, leaving more room for filenames.

## [1.104.69] – 2026-12-30

### Added

- **Copy gallery images between folders** — in the file manager's gallery tab you can now tick one or several images (or “select all visible”) and copy them into another gallery folder via the copy bar; the originals stay untouched. Identical contents already in the target are skipped, name collisions with different content become `-2`, `-3`, …; umlaut filenames are preserved.

## [1.104.68] – 2026-12-30

### Fixed

- **Umlauts survive every import and export path** — audited all upload, export and restore routes so names like `Dünen-gewebt.webp` are not mangled anywhere: the general editor upload (`handle_upload`) now keeps a readable cleaned name instead of a random hash, demo export names and the demo library accept Unicode letters, and gallery folder names keep umlauts (created as `größe`, URL-encoded in links). ZIP round-trips (demo export/import, snapshot/backup restore, full backup) already preserved UTF-8 entry names and were verified end to end. Page slugs stay ASCII on purpose — they are URLs, not filenames.

## [1.104.67] – 2026-12-30

### Fixed

- **Gallery uploads keep umlauts in the filename** — `Dünen-gewebt.webp` previously became `dunen-gewebt.webp` (and showed as “Dunen gewebt” in the portfolio), because the readable-name cleanup reused ASCII slugification. It now keeps letters including ä/ö/ü (and other Unicode letters), only replacing unsafe characters, so the portfolio caption reads “Dünen gewebt” again. Camera-style names and random hashes still get a random name.

## [1.104.66] – 2026-12-30

### Changed

- **Gallery uploads keep a readable filename** — instead of always storing a random hash (`10610b5074706805.webp`), a gallery/portfolio upload now keeps a cleaned version of the original name (`duenen2.webp` stays `duenen2.webp`, umlauts become ASCII, collisions get `-2`, `-3`, …). Camera-style names (`IMG_1234`, `DSC0001`) and already-random names still get a random name, so they never show up as a nonsense caption. The portfolio theme can therefore use the filename as its caption out of the box; real captions in the normal gallery editor are unchanged.

### Fixed

- **Slideshow captions are centred** — captions added in the gallery editor now also show (centred under the image) in slider mode, matching the grid view.

## [1.104.65] – 2026-12-30

### Fixed

- **Demo export now includes portfolio folder images** — images referenced only through a page’s `portfolio_folder` (e.g. `gallery/portfolio-theme-1/lavendel.webp`) were previously missed by the “used uploads” scan, so a used-only demo export dropped them and the imported portfolio page lost its header/gallery images. Portfolio folder images now count as used — also in the file manager’s delete protection, so they are no longer shown as unused. Snapshots/backups already carried them (they archive all of `data/uploads/`).

## [1.104.64] – 2026-12-30

### Fixed

- **Portfolio gallery: no more hash filenames as captions** — uploaded images get random names (`10610b5074706805.webp`) which the portfolio theme previously turned into the caption under the image. Only readable filenames (e.g. `duenen.webp` → “Duenen”) now become a caption and alt text; random upload hashes show no caption at all. A proper caption can still be given through the normal `ww-gallery` in the page content, as before.

## [1.104.63] – 2026-12-30

### Fixed

- **Portfolio folder field was visible with the standard theme** — `.form-row { display: flex }` overrode the `hidden` attribute, so “Portfolio gallery folder” showed even on new pages with “Standard theme (default)”. A `.form-row[hidden]` rule (plus the toggle script setting `display` directly) now hides it reliably; it appears only when the effective theme is `portfolio` — either chosen for the page or as “Standard theme (portfolio)”.

## [1.104.62] – 2026-12-30

### Changed

- **Portfolio folder field: explained before choosing, kept when switching themes** — the page editor now shows a short intro line directly above the folder dropdown (“first image becomes the overlay header, the rest the gallery”), so the field explains itself the moment you pick the `portfolio` theme. Changing a page away from `portfolio` no longer deletes a chosen folder; other themes simply ignore it, and it is there again when you switch back.

## [1.104.61] – 2026-12-30

### Changed

- **Portfolio footer: “Powered by …” on its own line** — the extra footer text appended by the `site_footer_text` filter (e.g. by the Hello plugin) now renders below the copyright line instead of breaking awkwardly mid-line in the narrow right column, so the footer wraps cleanly after “© year site title” in most views.

## [1.104.60] – 2026-12-30

### Changed

- **Portfolio child cards take their thumbnail from the child's portfolio folder** — the card image now comes from the first (oldest) image of the child's chosen gallery folder, exactly like the overlay header image on the child page itself; only without a folder does the first content image serve as thumbnail. Cards no longer appear imageless when a portfolio child page has text-only content.

## [1.104.59] – 2026-12-30

### Added

- **Portfolio theme: overlay header image + dedicated gallery folder** — a page using the `portfolio` theme can pick one gallery folder in the page editor ("Portfolio gallery folder" dropdown, shown only for that theme; folders are created under Files → Gallery or in the editor gallery dialog). The first image of that folder becomes the overlay header image with the page title on top of it; the remaining folder images appear below the content as the page's own portfolio gallery. Foreign `ww-gallery` images never mix in. Without a folder there is no cover and the content renders unchanged — the old duplicate (first content image shown twice) is gone. Renaming a gallery folder now also updates `portfolio_folder` on pages.


## [1.104.58] – 2026-12-30

### Fixed

- **docs/handbuch sidebar now honours “Open on first visit”** — both themes forced the sidebar open on desktop and ignored `sidebar_auto_open`; they now follow the same rule as default (admin tree always open, visitors start collapsed when the switch is off). The head script that restores the visitor's stored choice applies unchanged in all themes.


## [1.104.57] – 2026-12-29

### Changed

- **Removed the ineffective “Font stretch” slider** — none of the bundled or system fonts provides a `wdth` axis, so the control never visibly changed anything (nothing was broken, it was simply inert). The Header font card is now followed by one stacked card holding **font size** and **letter spacing**, which matches the taller Header font card better. Stored legacy `header_font_stretch` values are ignored.


## [1.104.56] – 2026-12-29

### Changed

- **Header colours in sidebar: colours yes, font no** — with “Header menu colours in the sidebar” on, the sidebar keeps taking background and link colours from the Header group, but no longer inherits the header font family, size, letter spacing or stretch; it stays a clear, easily readable menu (decorative header/script fonts belong in the header only).


## [1.104.55] – 2026-12-29

### Fixed

- **Bundled themes aligned to default header** — docs, handbuch, editorial, minimal, portfolio and tagebuch no longer pin the site title to a fixed 16px/1rem with `letter-spacing: normal`, so the Custom-palette header font, size slider and letter spacing now apply in every theme (docs keeps its compact 16px base, scaled via `--header-font-scale`); editorial keeps its centred masthead layout, its title follows the header values like the menu.


## [1.104.54] – 2026-12-29

### Added

- **Header typography neighbours** — next to the Header font card, each mode (light/dark, Custom palette) now gets three sliders: font size (80–150 %, emitted as `--header-font-scale`), letter spacing (−0.05–0.30 em, `--header-letter-spacing`) and font stretch (50–150 %, `--header-font-stretch`; only takes effect with variable-width fonts such as Cinzel). All three preview live, travel through palette export/import, and apply to the site title, header menu and – where enabled – the header-coloured sidebar.


## [1.104.53] – 2026-12-29

### Added

- **Six self-hosted header/editor fonts (SIL OFL 1.1)** — Cinzel (variable 400–900, classical Roman capitals), Marcellus, Cormorant Garamond (variable 300–700, incl. italic), Italiana, Great Vibes (formal script) and Metal Mania (the user-supplied `MetalMania-Regular.ttf`, verified against Google Fonts: SIL OFL 1.1, © Open Window) join the system fonts in the header-font dropdowns and the editor; latin subset only, ~240 KB total, licence texts in `assets/fonts/*-OFL.txt`. @font-face files load lazily, so pages that do not use a font pay nothing.


## [1.104.52] – 2026-12-29

### Fixed

- **Header font “Default” no longer emits a CSS variable** — an empty choice now leaves the theme font untouched (previously the mapped system stack was always emitted, which would have overridden theme brand fonts). Only a concrete choice (Arial/Georgia/Verdana/Courier New) sets `--header-font-family`.


## [1.104.51] – 2026-12-29

### Added

- **Header font choice (Custom palette)** — next to the header-link weights, each mode (light/dark) now offers a "`header_font_family`" dropdown with the same five choices the editor uses (System, Arial, Georgia, Verdana, Courier New). Stored per mode in `custom_light`/`custom_dark`, emitted as `--header-font-family` and applied to the site title, the header menu and – where enabled – the header-coloured sidebar rows; travels through palette export/import and previews live in Settings. The CJK `:lang()` rules stay untouched, so CJK pages still render their Source Han Serif faces.


## [1.104.50] – 2026-12-29

### Changed

- **Medium+ shadow refined to .4px** — tuned down from .5px after on-screen comparison (live setting verified: `header_link_weight: mediumplus`, computed 500 + .4px shadow). Still visibly stronger than plain Medium, a smaller step towards Semi-bold/Bold.


## [1.104.49] – 2026-12-29

### Changed

- **Medium+ shadow tuned to .5px; weight snapping documented** — the fake-bold shadow on Medium+ is now `.5px` (measured ink: 500 pur 257 → Medium+ 322 → 600/Bold 401 on the local system font, a smaller step). Also measured: the local system font ships only Regular and Bold faces, so 400/500 render identical and 600/700/800/900 render identical — Semi-bold and Bold therefore look the same with static fonts; only variable fonts show all steps.


## [1.104.48] – 2026-12-29

### Changed

- **Medium+ is now true 500 + fake-bold, not 550** — measured on the system font: 550 snaps to (pixel-identical) 600, so “Medium+” was just Semi-bold. Medium+ now runs as weight 500 with a stronger same-colour text-shadow (`.8px`), landing optically between Medium and Semi-bold (ink coverage sits midway); in variable fonts the shadow thickens the interpolated step alike.


## [1.104.47] – 2026-12-29

### Changed

- **Medium+ header links get a subtle fake-bold** — the new 550 weight snaps to 600 in static system fonts, so “Medium+” now also emits `--header-link-faux-shadow: 0 0 .35px currentColor`-style text-shadow (value only when any of the three header weights is `mediumplus`), applied to the header menu titles and the header-coloured sidebar rows. In variable fonts this slightly thickens the already interpolated 550; in static fonts it makes the step visibly stronger than 500 without jumping to a different face.


## [1.104.46] – 2026-12-29

### Added

- **New header-link weight “Medium+” (550)** — between Medium (500) and Semi-bold (600) in the custom-palette font-weight dropdowns (header link/hover/active); lang key `custom_font_weight_mediumplus` in all eight languages. Renders as a true in-between step in variable fonts (e.g. CJK); with static system fonts the browser snaps to the nearest available weight.


- **Pending for the next release:** rebuild `wikiwise-demo-marjan.zip` with the current state (including v1.104.45 blur removal), then push/tag.

## [1.104.45] – 2026-12-29

### Fixed

- **Docs-theme card no longer “pops” at the end of the page fade** — the article cards in docs/handbuch/editorial/tagebuch carried `backdrop-filter: blur(8px)` under `hat-hintergrund`; Chromium does not apply a child’s backdrop-filter while a parent’s opacity animates, so the blur only kicked in after the fade ended and the card jumped last. The redundant `hat-hintergrund` card rules (92% colour-mix + blur over an already opaque `--bg-secondary` base) are removed; minimal/portfolio keep their 90% card surface (transparent base) but lose the blur lines. The editorial header’s matching blur rule is removed too. Card surfaces are now fully controlled by `--bg-secondary` (custom palettes included), and the page fade is smooth at every background-image opacity.


## [1.104.44] – 2026-12-29

### Changed

- **Page fade-in reverted to the whole-body fade (v1.104.43 undone)** — animating only the background image (v1.104.43) drifted away from the proven behaviour: the fade must dim the whole `<body>`, because the page surface is part of the effect. `/home` (standard theme, image shining through over Marjan's head) fades cleanly under the body animation, while the docs-theme cards (`/cms-readme`, `/readme-features`) carry their own near-opaque 92% + blur surface — fading only the image made those jump differently. Back to `body.ww-page-fade` (opacity 0→1) as of v1.104.42; the `--bg-opacity` variable approach is removed again. The actual end-of-fade pop on docs-theme pages was later traced to the cards’ `backdrop-filter` (see 1.104.45), not to the body fade.


## [1.104.43] – 2026-12-29

### Changed

- **Page fade-in now animates only the background image** — the load fade no longer dims the whole `<body>` (which multiplied body opacity × image opacity and made the image jump at the end when the configured background opacity was below 100%, e.g. 40%). Instead `.sw-bg-bild` animates from 0 to its configured opacity (`--bg-opacity`), so the surface and content stay constant and the end value is reached smoothly at every setting; without a background image the page is simply there immediately. The settings' live preview updates the same CSS variable.


## [1.104.42] – 2026-12-29

### Security

- **TinyMCE December security advisories assessed and documented** — upstream TinyMCE 8.11.1 (2026-12-03) fixes stored XSS via an embedded `data:` URI in iframe URLs (GHSA-hr8p-3p6h-9fw3) and a media-plugin bypass of `sandbox_iframes`/`convert_unsafe_embeds` (GHSA-4pv6-c8h9-q8v6); both were already mitigated locally (PATCHES.md #4/#5) plus server-side. The `sandbox_iframes_exclusions` bypass (GHSA-4fq4-f4jg-3vmx) needs ≥7.0.0 and does not apply (option absent in 6.8.5; hosts checked server-side). `SECURITY.md` updated; no code change required.


## [1.104.41] – 2026-12-29

### Changed

- **Unicode toolbar icons** — WikiWise's own TinyMCE buttons (gallery 🖼️, callout 💡, remove 🗑️, cloak 🔒) now use compact UTF-8 glyphs instead of hand-drawn SVG markup; the icons render identically in every browser, need no skin-fill guarding, and keep the inspector tidy. TinyMCE's built-in buttons keep their skin SVGs.



## [1.104.40] – 2026-12-29

### Fixed

- **Cloak toolbar icon no longer filled black** — TinyMCES skin paints toolbar SVGs with a dark fill (`.tox .tox-tbtn svg`), which filled the open lock drawing of the 🔒 cloak button; the icon now sets `fill: none` inline (and the admin CSS guards it), so only the currentColor outline shows.



## [1.104.39] – 2026-12-28

### Fixed

- **Cloak-card links are visible in the editor** — web addresses inside a cloaked block are now linked (new window) in the editor card as well, not only after reveal in the browser; links inside the card are always shown in the link color underlined, like the mailto address.



## [1.104.38] – 2026-12-28

### Added

- **Links inside cloaked address blocks** — web addresses (http/https/www.) in a cloaked block now become clickable links opening in a new window in the browser, and real editor links in the selection (including custom link text and “open in new window”) are carried along encrypted in `data-ww-links` and restored on reveal. Emails keep their automatic `mailto:` links; only http/https/mailto/tel targets are honored.



## [1.104.37] – 2026-12-28

### Added

- **Editable cloak cards in the editor** — cloak cards behave like images: single-click selects the whole card and it can be dragged to another position; double-click (or double-tap) a cloaked address card to edit its text in place: the card becomes editable with a solid outline, every keystroke re-encrypts the cipher, and clicking elsewhere or pressing Esc closes it again. Single-click still selects the whole card (delete with Del keeps working), and the save path still stores only the cipher.



## [1.104.36] – 2026-12-28

### Fixed

- **Address cloaking: no cleartext left in the source** — the visible editor-card label inside a cloaked block was being stored and delivered along with the cipher, so name/email still appeared in plain text in the page source (found on a test imprint page). The editor now strips the card content on save (keeping only `data-ww-cipher`), and the sanitizer empties cloaked cards server-side as a safety net whenever the cloaking switch is on — existing pages are cleaned on their next save. With the switch off, blocks stay visible as text as before.


## [1.104.35] – 2026-12-28

### Added

- **Address cloaking for whole imprint blocks** — select a name/address/email block in the page editor and click the new 🔒 toolbar button (right after the callout-block button): the block is stored only as an encrypted data block (`div.ww-cloak` with `data-ww-cipher`); name, postal address and email are revealed in the browser by `assets/js/address-cloak.js` (emails become clickable `mailto:` links automatically). Without JavaScript a notice appears instead of the address. The new “Protect address blocks (cloaking)” switch under Settings → Appearance (default on) disables the script; sanitizer already allows the block, and the editor shows the cloaked block as a visible, editable card. This stops plain source-scraping harvesters; it is no substitute for a contact form.


## [1.104.34] – 2026-12-28

### Fixed

- **Home badge for every language in the page list** — `/admin/pages` now marks the home page of each language (e.g. `home-en`) with the usual 🏠 badge and `is-home` row highlight, resolved via `translations[lang]` on the stored parent slug (`home_slug`) — the same source the page form's translation fields use. Previously only the slug stored in the `home_slug` setting itself was marked, so the English home page was invisible in the list and under the “All languages”/English filters. Resolution is strict — parent slug plus its translation slugs only, with no fallback to the first published page of a language (which wrongly marked the Impressum while the German home page was still a draft). Draft home pages/translations are marked too; the badge tooltip names the language.


## [1.104.33] – 2026-12-28

### Added

- **Content-anchor switch** — next to the “Content” label on the page form now sits a small switch (“Anchor: jump to content after saving”, with tooltip, all eight languages). The browser remembers the choice (`localStorage` `ww_content_anchor`); it travels as the hidden `content_anchor` field, and the save redirects only append `#content-field` when it is on. Turn it off when a save should land at the top instead — e.g. only switching Draft → Published — while keeping the jump for normal editing saves.


## [1.104.32] – 2026-12-28

### Fixed

- **Content anchor after saving** — “Save & stay” on the page form now redirects back to the edit form with the `#content-field` anchor on the “Content” label (success and error redirects alike), so you land at the editor again instead of at the top of the form. A small script in the page form re-anchors the label after TinyMCE has initialised (its remembered/custom height shifts everything below it) and keeps the label clear of the pinned `.page-form-actions.is-sticky` bar.


## [1.104.31] – 2026-12-28

### Added

- **Remembered page-editor height** — the TinyMCE editor on the page form (`/admin/pages/new` and edit, same form) now remembers its dragged height in the browser (`localStorage` key `ww-page-editor-height`, min 120 px), like the Theme Workshop editor: the next page form starts at that height. Height only, never the width; fullscreen size is ignored. The “Content” field label/textarea also gets a `scroll-margin-top` aligned to the pinned `.page-form-actions.is-sticky` bar, so jumping to/focusing it never slides underneath the sticky bar.


## [1.104.30] – 2026-12-28

### Added

- **Tooltip on the palette field** — the “Color palette” label under Settings → Colors now carries a title tooltip (`palette_field_hint`, all eight languages) explaining that it sets the palette first-time visitors see (and the standard when the palette switcher is disabled), and that saved custom-palette settings stay available via the palette switcher.


## [1.104.29] – 2026-12-28

### Changed

- **Shorter pre-delay label** — the field under Settings → Appearance now reads “Einblendung verzögern (ms)” / “Delay fade-in (ms)” instead of “… (Vorverzögerung)” / “… (pre-delay)”; the explanatory tooltip is unchanged.


## [1.104.28] – 2026-12-28

### Changed

- **Fade duration and pre-delay side by side** — the two page-fade fields under Settings → Appearance → Page & sidebar now share one `.settings-card-fields` row (the same two-column pattern as sidebar/page width), so duration and delay sit next to each other and wrap cleanly on narrow screens. No behaviour change.


## [1.104.27] – 2026-12-28

### Added

- **Pre-delay for the page fade-in (setting)** — new field “Delay fade-in (pre-delay)” directly next to “Fade in page on load” under Settings → Appearance → Page & sidebar (`page_fade_delay_ms`, 0–1000 ms, default 0, also copied by demo settings). The page first stays invisible (background colour only — white or black depending on palette and light/dark) and the fade-in animation only starts after the waiting time: implemented in CSS with `animation-delay` + backwards fill via a `--ww-page-fade-delay` variable emitted by all seven site layouts (only meaningful when the fade duration is > 0; with reduced motion the page still appears immediately).


## [1.104.26] – 2026-12-28

### Fixed

- **Table first column no longer breaks simple words** — the previous fix (v1.104.25) only protected `<code>` cells; plain one-word first-column cells such as “Admin”/“Editor” in the roles table were still split mid-word by `overflow-wrap: anywhere`. The first column of article tables now uses normal wrapping (breaks only at spaces, column sized to the longest word), while `<code>` in that column stays on one line; long prose in the remaining columns still wraps anywhere.


## [1.104.25] – 2026-12-28

### Fixed

- **Table first-column code no longer breaks mid-word** — in article tables (e.g. the imported README theme table on `/cms-readme`) short one-word cells such as `editorial`/`portfolio` were wrapped inside the word because `overflow-wrap: anywhere` was meant for long prose. `<code>` in the first column now keeps `white-space: nowrap` (and normal wrapping), so the browser widens that column instead; the second column still wraps normally. Mobile table scrolling behaviour is unchanged.


## [1.104.24] – 2026-12-28

### Fixed

- **Skip link print fix actually applied** — the previous change (v1.104.23) accidentally left a stray double quote in front of `.skip-link:focus` in `site.css`, which made the browser drop that rule (and the following print rule). Removing the stray quote restores both the focus rule and `@media print { .skip-link { display: none !important; } }`, so Chromium no longer prints the “Skip to content” box. Verified with a Chromium print-to-PDF run.


## [1.104.23] – 2026-12-28

### Fixed

- **Skip link no longer prints in Chromium** — “Skip to content” is hidden with `display: none` in `@media print` (`assets/css/site.css`). On screen it was only shifted out of view with `translateY(-200%)`, which Chromium still printed as a box at the top of the page (Firefox did not); the print stylesheet now removes it entirely. Also removed the local `README-Notizen.md` audit notes file from the repository at the user request.


## [1.104.22] – 2026-12-28

### Documentation

- **README wording pass after the user audit (DE+EN, synchronized)** — clarified that `SECURITY.md` describes the CMS security model including the TinyMCE hardening (not TinyMCE alone); “What the WikiWise CMS can do” as the section title; the editor line now names the image-gallery and image/video toolbar buttons; consistent “WikiWise CMS” wording in the 301-redirect lines; documented the “Inbox only” mail mode (contact form stores in the CMS inbox without sending mail); the front-end/tools paragraph now lists the RSS feed tool, drops the “(optional)” on search and notes that each header tool can be disabled separately; noted that individual pages can be set to a specific theme; merged the duplicated short “Search engines” section at the bottom into the top “What … can do” summary (now a single cross-reference) to avoid repetition.


## [1.104.21] – 2026-12-28

### Documentation

- **README audit against the code (DE+EN, synchronized)** — corrected the palette count (10 built-in palettes including custom, not 9), the Settings tab count (eight tabs including the Theme Workshop, not seven), added the missing hooks/filters (`site_footer_after`, `page_revisions_limit`, `feed_limit`, `update_repo`, `demo_readme_github_base`, `demo_readme_github_blob_base`) to the short README, noted that the revision limit is adjustable (default 20, global 0-500) in the limits table, and documented draft-parent subtree hiding and search-term highlighting on the target page in the short README. Everything else in README.md/README.en.md (themes, limits, roles, security, backup, markdown) already matched the code.


## [1.104.20] – 2026-12-28

### Added

- **Whole page fades in on load (setting, default 500 ms)** — the entire view now fades in softly on every page load (`body.ww-page-fade` with a `--ww-page-fade` duration in `site.css`, pure CSS, no JavaScript; the class/variable are set by all seven site layouts only when the value is > 0). New setting **“Fade in page on load”** in milliseconds under Settings → Appearance → Page & sidebar (`page_fade_ms`, clamped 0–2000, default 500, 0 = off; also copied by demo settings). With `prefers-reduced-motion` the page appears immediately.


## [1.104.19] – 2026-12-28

### Fixed

- **Real magnifier cursor instead of the bare `zoom-in` keyword** — `cursor: zoom-in` alone is rendered as a plain arrow by Firefox/Chromium depending on platform and is easily overlooked, so gallery and loose images now use a small self-hosted SVG cursor graphic (`assets/images/cursor-zoom-in.svg`, hotspot 12 12 at the lens centre, `zoom-in` as fallback) in `site.css`.


## [1.104.18] – 2026-12-28

### Changed

- **Lightbox fades in and out softly, magnifier cursor on gallery images** — opening/closing the large view (Gallery and loose images share it) now fades dialog + backdrop (`is-opening`/`is-closing` classes in `gallery.js`, `.22s` ease-out opacity in `site.css`): the `×`/backdrop click and the Escape key first fade out (200 ms), then the native `dialog.close()` runs; with `prefers-reduced-motion` everything stays instant as before. Gallery images also get the `zoom-in` magnifier cursor like loose images (`.ww-gallery a.ww-gallery-open img`), so clickable images read consistently.


## [1.104.17] – 2026-12-28

### Added

- **Loose images open in the large view** — images outside a gallery (simply pasted screenshots or a hand-copied image grid, e.g. in a table, like the screenshots on `/cms-readme`) now open in the existing lightbox on click (`gallery.js` collects them in `.page-content`, excluding gallery images, already-linked images and `class="no-lightbox"`): neighbouring loose images form a browsable set (arrows, counter, swipe, keyboard), a single image opens without navigation; caption from `figcaption`, otherwise `alt`; keyboard-operable (`role="button"`, Enter/Space) with a zoom cursor/focus ring. New toggle **“Open loose images large”** under Settings → Appearance → Page & sidebar (`lightbox_loose_images`, default on; passed to the script as `#ww-lightbox-i18n`, also honoured by demo settings copies). Real galleries are unchanged and never double-collected; without JavaScript pages stay as before.


## [1.104.16] – 2026-12-28

### Added

- **Collapsible phone admin menu** — on screens up to 670 px the whole sidebar menu (navigation grid plus logout, palette, language switcher and version) can now be collapsed via a ☰ button next to the brand (`assets/js/admin-nav.js`, `data-admin-nav-toggle`, `aria-expanded`/`aria-controls`): it starts collapsed (a stored choice in `localStorage` key `ww-admin-nav-open` wins), tapping a menu item collapses it again so the content is immediately visible, and on desktop (≥ 671 px) the panel is always shown with the button hidden. The logout control is thus no longer in the way of everyday taps; the panel wraps navigation + footer (`display: contents` on desktop keeps the 100vh sidebar layout unchanged).


## [1.104.15] – 2026-12-28

### Fixed

- **Phone admin navigation as a fixed two-column grid** — on screens up to 670 px the sidebar navigation used to wrap by text length (short items three per row, long ones two, the final item alone), which looked irregular and wasted space. It now sits in a fixed two-column grid (`display: grid; grid-template-columns: 1fr 1fr`) with equal cell widths and a minimum tap height (`min-height: 2.25rem`); an odd final item spans both columns. The update badge keeps its own line under icon + label and fits the cell without overflowing. Verified by Chromium screenshots at 390 px (before / grid / single-column comparison); desktop sidebar unchanged.


## [1.104.14] – 2026-12-27

### Fixed

- **Update badge no longer overflows the sidebar** — with an update available, the badge used to sit inline after “Aktualisierung/Update” and push past the 200 px sidebar (`white-space: nowrap` + fixed icon/text widths vs. the narrow column): measured in Chromium the badge ended 70 px beyond the sidebar edge (83 px beyond the nav), was clipped on the right and left a horizontal scrollbar at the bottom of the navigation. The badge now wraps onto its own line under icon + label (indented like the text, `flex-wrap: wrap` on `a.has-update-badge`, badge `flex: 0 0 auto` with `margin-left: calc(1.25rem + .45rem)`), so it fits fully inside the sidebar with no horizontal scroll. Verified by measurement + screenshot in Chromium with a simulated newer version; the mobile (row-wrap) layout is unchanged.


## [1.104.13] – 2026-12-27

### Changed

- **Update check now starts on the dashboard, so the sidebar badge is there at first sight** — entering `/admin` (admin role only) calls the new `update_check_on_dashboard()` (`app/update.php`), which delegates to the existing `update_latest_tag(false)`: the 1-hour cache (`data/update-check.json`, 5 minutes on error) still applies, so entering the dashboard costs no extra GitHub call within the hour, and `/admin/update` no longer needs to fetch first — it shows the cached latest version and only the “Check again” button forces a fresh query. The sidebar badge itself keeps reading only the cache (`update_available_cached()`), so no admin page ever queries GitHub on its own. Previously the fresh check ran only when opening `/admin/update`, which made the badge appear exactly when it was already too late to notice it.


## [1.104.12] – 2026-12-27

### Removed

- **Per-theme demo archives `wikiwise-demo-docs.zip`, `wikiwise-demo-editorial.zip` and `wikiwise-demo-minimal.zip` removed** (saves ~28.5 MB in the repo) — all four older archives (`default`/`docs`/`editorial`/`minimal`, v1.62.x) held identical content (16 pages, same menus/uploads); they differed only in the preset `theme` in `settings.json`. Since the Theme Workshop (`/admin/settings#themebuilder`) is the single central theme switch, importing `wikiwise-demo-default.zip` and switching the theme there afterwards replaces the three duplicates. Kept: `wikiwise-demo-default.zip` (calm entry point) and `wikiwise-demo-marjan.zip` (own contents, custom palette, 18 pages). No code change needed: `demo_library_list()` reads whatever `.zip` files with a valid `demo.json` lie in `demos/` — the selection now simply shows two entries. All four READMEs and `demos/README.md` updated.


## [1.104.11] – 2026-12-27

### Changed

- **Minimal pager shows the menu label instead of the page title** — same change as the tagebuch pager (v1.104.10), now in `themes/minimal/site/page.php`: the previous/next titles come from the `/admin/menus` label stored in `menus.json` (recursive `search_menu_labels()`: header → footer → sidebar, first non-empty wins), falling back to `pages[].menu_label` and only then to the page title — the same order as menus, river and search.


## [1.104.10] – 2026-12-27

### Changed

- **Tagebuch pager shows the menu label instead of the page title** — in `themes/tagebuch/site/page.php` the previous/next (Weiterreisen) titles now come from the `/admin/menus` label stored in `menus.json` (via the existing recursive `search_menu_labels()`: header → footer → sidebar, first non-empty wins), falling back to `pages[].menu_label` and only then to the page title — the same order as menus, river and search. This makes e.g. the English diary neighbour show “How it works” instead of “CMS README features” when its menu label differs from the title.


## [1.104.9] – 2026-12-27

### Fixed

- **Theme Workshop link in the per-page theme hint now renders as a real link** — the hint is output as (trusted) HTML with the internally generated workshop URL escaped, instead of `e(sprintf(...))` which showed the `<a href="...">` markup as literal text. The hint text itself (all 8 languages) is unchanged: “Standard theme” follows the Theme Workshop setting immediately, a fixed page theme stays put, river/search/404 always stay standard.


## [1.104.8] – 2026-12-27

### Changed

- **Theme switching now lives only in the Theme Workshop** — the duplicate theme dropdown in Appearance (`settings-card-select`, `name=theme`) is gone; that card now only shows “Active theme: %s” with a link to `/admin/settings#themebuilder`. Saving the main settings form keeps the current theme instead of reading `theme` from POST, so the workshop (`admin/theme-builder` activate) is the single switching place. The per-page theme hint now explains (with a linked “Theme Workshop”): “Standard theme” follows the workshop setting immediately, a fixed page theme stays put; river/search/404 always stay standard. New `settings_theme_hint` key in all 8 languages.

## [1.104.7] – 2026-12-27

### Changed

- **Subpages follow a draft parent temporarily** — new `page_is_publicly_visible()` in `app/helpers.php` walks the parent chain: a page whose own status is not visible stays invisible, and any ancestor that is draft/scheduled/withdrawn hides the whole subtree publicly (direct URL 404 for visitors, absent from menus, sidebar, search, river, feed, sitemap and theme child-card/pager lists). Nothing is written to `pages.json`: the children keep their own published switch, so republishing the topmost parent brings them all back at once. Missing parent slugs and cycles fall back to the page’s own status. Admin/preview views are unaffected (logged-in users still see drafts). Applied in `menu_pages()`, `search_candidates()`, `show_page()`, `show_river()`, `feed_items()`, the SEO sitemap, and the minimal/portfolio/tagebuch templates; the admin menu table keeps listing published pages as before.

## [1.104.6] – 2026-12-27

### Fixed

- **READMEs now list all seven bundled themes** — `README.md`/`README.en.md` advertised only `default`, `minimal`, `editorial`, `docs` everywhere (intro feature list, theme table, favicon note) and said “each theme has a matching demo archive”; `handbuch`, `portfolio` and `tagebuch` were missing. All four READMEs now say 7/seven themes, the theme tables include the three newer themes (with editorial pager removed and minimal pager corrected), and the demo-archive paragraphs note that the three newer themes have no archive of their own (five archives stay five: four per older theme plus marjan).

## [1.104.5] – 2026-12-27

### Added

- **Highlighted search terms on the target page** — result links now carry the query as `?q=`; a small script (`assets/js/search-highlight.js`, loaded by all seven theme layouts) wraps matching words in the article text (`.page-content` only — header, menus and footer stay untouched) in `<mark class="search-hit">` using the same colour mix as the result excerpts, and scrolls the first match into view. No `?q=`, no change; the query stays in the URL so a reload keeps working.

## [1.104.4] – 2026-12-27

### Changed

- **Search results show the menu label as heading** — like the menus and the river, a search result title now prefers the stored label from `menus.json` (recursively, header/footer/sidebar; e.g. “Was es kann” instead of “CMS README”), then `pages[].menu_label`, then the page title. `search_pages()` now returns `menu_label`/`display_title` alongside `title`, and the search template highlights the displayed heading.

## [1.104.3] – 2026-12-27

### Changed

- **Gallery dialog: folder actions as icon buttons + rename** — the red “Delete folder” text button in the editor gallery dialog is now a 🗑️ icon button (tooltip/aria-label “Delete folder”), with a 📝 icon button to its left (tooltip/aria-label “Rename folder”). The pencil opens an inline rename row pre-filled with the current folder name; confirming calls the new JSON endpoint `admin/gallery/folder/rename`, which reuses `gallery_rename_folder()` (CSRF; rewrites embedded gallery URLs in pages.json and reports how many pages were updated). Both icons show only for subfolders, never for the base gallery/ folder, exactly like delete.

## [1.104.2] – 2026-12-27

### Added

- **Delete gallery folders from the editor gallery dialog** — the gallery dialog (ww-gallery-dialog) again offers deleting the currently selected subfolder: a red “Delete folder” button next to “New folder” (visible only for subfolders, never for the base gallery/ folder), with a confirmation naming folder and image count. The new JSON endpoint `admin/gallery/folder/delete` reuses `gallery_delete_folder()` (CSRF, refuses while images are still used by pages, deletes files + folder) — the same logic the file manager has always had; only the dialog button/endpoint had been lost.

## [1.104.1] – 2026-12-27

### Changed

- **Editor media library includes subfolders** — the TinyMCE image/media file picker (custom dialog fed from `themes/default/admin/page_form.php`) previously listed only top-level files in `data/uploads/` (`glob(.../*)` + `is_file` skip). It now walks `data/uploads/` recursively, so images under `uploads/gallery/` (including gallery subfolders) appear too, shown with their relative path (e.g. `gallery/bild.jpg`) and inserted with the correct nested URL.

## [1.104.0] – 2026-12-27

### Changed

- **Tagebuch pager now also requires the same theme** — diary entries link only to siblings with the same parent page **and** the same page theme, so a diary overview at root (e.g. Sommerreise 2026) no longer points at unrelated root pages such as the handbuch test page.
- **Editorial theme no longer has a pager** — the previous/next navigation was removed (PHP and CSS) so editorial stays a clean standalone magazine look; as a start page it now ends with the content.

### Added

- **Minimal theme gains a previous/next pager** — links only between siblings (same parent page, same language, by order; no theme filter), so at root every root page can be clicked through in sequence.

## [1.103.3] – 2026-12-27

### Changed

- **Pager links only between siblings (editorial & tagebuch)** — the previous/next page navigation now considers only published pages in the same language **with the same parent page**, ordered by the order field. Previously it walked the whole page tree, so neighbours could be unrelated pages (e.g. Impressum before a diary entry, or a portfolio page after it). Diary entries under different parent pages no longer mix, and pages without a parent form the root group.

## [1.103.2] – 2026-12-27

### Changed

- **New pages start with header and sidebar menu switches on** — the blank new-page form (admin/pages/new) now pre-fills show_in_header and show_in_sidebar as true (footer stays off), instead of starting with all menu switches off. As a draft (the default status for a new page) the page still does not appear in any visitor menu, so publishing is enough to make it show up; editors who do not want it in a menu can untick the switches. The save handler applies the same defaults when the menu fields are missing (new page), and keeps the existing flags for existing pages when an old form does not send them. Existing pages are unchanged.


## [1.103.1] – 2026-12-27

### Changed

- **Toggle switches are easier to see when off** — the track (.slider) and knob (:before) now get a 1px outline in --text-muted, and the knob a subtle shadow. In the Marjan (custom) palette the off-track was a very pale pink (--bg-active #f6d4d7) with an almost white knob (--bg-secondary), so off switches nearly disappeared on the light background; the outline keeps the switch itself visible in light and dark mode without changing any palette colour or row background.


## [1.103.0] – 2026-12-27

### Added

- **New bundled theme tagebuch (Diary / Travel)** — a diary-styled sibling of editorial: serif reading card, the page date (from created/updated) in the header line above the title, reading time, calm chapters, and previous/next-page navigation as journeying onward. Header and sidebar follow exactly the default theme values; fully palette-compatible like the other bundled themes. Registered as read-only in the Theme Workshop (tagline themebuilder_tag_tagebuch in all 8 languages), selectable as a per-page theme.


## [1.102.0] – 2026-12-27

### Added

- **New bundled theme portfolio (Images / Portfolio)** — images first: the first image in the page content becomes a large cover image under the title, images and galleries (site.css .ww-gallery) get calmer frames and captions, and child-page cards show a thumbnail from each child page's first image. Header and sidebar follow exactly the default theme values; fully palette-compatible like the other bundled themes. Registered as read-only in the Theme Workshop (tagline themebuilder_tag_portfolio in all 8 languages), selectable as a per-page theme.


## [1.101.0] – 2026-12-27

### Added

- **New bundled theme handbuch (Handbook / Docs)** — a calmer sibling of docs: article on the left, automatic on-this-page table of contents with scroll-spy on the right, no breadcrumbs, and a meta line under the title with estimated reading time (~200 words/min) and the last-updated date. Header and sidebar follow exactly the default theme values; fully palette-compatible like the other bundled themes. Registered as read-only in the Theme Workshop (tagline themebuilder_tag_handbuch in all 8 languages), selectable as a per-page theme.


## [1.100.16] – 2026-12-27

### Changed

- **Minimal article now 86px wider than the page-width setting** — the fixed addition grows from 82px to 86px (4px more, tuned by measuring on screen with a second tool). Setting itself unchanged.

## [1.100.15] – 2026-12-27

### Changed

- **Minimal article now 82px wider than the page-width setting** — the fixed addition grows from 75px to 82px (7px more, tuned by measuring on screen). Setting itself unchanged.

## [1.100.14] – 2026-12-27

### Changed

- **Minimal article now 75px wider than the page-width setting** — the fixed addition grows from 62px to 75px (13px more, tuned by measuring on screen). Setting itself unchanged.

## [1.100.13] – 2026-12-27

### Changed

- **Minimal article now 62px wider than the page-width setting** — the fixed addition grows from 45px to 62px (17px more, tuned by measuring on screen like the editorial card). Setting itself unchanged.

## [1.100.12] – 2026-12-27

### Changed

- **Minimal article 45px wider; content spacing back to normal measures** — article.page.minimal-page now uses max-width calc(var(--page-width, 1169px) + 45px) like the editorial card (fixed addition, page_width setting unchanged). The airy clamp top/bottom padding in .site-content (clamp(1.75rem,3.5vw,3rem) / clamp(2.5rem,5vw,4rem)) is replaced by normal values: padding-top 1rem, padding-bottom 2.5rem.

## [1.100.11] – 2026-12-27

### Changed

- **Minimal header now matches the default theme** — container padding 1rem top/bottom (was .85rem), brand title 1rem with normal letter spacing (was 1.15rem / -.01em), brand slogan margin .5rem and full opacity (was 0 / .85), header now a solid var(--header-bg, var(--bg-secondary)) surface with a full border-bottom instead of the 88% frosted glass look, and the body-wide letter-spacing .005em removed so header text measures and spaces like in default. The minimal article already follows --page-width like the default .page (max-width var(--page-width)); only its own top/bottom spacing in .site-content stays airy and frameless.

## [1.100.10] – 2026-12-27

### Changed

- **Editorial article now 29px wider than the page-width setting** — the fixed addition on article.page.editorial-page grows from 17px to 29px (one more request round with the on-screen pixel measure). Setting itself unchanged.

## [1.100.9] – 2026-12-27

### Changed

- **Editorial article 17px wider than the page-width setting** — `article.page.editorial-page` now uses `max-width: calc(var(--page-width, 1169px) + 17px)` instead of exactly `--page-width`. The `page_width` setting itself (input in the admin settings) is unchanged and remains the reference value for the default theme and all other layout widths; only the editorial article card grows by the fixed 17px. Side padding stays 1rem like default.

## [1.100.8] – 2026-12-27

### Changed

- **Editorial article edge distance now like the default theme** — measured on screenshots: in default, article.page has no inner padding, so text runs to the --page-width edge (only the container frame gives distance); editorial added clamp(1.25rem, 4vw, 3.25rem) side padding (~52px), making the text column ~100px narrower than the card and visibly further from the edge. Editorial article padding is now 1.5rem 1rem 2rem: side distance 1rem like the container in default, top/bottom keep air for meta line, ornament and pager. The card still follows --page-width, centered, with editorial typography unchanged.

## [1.100.7] – 2026-12-27

### Fixed

- **Editorial collapsible sidebar no longer shows an empty framed box** — spelling out the sidebar values in the editorial theme (v1.100.6) made its .site-sidebar rule as specific as the collapse rule in site.css but later in load order, so width 0 / padding 0 / border none lost and an empty bordered rectangle stayed visible on the right when collapsed. The editorial stylesheet now repeats the collapse values (width: 0; padding: 0; border: none on desktop) just like site.css does for the default theme.

## [1.100.6] – 2026-12-27

### Changed

- **Editorial: article column follows the page-width setting; right sidebar values now explicitly the default ones** — the hard 740px reading-column cap `max-width: min(var(--page-width, 1169px), 740px)` on `article.page.editorial-page` was removed; the article now uses `max-width: var(--page-width, 1169px)` and grows with the page-width setting (still centered, still the editorial book look with ornament, meta line and pager). The right-hand `.site-sidebar` in editorial only overrode left/right before and inherited the rest from site.css; those inherited default values (250px width via --sidebar-width, transparent background, 1px border, 8px radius, .75rem padding, height calc(100vh - var(--sidebar-top)), 16px base size, mobile width min(..., 86vw) with dvh heights and mirrored shadow) are now spelled out in themes/editorial/style.css so the sidebar is verifiably identical to default, mirrored to the right. The content gap next to the sidebar is now the same 10px offset as in default (was +20px).

## [1.100.5] – 2026-12-27

### Changed

- **Docs theme sidebar now matches the default theme** — the docs-specific docked sidebar (no border, flat bottom-left corner, fixed inner padding, 92% mixed background, smaller menu titles) was replaced by the default values from site.css: transparent background, full 1px border, 8px radius on all corners, .75rem padding, top fallback 4rem instead of 3.6rem, and height calc(100vh - var(--sidebar-top)) instead of bottom: 0. The docked site-layout override (padding: 0, align-items: stretch) and the redundant mobile sidebar rule were removed; the sidebar font-size is 16px like in default so the em-based grips/toggles size identically, while the Inter font family stays. The content/footer margin now uses the same calc(var(--sidebar-width) + 10px) offset as default. Docs article typography, TOC and the two-column shell are unchanged.

## [1.100.4] – 2026-12-27

### Removed

- **Docs theme: breadcrumbs removed** — the docs page template no longer renders the Startseite breadcrumb above the title (the generating PHP in themes/docs/site/page.php and the docs-breadcrumb CSS rules including the line underneath in themes/docs/style.css are gone). The page looks like the default theme up top: title directly, then content. The docs TOC and sidebar are unchanged.

## [1.100.3] – 2026-12-27

### Changed

- **Docs theme header fonts now match the default theme** — the docs base font size (15px, for the compact article typography) no longer shrinks the header: `.site-header` now sets `font-size: 16px`, so menu, search, toggles and brand use the same sizes as in `default`. The brand title also drops its tighter `letter-spacing: -.015em` (now `normal`), so the site title renders with the same letter spacing as the default theme. The Inter font family and the 15px size for the article area stay unchanged.

## [1.100.2] – 2026-12-27

### Changed

- **Docs theme header now matches the default theme height** — the `.site-header .container` padding in `themes/docs/style.css` changed from `.65rem 1.5rem` to `1rem 2rem`, the brand title from `1.05rem` to `1rem` and the brand slogan from `.74rem` to `.78rem`, i.e. exactly the values of the central `site.css` used by the `default` theme (the header markup was already identical; only these three rules made the docs header ~11px lower). The docs-specific typography below the header is untouched. Verified locally on `/home` (default) vs `/cms-readme` (docs).

## [1.100.1] – 2026-12-27

### Changed

- **Bundled themes are now fully palette-compatible, including the “Custom” header colours** — `minimal`, `editorial` and `docs` used their own `.site-header` background (`--bg-secondary`/primary mixes), which outranked `site.css` and ignored the Custom palette's header variables (`--header-bg`, `--header-text`, `--header-nav-bg`, `--header-link` + hover/active/weights). Their header rules now read `var(--header-bg, var(--bg-secondary …))` (editorial brand also `--header-text`), so every bundled theme — and any single page using one via `page_theme` — renders exactly in the active palette, light and dark, including Custom. One hard-coded shadow colour in editorial now uses `--shadow-color`. No visual change with built-in palettes or when no custom header colours are set (fallbacks preserve the previous look).

## [1.100.0] – 2026-12-27

### Added

- **Per-page theme** — each page can optionally use a different theme than the site standard (e.g. a long README in `docs` while everything else stays in the standard look). New optional `page_theme` field per page (empty = standard theme); the page editor has a “Theme for this page” dropdown between the menu box and the publish schedule, listing all themes including workshop copies. Single-page views (and preview links) render layout + content template of the chosen theme; a missing/deleted theme automatically falls back to the standard theme. River, search, 404/offline and the admin area always stay in the standard theme.

## [1.99.8] – 2026-12-27

### Fixed

- **Theme Workshop editor: width no longer traps itself small** — remembering a shrunk width made the wrapper shrink with the textarea, so the editor could be dragged narrower but never wider again. Now only the height is remembered (`ww-tb-editor-height`, old `ww-tb-editor-size` is cleaned up) and the editor always uses full width (`resize: vertical`). Height behaviour unchanged.

## [1.99.7] – 2026-12-27

### Changed

- **Theme Workshop editor: remember its size + jump anchor after saving** — the editor is now freely resizable (drag handle bottom-right; height and width are remembered in the browser via `localStorage`, surviving saves, page changes and browser restarts; the highlight overlay follows the wrapper size). After saving a file the redirect lands on `#tb-edit` (the “Edit file” fieldset has that anchor id) and the page scrolls straight to it, in the workshop tab with the edited file selected.

## [1.99.6] – 2026-12-27

### Fixed

- **Theme Workshop: saving a file no longer lands on the General tab** — the save redirect now returns to the workshop tab with the edited theme/file selected (`?tb_theme=…&tb_file=…#themebuilder`), and the settings tab script robustly understands those params (plus `#themebuilder/theme/file` style hashes) instead of falling back to General. Same landing behaviour kept for copy/delete/activate.

## [1.99.5] – 2026-12-27

### Changed

- **Theme Workshop editor: lightweight syntax highlighting** — PHP and CSS files are now coloured in the browser without any external library. The textarea stays the input and submits the raw text unchanged; a colour overlay underneath mirrors scrolling and text exactly. PHP: tags, keywords, strings, comments, variables, numbers, function calls. CSS: comments, strings, at-rules, selectors, properties, values, hex colours. Also: Tab now inserts a tab character, and long lines scroll horizontally instead of wrapping.

## [1.99.4] – 2026-12-27

### Changed

- **Theme Workshop cards: tidy top row, trash button instead of the fat delete row** — the own-theme card no longer gets a full-height bottom delete row that stretched the whole card row. Delete is now a small 🗑️ button at the top-right, directly left of the activate switch (with tooltip/aria-label and the usual confirmation), and cards are no longer stretched to equal height: each card ends directly under its tagline. The name + “(active) · bundled” labels stay on one line.

## [1.99.3] – 2026-12-26

### Changed

- **Theme Workshop cards: small activate switch top-right** — the big “Activate” buttons are replaced by a compact switch in the top-right corner of each card (active theme: on and locked; others: off, clicking activates — there is no off/deactivate). Cards without a delete action now end directly under the tagline, saving vertical space.

## [1.99.2] – 2026-12-26

### Changed

- **Theme Workshop cards: short tagline instead of the file list** — the “site/layout.php, site/page.php, style.css” enumeration per card is replaced by one short sentence from the README theme section (classic layout, breadcrumb + card grid, magazine look, documentation with table of contents); own copies show “Your own copy – shape it your way here.” (all 8 languages).

## [1.99.1] – 2026-12-26

### Changed

- **Theme Workshop tab: hide the settings actions bar there** — the sticky “Save + pin” bar submits the settings form, which has no function in the workshop tab. It is now hidden only in that tab (still shown, unchanged, in all other settings tabs).

## [1.99.0] – 2026-12-26

### Changed

- **Theme Workshop: removed “Create from template”, copying is the start; bundled themes are now read-only.** The misleading empty-theme button (it only created an empty style.css) and its endpoint are gone. The workshop now presents copying as the way in (“Copy theme — the good start”). The bundled repo themes (default/minimal/editorial/docs) can no longer be overwritten in any way: saving into them is refused server-side, copying onto them is refused, deleting stays refused, and the editor shows them read-only with a hint to edit a copy instead. Your own copies remain fully editable and survive updates.

## [1.98.7] – 2026-12-26

### Fixed

- **Theme Workshop: missing files looked like a dead Edit button** — e.g. themes/default has no style.css of its own (it uses assets/css/site.css), so the editor correctly stayed empty with only a small “new” hint. The missing state is now explicit: a bold hint plus the same text as the editor placeholder (all 8 languages), clearly stating the file will be created on save.

## [1.98.6] – 2026-12-26

### Changed

- **Theme Workshop: clarify the two Save buttons** — the top bar saves the CMS settings, the button under the editor saves the edited theme file (different endpoints). It is now labelled “Save file” (“Datei speichern”) in all 8 languages so the two are no longer mistaken for duplicates.

## [1.98.5] – 2026-12-26

### Fixed

- **Settings: pin switch for the actions bar had no effect in the Theme Workshop tab** — since the workshop panel moved outside the settings form (1.97.2), the sticky actions bar was trapped inside that form and could not stick while scrolling the workshop panel. The bar now sits outside the form and its Save button submits via form="ww-settings-form", so it sticks across all settings tabs again.

## [1.98.4] – 2026-12-26

### Changed

- **Theme Workshop: one Edit button instead of four** — the per-card “Edit” links are gone; a single “Edit” button now sits right next to the file select in “Edit file” and opens the file chosen in the theme + file dropdowns.

## [1.98.3] – 2026-12-26

### Fixed

- **Theme Workshop: buttons in “New theme” lowered to input height** — keep the original one-line row, just align the row to the bottom so “Create from template” / “Copy” sit level with their input fields instead of floating next to the labels. (Reverts the two-row layout from 1.98.2.)

## [1.98.2] – 2026-12-26

### Fixed

- **Theme Workshop: misaligned buttons in “New theme”** — labels stacked above full-width inputs, so the submit buttons floated mid-row away from their fields. The create/copy rows are now a flex row aligned to the bottom (label above a sized input, button on the same line as the field).

## [1.98.1] – 2026-12-26

### Changed

- **Theme Workshop: “New theme” and “Edit file” boxes now use the full width** instead of the narrow settings-box width (max-width removed for the workshop boxes); the “New theme” legend stays on one line.

## [1.98.0] – 2026-12-26

### Changed

- **Theme Workshop layout:** the two hints now span the full width on their own lines above the themes, and the theme list is shown as cards side by side (default/docs/editorial/minimal, two columns on medium screens, stacked on phones). Actions (activate/edit/delete) sit at the bottom of each card; the active theme is highlighted.

## [1.97.2] – 2026-12-26

### Fixed

- **Theme Workshop: activating `default` in `/admin/settings#themebuilder` did nothing** — the workshop panel was inside the big settings form (`admin/settings/save`), so the browser dropped the nested activate/copy/edit forms and submitted the settings form instead (theme stayed on docs/editorial/minimal). The panel now sits outside the settings form; settings save and workshop actions work independently again.

## [1.97.1] – 2026-12-26

### Behoben

- **Theme-Werkstatt: kaputte PHP-Datei ergab 500 statt Fehlermeldung:** token_get_all(..., TOKEN_PARSE) wirft bei Syntaxfehlern eine ParseError-Exception statt false zurueckzugeben. Der Lint-Aufruf ist jetzt in try/catch (Throwable) gefasst; die alte Datei wird sauber wiederhergestellt und eine Fehlermeldung angezeigt.

## [1.97.0] – 2026-12-26

### Neu

- **Theme-Werkstatt (Einstellungen -> neuer Tab, nur Admins):** Mini-Werkstatt fuer eigene Themes direkt im Admin. Bestehendes Theme kopieren oder leer aus Vorlage neu anlegen, einzelne erlaubte Dateien (site/layout.php, site/page.php, site/river.php, site/404.php, site/contact.php, site/offline.php, site/search.php, site/feed_dialog.php, site/head_meta.php, site/no_content.php, style.css) im Browser bearbeiten, aktivieren oder loeschen. Beim Speichern entsteht eine .bak-<Zeit>-Kopie; PHP-Dateien werden per Lint (token_get_all mit TOKEN_PARSE) geprueft und bei Fehler automatisch zurueckgesetzt - kein halb fertiges Theme. Mitgelieferte Themes koennen kopiert/editiert, aber nie geloescht werden; das aktive Theme ist loeschgeschuetzt. Eigene Themes ueberleben Selbst-Updates in themes/<name>/, weil der Updater nur ersetzt und nie loescht. Helfer in app/themebuilder.php, Endpunkt POST /admin/theme-builder (CSRF), Tab in themes/default/admin/settings.php, alle 8 Sprachdateien.

## [1.96.3] – 2026-12-26

### Behoben

- **Selbst-Update kaputt (500 auf /admin/update/run):** Die Kopfzeile von handle_admin_update_run() in app/router.php fehlte seit v1.93.0 (beim Einfuegen von handle_admin_update_backup_delete() versehentlich mit ersetzt), sodass der Router eine undefinierte Funktion aufrief. Der Update-Knopf ist damit seit 1.93.0 funktionslos gewesen; die Funktion ist jetzt wieder vorhanden. Lokal per POST auf /admin/update/run verifiziert (kein 500 mehr, saubere Rueckleitung auf /admin/update).

## [1.96.2] – 2026-12-26

### Geaendert

- **Fluss-Ansicht zeigt Menue-Beschriftung als Ueberschrift:** Auf /fluss stehen jetzt die gespeicherten Menue-Labels (z. B. \u201eWas es kann\u201c statt \u201eCMS README\u201c) statt der Seitentitel, wie bereits im Seitenbaum auf /admin/menus. Fallback-Reihenfolge: Menue-Labels aus data/menus.json, sonst pages[].menu_label, erst dann der Titel (themes/default/site/river.php). Die normale Seitenansicht bleibt unveraendert.

## [1.96.1] – 2026-12-26

### Behoben

- **Sortieren per Griff ging nicht:** Das Pointer-Event-Ziehen (v1.96.0) verschob die gezogene Karte bereits waehrend der Bewegung im DOM; dadurch ging die Pointer-Erfassung am Griff verloren und der Zug brach ab (besonders auf Touch-Geraeten). Jetzt bleibt die Karte waehrend des Ziehens an Ort und Stelle, nur die Zielkarte zeigt die Drop-Markierung, und die Karte wird erst beim Loslassen an der Zielstelle eingesetzt und sofort gespeichert.

## [1.96.0] – 2026-12-26

### Neu

- **Dashboard-Karten: Bedien-Elemente erst bei Hover, Ziehen auch per Touch:** Auf Geraeten mit Maus (hover + fine pointer) sind Pin und Zieh-Griff an jeder Karte erst sichtbar, wenn die Maus ueber der Karte ist, die Karte den Fokus enthaelt oder gerade gezogen wird. Auf Touch-Geraeten ohne Hover bleiben Pin und Griff immer sichtbar. Das Ordnen laeuft nicht mehr ueber HTML5-Drag & Drop (das kennt kein Touch), sondern ueber Pointer Events: Griff druecken, Karte bewegen und ueber der Zielkarte loslassen – funktioniert mit Maus, Finger und Stift; ein einfacher Tipp ohne Bewegung verschiebt nichts. Reihenfolge wird weiterhin sofort serverseitig gespeichert.

## [1.95.2] – 2026-12-26

### Behoben

- **Dashboard-Karten blieben leer:** Die Ausgabe-Schleife am Ende der Kartenreihe (v1.95.0/v1.95.1) stand ausserhalb eines PHP-Blocks und wurde als Text gedruckt, sodass gar keine Karten erschienen. Die Schleife ist jetzt in einen PHP-Block eingebettet; alle Karten werden wieder in der gespeicherten Reihenfolge ausgegeben. Per Test auf localhost verifiziert: Speichern via POST /admin/dashboard-cards legt data/dashboard-cards.json an und die Reihenfolge gilt nach erneutem Laden.

## [1.95.1] – 2026-12-26

### Behoben

- **Erste drei Dashboard-Karten fehlten:** Bei der serverseitigen Reihenfolge-Renderung (v1.95.0) fehlte vor den ob_start-Aufrufen ab der zweiten Karte das einleitende PHP-Tag, sodass Status, Startseite und Seiten in einen falschen Puffer geschluckt und die uebrigen Karten ungeordnet direkt ausgegeben wurden. Alle 11 Karten-Segmente sind jetzt sauber eroeffnet; der Zieh-Griff zeigt das vorgesehene Zeichen.

## [1.95.0] – 2026-12-26

### Neu

- **Dashboard-Karten per Drag & Drop ordnen, serverseitig gespeichert:** Jede Karte hat oben links einen Zieh-Griff (⠿); Ziehen und Loslassen ordnet die Karte in der Reihe neu. Reihenfolge, angeknipste Karten und Offen-Stand werden **sofort ohne Extra-Knopf** in `data/dashboard-cards.json` **pro Benutzer** gespeichert (`dashboard_cards_prefs()`/`dashboard_cards_save()` in `app/storage.php`, Endpoint `POST /admin/dashboard-cards` mit CSRF in `app/router.php`) – Browser-Speicher leeren löscht die Einstellungen damit nicht mehr. Die gespeicherte Reihenfolge wird bereits serverseitig gerendert (`themes/default/admin/dashboard.php`); die Datei ist von Sicherungen ausgenommen.

## [1.94.2] – 2026-12-26

### Behoben

- **Wieder-Aktivieren einer Dashboard-Karte wirkte erst nach F5:** `apply()` im Dashboard-Skript (`themes/default/admin/dashboard.php`) übernahm bei jedem Aufruf den beim Laden gelesenen Pin-Stand erneut und überschrieb frische Klicks auf die Pin-Nadeln. Jetzt wird der gespeicherte Stand nur einmal beim Laden in `aria-pressed` übernommen; danach zählt allein der DOM-Stand, sodass auch zwei Karten nacheinander sofort aktiviert werden.

## [1.94.1] – 2026-12-26

### Behoben

- **Dashboard-Karten ließen sich nicht ausblenden:** Das Script setzte das `hidden`-Attribut, doch `display: flex` an `.card` überschrieb die Browser-Voreinstellung für versteckte Elemente, sodass abgeknipste Karten sichtbar blieben. Neue Regel `.card[hidden] { display: none; }` in `assets/css/admin.css`.

## [1.94.0] – 2026-12-26

### Neu

- **Dashboard-Karten ein- und ausblendbar:** Ein Knopf oben rechts über der Kartenreihe klappt die ganze Reihe auf/zu. Jeder Karte hat zudem einen kleinen Pin-Knopf (📌): Angeknipste Karten bleiben auch bei zugeklappter Reihe sichtbar, abgeknipste werden ausgeblendet. Der Zustand (Reihe offen/zu und welche Karten angeknipst sind) wird im Browser gespeichert (`localStorage`); ohne JS bleibt alles sichtbar. Keine Alarm-Sonderregel und keine Mini-Ansicht – die Entscheidung liegt bewusst beim Nutzer (`themes/default/admin/dashboard.php`, `assets/css/admin.css`, alle 8 Sprachdateien).

## [1.93.0] – 2026-12-26

### Neu

- **Update-Sicherungen werden begrenzt und sind löschbar:** Nach erfolgreichem Selbst-Update bleiben in `data/updates/` nur die **zwei neuesten** Sicherungs-ZIPs (`update_backup_prune()` in `app/update.php`); ältere werden automatisch entfernt. Auf `/admin/update` listet eine Tabelle alle Sicherungen mit Größe und Datum und bietet je Datei einen Lösch-Knopf mit Rückfrage (`/admin/update/backup-delete`, CSRF, nur Admins). Die Dashboard-Karte Gesamtgröße zeigt die Summe der Update-Sicherungen zusätzlich als eigene Zeile (`install_size_updates`).

## [1.92.2] – 2026-12-26

### Geändert

- **Seitenstruktur (`/admin/menus`) zeigt die Menü-Beschriftung statt des Seitentitels:** Zeilen im Baum oben tragen jetzt die Beschriftung aus der Menü-Tabelle unten (gespeicherte Menü-Labels aus `data/menus.json`, sonst `pages[].menu_label`, erst dann der Titel), z. B. „Was es kann“ statt „CMS README“ (`render_page_tree()` in `app/helpers.php`). Die Tabelle „Menü-Einträge“ selbst bleibt unverändert; die öffentliche Sidebar nutzt weiterhin das Sidebar-Label.

## [1.92.1] – 2026-12-26

### Behoben

- **Badge-Text in der Admin-Sidebar sprachrichtig:** Das Update-Badge („Neu …“) an der Sidebar nutzt jetzt den neuen Sprachschlüssel `update_badge_new` in allen acht Sprachdateien (de/en/es/fr/ja/ko/ru/zh-CN) statt des hartcodierten deutschen „Neu“. Zudem sind die englischen READMEs (`README.en.md`, `README_features.en.md`) auf den aktuellen Stand gezogen.

## [1.92.0] – 2026-12-26

### Neu

- **Update-Badge in der Admin-Sidebar:** Liegt auf GitHub eine neuere Version bereit, trägt der Link „Aktualisierung“ in der Sidebar ein buntes Badge mit der neuen Versionsnummer (z. B. „Neu 1.93.0 ✨“, `themes/default/admin/layout.php`, `assets/css/admin.css`). Gelesen wird dafür ausschließlich der Zwischenspeicher `data/update-check.json` über die neue Funktion `update_available_cached()` in `app/update.php` – die Sidebar fragt GitHub **nicht** bei jedem Aufruf ab. Die eigentliche Prüfung bleibt der Seite `/admin/update` vorbehalten; nach dem Prüfen dort erscheint das Badge auf allen Admin-Seiten. Sichtbar nur für Admins, ohne Dashboard-Karte.

## [1.91.7] – 2026-12-26

### Behoben

- **Seitlicher Sidebar-Sprung ab Fensterbreite > `site_width` behoben:** Die horizontale Position von `.site-sidebar` wird nicht mehr per JavaScript (`--site-left`/`--site-right`) vor dem Erscheinen der Scrollleiste gemessen, sondern direkt in CSS über `max(1px, calc(50% - (var(--site-width, 1500px) / 2) + 1px))` an `.site-shell` gekoppelt (`assets/css/site.css`, `themes/docs/style.css`, `themes/editorial/style.css`, `themes/*/site/layout.php`). Im Theme `editorial` ist zudem `transition: right` am `.sidebar-toggle` von `0.25s` auf `0.2s` angeglichen.

## [1.91.6] – 2026-12-26

### Behoben

- **Seitliches Nachziehen des Sidebar-Griffs beim Laden behoben:** `.site-sidebar`, `.site-content` und `.sidebar-toggle` starten beim ersten Zeichnen ohne Transition (`html:not(.sb-ready)`); erst nach dem ersten Frame setzt das Layout-Skript aller vier Site-Themes die Klasse `sb-ready`, sodass das spätere Auf-/Zuklappen sanft animiert bleibt. Zudem ist `transition: left` am `.sidebar-toggle` von `0.25s` auf `0.2s` an die Sidebar-Breite angeglichen (`assets/css/site.css`, `themes/*/site/layout.php`).

## [1.91.5] – 2026-12-26

### Behoben

- **Sidebar springt beim Laden nicht mehr:** Die feste Seitenleiste (`.site-sidebar`, `position: fixed`) hing bis zum ersten JS-Durchlauf am CSS-Fallback `--sidebar-top: 4rem` und sprang erst dann auf die gemessene Header-Unterkante. Ein kleines Inline-Skript direkt nach `</header>` setzt `--sidebar-top` (und `--site-left/right`) jetzt vor dem Rendern des Layout-Blocks; die laufende Neuberechnung bei Scroll/Resize/Umbruch bleibt erhalten (`themes/default|docs|editorial|minimal/site/layout.php`).

## [1.91.4] – 2026-12-26

### Behoben

- **Self-Update übernimmt jetzt auch `docs/`:** `update_allowed_roots()` in `app/update.php` enthielt den Ordner `docs/` nicht, deshalb wurden bei einer Aktualisierung über `/admin/update` die Programmdateien ersetzt, die Screenshots unter `docs/screenshots/` aber ausgelassen. Dadurch fehlten nach dem Live-Update die in den READMEs verlinkten Bilder (z. B. auf `cms-readme`). `docs/` wird jetzt wie die anderen Programmordner mitkopiert.

## [1.91.3] – 2026-12-26

### Behoben

- **Dashboard-Karte „Aktuelle Startseite“ sprachabhängig:** `dashboard_data()` (`app/router.php`) nutzt jetzt `home_slug_for_lang()` für die aktuelle Admin-Sprache (mit Rückfall auf `home_slug`), sodass im englischen Admin z. B. `Startpage` (`/home-en`) statt `Startseite` (`/home`) erscheint.

## [1.91.2] – 2026-12-26

### Behoben

- **Wabbel-Schutz auch für Menüpunkte mit Untermenü (`▾`):** `.site-nav.header-nav .menu-item.has-children > .menu-title::before` berücksichtigt im unsichtbaren Breitenplatzhalter jetzt auch den Dropdown-Pfeil (`" ▾"`), damit Nachbarpunkte wie `Contact` beim Hover über `Gallery` nicht mehr verrutschen (`assets/css/site.css`).

## [1.91.1] – 2026-12-26

### Behoben

- **Kein Layout-Shift mehr im Header-Menü bei wechselnder Schriftstärke:** `render_menu_tree()` setzt `data-label` im Header-Menü, `palette_css_vars()` berechnet `--header-link-max-weight` aus der stärksten gesetzten Schriftstärke, und `.site-nav.header-nav .menu-title::before` reserviert diese Breite unsichtbar mit `height: 0` (`app/helpers.php`, `assets/css/site.css`).

## [1.91.0] – 2026-12-25

### Neu

- **Schriftstärke für Header-Menüfarben:** In den Karten `header_link`, `header_link_hover` und `header_link_active` der Farbwelt „Eigene“ (Hell & Dunkel) lässt sich jetzt die Schriftstärke über verständliche Begriffe wählen (`Normal`, `Mittel`, `Halbfett`, `Fett`). Gespeichert als `*_weight` in `settings.json`, ausgegeben als `--header-link*-weight` (`app/helpers.php`, `app/router.php`, `themes/default/admin/settings.php`, `assets/css/admin.css`, `assets/css/site.css`, alle 8 Sprachdateien).

## [1.90.6] – 2026-12-25

### Behoben

- **Eingeloggter Sidebar-Baum (`.tree-row.menu-item`):** Der Reset für `.menu-item` gilt nur noch außerhalb von `.tree-row`, und `.site-sidebar .tree-title a` erbt wieder die Zeilenfarbe, sodass Aktiv- und Hover-Farben wie im ausgeloggten Modus stimmen (`assets/css/site.css`).
- **Ausrichtung im ausgeloggten Sidebar-Baum:** `.menu-toggle-placeholder` erhält dieselbe Breite (`1.4em`) wie `.menu-toggle`, damit Punkte mit und ohne Untermenü bündig stehen (`assets/css/site.css`).
- **Menü-Beschriftungen im eingeloggten Sidebar-Baum:** `render_page_tree()` nutzt im Modus `sidebar` jetzt die in `menus.json` gepflegten Beschriftungen und fällt nur ohne Beschriftung auf den Seitentitel zurück (`app/helpers.php`).

## [1.90.5] – 2026-12-25

### Behoben

- **Seitenleiste markiert nur noch die aktive/gehoverte Zeile statt ganzer Untermenüs:** `render_menu_tree()` (`app/helpers.php`) kapselt jede Sidebar-Zeile in `<div class="menu-row">`, und `assets/css/site.css` legt Hintergrund, Hover- und Aktiv-Farbe nur noch auf `.menu-row` statt auf das gesamte `<li>` inklusive `.menu-children`.

## [1.90.4] – 2026-12-25

### Geändert

- **Feste Farbwelt „Marjan“ an die finalen Einstellungen angeglichen:** `--bg-secondary`, `--bg-hover`, `--accent-color`, `--accent-hover`, `--border-color`, `--table-header-bg` und `--header-bg: transparent` für Hell- und Dunkel-Modus exakt übernommen (`assets/css/palettes.css`).

## [1.90.3] – 2026-12-25

### Behoben

- **Seitenleiste erbt `--header-bg` als Rückfallwert:** Bei aktivem Schalter `header_nav_sidebar` und leerem `header_nav_bg` nutzt `.site-sidebar` jetzt `var(--header-nav-bg, var(--header-bg, transparent))` statt `--bg-secondary` (`assets/css/site.css`, `assets/css/background.css`).

## [1.90.2] – 2026-12-25

### Behoben

- **Seitenleiste bei fehlendem `header_nav_bg`:** `body.custom-palette.has-header-nav-sidebar .site-sidebar` fällt jetzt auf `var(--bg-secondary, transparent)` zurück statt direkt auf `transparent` (`assets/css/site.css`, `assets/css/background.css`), damit die gesetzte Sekundärfarbe auch im Dunkel-Modus sichtbar bleibt.
- **Admin-Karten & Klappboxen in `--bg-secondary`:** `body.hat-hintergrund.admin-body .card` wird nicht mehr auf `transparent` zurückgesetzt (`assets/css/background.css`), und `.files-upload` sowie `.backup-upload` (inkl. Markdown-Import/-Export, Sitemap- und Weiterleitungs-Block) nutzen jetzt `var(--bg-secondary, #fff)` (`assets/css/admin.css`).

## [1.90.1] – 2026-12-25

### Geändert

- **Hintergrundbild-Karten folgen dem Modus-Umschalter:** Die vier Karten in `.settings-bg-box` (Seiten- und Header-Hintergrundbild für Hell/Dunkel) tragen jetzt `data-bg-mode="light|dark"` und werden vom **Hell | Dunkel | Beide**-Umschalter mitgefiltert (`themes/default/admin/settings.php`, `assets/css/admin.css`).

## [1.90.0] – 2026-12-25

### Hinzugefügt

- **Modus-Umschalter (`Hell | Dunkel | Beide`) in „Eigene Farben“:** In der Kopfzeile der Live-Vorschau schaltet ein kompakter Button-Block zwischen Hell, Dunkel und beiden Modi um (`themes/default/admin/settings.php`, `assets/css/admin.css`, `custom_mode_both` in allen 8 `lang/*.php`). Startet automatisch passend zum aktuellen Admin-Modus; das ausgeblendete Feldset bleibt im Formular, sodass beim Speichern nichts verloren geht. Die Live-Vorschau zieht mit und wird in Einzelansicht einspaltig.

## [1.89.1] – 2026-12-25

### Hinzugefügt

- **„Oben anheften“-Schalter für die Farb-Live-Vorschau:** Über der `.custom-preview-grid` in **Einstellungen → Farben** lässt sich die Live-Vorschau jetzt per Schalter beim Scrollen oben fixieren (`localStorage`: `ww_custom_preview_sticky`, Standard aus). Der Abstand nach oben passt sich automatisch an die fixierte Speichern-Leiste an, damit sich nichts überlappt (`themes/default/admin/settings.php`, `assets/css/admin.css`).

## [1.89.0] – 2026-12-25

### Hinzugefügt

- **Sichtbare Vererbung in „Eigene Farben“:** Geerbte Farbfelder zeigen direkt unter dem Namen ihre Vorlage samt Farbwert (`↳ <Vorlage> · #rrggbb`). Pro Modus (Hell/Dunkel) steht oben eine kurze Zusammenfassung, wie viele Felder noch geerbt werden (`themes/default/admin/settings.php`, `assets/css/admin.css`, alle 8 `lang/*.php`).
- **Header-Kontrastprüfung in der Live-Vorschau:** `updatePreviews()` prüft neben Text, Link und Button jetzt auch `header_text`, `header_link`, `header_link_hover` und `header_link_active` – inklusive echter Alpha-Einrechnung (`compositeOver()`) für durchscheinende Flächen (`header_bg`, `header_nav_bg`, `bg_hover`, `bg_active`). Werte unter 4,5:1 erscheinen zusätzlich als Warnzeile direkt unter der Vorschau.

### Geändert

- **Durchscheinender Header unabhängig von `bg_secondary`:** Die feste Farbwelt **Marjan** nutzt jetzt leicht durchscheinende `--header-bg`-Werte (`rgba(255, 255, 255, 0.72)` / `rgba(17, 17, 20, 0.72)`, `assets/css/palettes.css`), während `--bg-secondary` und alle übrigen Flächen deckend bleiben. Zudem erhält `.site-header.sticky.is-scrolled` jetzt auch ohne Seiten-Hintergrundbild eine weiche Frost-Unschärfe (`assets/css/site.css`), und die Frost-Schicht in `assets/css/background.css` wurde von `78%` auf `60%` aufgehellt.

## [1.88.0] – 2026-12-25

### Hinzugefügt

- **Neue feste Farbwelt „Marjan“:** Weiß, kräftiges Rot und neutrales Schwarz/Grau für Hell- und Dunkel-Modus (`assets/css/palettes.css`, `app/helpers.php`, alle 8 `lang/*.php`), mit expliziten `--link-color`- und `--header-*`-Variablen und durchgehendem Kontrast ≥ 5,0:1 (WCAG AA).

## [1.87.6] – 2026-12-25

### Behoben

- **Punkt-Textur (`texture_dots`) auf gefärbter Seitenleiste sichtbar:** `background:` durch `background-color:` ersetzt (`body.custom-palette.has-header-nav-sidebar .site-sidebar` in `assets/css/site.css` und `assets/css/background.css`), damit die `radial-gradient`-Textur nicht mehr vom Shorthand überschrieben wird.

### Geändert

- **Außenrahmen zurück auf `.site-shell`:** Rahmenaufteilung aus 1.87.3–1.87.5 zurückgesetzt (`assets/css/site.css`); `border-radius: inherit;` auf `.site-header.sticky::before` (1.87.2) bleibt erhalten.

## [1.87.5] – 2026-12-25

### Behoben

- **Rahmenstummel beim gescrollten Header endgültig beseitigt:** Der Außenrahmen liegt nicht mehr auf `.site-shell`, sondern sauber auf `.site-shell > .site-header` (`border-top-*-radius: 12px`, beim Scrollen ab `721px` rundum `12px` mit weichem Schatten), `.site-shell > .site-layout` (links/rechts) und `.site-shell > .site-footer` (links/rechts/unten, `border-bottom-*-radius: 12px`) (`assets/css/site.css`). Auf schmalen Bildschirmen (`≤ 720px`) entfallen Außenrahmen und Radien wie bisher. Keine Template-Änderungen nötig.

## [1.87.4] – 2026-12-25

### Geändert

- **Schwebender, abgerundeter Header beim Scrollen:** Ab `721px` erhält `.site-shell > .site-header.sticky.is-scrolled` rundum `border-radius: 12px`, `margin: 0 -1px`, einen umlaufenden Rahmen (`1px solid var(--border-color)`) und einen weichen Schatten (`assets/css/site.css`), sodass er ohne weißes Eck-Dreieck sauber über der Seitenlinie von `.site-shell` schwebt.

## [1.87.3] – 2026-12-25

### Geändert

- **Bündige obere Ecken beim gescrollten Header:** `.site-shell > .site-header.sticky.is-scrolled` setzt `border-top-left-radius: 0; border-top-right-radius: 0;` (`assets/css/site.css`), damit der fixierte Kopf beim Scrollen ohne weißes Eck-Dreieck bündig am Rahmen von `.site-shell` anliegt (ganz oben bleibt er weiterhin `11px` abgerundet; `::before`/`::after` erben per `border-radius: inherit;`).

## [1.87.2] – 2026-12-25

### Behoben

- **Runde obere Ecken beim gescrollten Header:** `border-radius: inherit;` an `body.hat-hintergrund .site-header.sticky::before` ergänzt (`assets/css/background.css`), damit die Frost-Schicht beim Scrollen (`is-scrolled`) die abgerundeten oberen Ecken von `.site-header` (`11px` am Desktop, `0` mobil) nicht mehr eckig übermalt.

## [1.87.1] – 2026-12-24

### Geändert

- **Header-Untermenüs (`.menu-children`):** Nutzen jetzt ebenfalls `--header-link`, `--header-link-hover` und `--header-link-active` sowie `--header-nav-bg` (mit Fallback auf `--bg-hover`) als Dropdown-Hintergrund (`assets/css/site.css`), damit Linkfarben und Hintergrund auch in aufgeklappten Untermenüs zusammenpassen.

## [1.87.0] – 2026-12-24

### Hinzugefügt

- **Header-Menü-Farben optional für die Seitenleiste (`header_nav_sidebar`):** Neuer Schalter **„Header-Menü-Farben auch für Seitenleiste“** (Standard: aus) in den eigenen Farb-Einstellungen (`themes/default/admin/settings.php`, `app/storage.php`, `app/demo.php`, `app/router.php`, `app/helpers.php`, alle 8 `lang/*.php`). Wenn aktiv, setzt `palette_body_class()` die Klasse `has-header-nav-sidebar`, und `.site-sidebar` (inkl. mobilem Drawer ≤ 720 px und Hintergrundbild-Modus) übernimmt `--header-nav-bg`, `--header-link`, `--header-link-hover` und `--header-link-active`; Aufklapp-Pfeil (`.menu-toggle`) und Greif-Icon (`.menu-grip`) erben `color: inherit` (`assets/css/site.css`, `assets/css/background.css`).

## [1.86.0] – 2026-12-24

### Hinzugefügt

- **Header-Menü-Hintergrund (`header_nav_bg`):** Neues Farbfeld mit Deckkraft-Regler & „Transparent“ in der Gruppe **Header** der eigenen Farbwelt (`app/helpers.php`, `assets/css/site.css`, alle 8 `lang/*.php`). Wenn gesetzt (und nicht `transparent`), erscheint `.site-nav.header-nav .menu-list` als enge Kapsel mit runden Ecken (`border-radius: 10px`) und Innenabstand (`--header-nav-pad: .25rem .35rem`); Untermenüs (`.menu-children .menu-list`) und die Seitenleiste bleiben unverändert.

## [1.85.1] – 2026-12-24

### Behoben

- **Header-Menü-Farben (`--header-link`, `--header-link-hover`, `--header-link-active`):** Direkt auf `.site-nav.header-nav .menu-item`, `.menu-item:hover`, `.menu-item.active` und `.menu-title:hover` gebunden, damit die höhere Spezifität in `assets/css/site.css` die eigenen Farben nicht mehr überschreibt; Untermenüs (`.menu-children`) bleiben weiter lesbar bei `--text-secondary` / `--accent-color`.

### Geändert

- **Header-Hintergrundbild getrennt für Hell & Dunkel:** Aufgeteilt in `header_bg_light` / `header_bg_light_opacity` und `header_bg_dark` / `header_bg_dark_opacity` (`app/helpers.php`, `app/storage.php`, `app/demo.php`, `app/upload_usage.php`, `app/router.php`, `themes/default/admin/settings.php`, `assets/css/admin.css`), dargestellt als symmetrisches 2×2-Raster neben den Seiten-Hintergrundbildern. Bestehende Werte aus `header_bg_image` / `header_bg_opacity` dienen als Rückfallwert beim Lesen.

## [1.85.0] – 2026-12-24

### Hinzugefügt

- **Header in der eigenen Farbwelt & eigenes Header-Hintergrundbild:**
  - Neue 6. Gruppe **Header** in `custom_color_groups()` mit fünf Feldern: `header_bg` (`--header-bg`, mit Deckkraft-Regler & „Transparent“), `header_text` (`--header-text`), `header_link` (`--header-link`), `header_link_hover` (`--header-link-hover`) und `header_link_active` (`--header-link-active`). Alle Felder erben automatisch von der Vorlage, solange sie leer sind (`app/helpers.php`, `assets/css/site.css`, `assets/css/background.css`).
  - Neue Karte **Header-Hintergrundbild** unter **Einstellungen → Farben / Hintergrund** (`header_bg_image`, `header_bg_opacity` 0–100 %), über `header_bg_image_css()` in `themes/default/site/head_meta.php` automatisch in allen vier Site-Themes aktiv; im Demo-Export (`app/demo.php`) und im Löschschutz (`app/upload_usage.php`) berücksichtigt.
  - 8 neue Sprachschlüssel (`custom_group_header`, `custom_color_header_*`, `header_bg_card`, `header_bg_hint`) in allen 8 Sprachen.

## [1.84.0] – 2026-12-24

### Behoben / Hinzugefügt

- **Hinweis- & Aufklapp-Blöcke im TinyMCE-Editor komfortabel verlassen und löschen:** Steht eine `.ww-note` oder `details.ww-collapse` am Ende des Inhalts, fügt der Editor automatisch eine leere Zielzeile (`data-ww-filler="1"`) darunter ein und entfernt sie leer beim Speichern wieder (`Preprocess`). Leere Blöcke lassen sich mit `Backspace`/`Entf` komplett entfernen, und beim Klick in einen Block erscheint eine kleine Kontext-Leiste mit Papierkorb-Knopf („Block entfernen“, auch im `wwhint`-Menü verfügbar; `assets/js/admin-editor.js`).

## [1.83.3] – 2026-12-24

### Behoben

- **Tabellenbreite & Rahmen im Frontend korrigiert:** `display: block` auf `.page-content table` entfernt (gilt nur noch unter `720 px` für horizontales Scrollen), damit `width: 100%`, `<colgroup>` und `border-collapse` wie im TinyMCE-Editor greifen. Dazu sauberer Außenrahmen in `--border-color` (überschreibt `border="1"`) und Umbruch langer Zeichenketten in `th`/`td` (`assets/css/site.css`).

## [1.83.2] – 2026-12-24

### Behoben

- **Tabellenstil im Frontend an Editor & Farbwelt angeglichen:** `.page-content table`, `th` und `td` nutzen in allen vier Site-Themes jetzt `border-collapse: collapse`, Rahmen aus `--border-color`, Innenabstand `.4rem .6rem` und `--table-header-bg` (mit Fallback auf `--bg-hover`) für Tabellenköpfe – identisch zum TinyMCE-Editor (`assets/css/site.css`).

## [1.83.1] – 2026-12-24

### Behoben

- **Abstand der Status-Blase erhöht:** Die Status-Blase nach dem Klick auf ☀️/🌙 oder 🎨 erscheint jetzt 20 px tiefer (`rect.bottom + 30` statt `+ 10`), damit der Mauszeiger sie nicht verdeckt (`assets/js/theme-bubble.js`, `assets/css/site.css`).

## [1.83.0] – 2026-12-24

### Hinzugefügt

- **Aufsteigende Status-Blase beim Farb-/Modus-Wechsel im Frontend:** Nach einem Klick auf ☀️/🌙 oder 🎨 erscheint direkt unter dem Icon kurz eine sanfte Status-Blase mit Akzent-Farbpunkt und dem Namen der aktiven Farbwelt bzw. des neuen Modus (z. B. `🌙 Dunkel · Nord` oder `🎨 Nord`). Über `sessionStorage` ohne zusätzliche Server-Last, blockiert keine Klicks (`pointer-events: none`), respektiert `prefers-reduced-motion` und funktioniert automatisch in allen vier Site-Themes und allen 8 Sprachen (`assets/js/theme-bubble.js`, `assets/css/site.css`, `themes/default/site/head_meta.php`).

## [1.82.2] – 2026-12-24

### Behoben

- **Breite Bildschirme in `/admin/settings` (> 1251 px):** `.custom-colors` bleibt jetzt immer auf voller Breite (`flex: 1 1 100%`) unter den Auswahlfeldern für Farbwelt und Standard-Modus, statt ab 1252 px rechts daneben gequetscht zu werden. Zudem wurde die `max-width: 70rem`-Begrenzung bei `.settings-appearance-grid`, `.settings-bg-grid` und `.settings-bg-hint` entfernt, damit alle Karten auf breiten Monitoren bündig zur Aktionsleiste und zur eigenen Farbwelt stehen (`assets/css/admin.css`).

## [1.82.1] – 2026-12-24

### Geändert

- **Sprachfilter in der fixierbaren Aktionsleiste (`/admin/menus`):** Die `.tree-toolbar` sitzt jetzt direkt neben „Speichern“ in der anheftbaren Leiste `.page-form-actions` (`themes/default/admin/menus.php`, `assets/css/admin.css`); `assets/js/page-tree.js` findet `[data-tree-lang-filter]` dabei auch außerhalb des Baum-Containers.

## [1.82.0] – 2026-12-24

### Geändert

- **Menü-Verwaltung als kompakte Matrix-Tabelle (`/admin/menus`):** Die drei getrennten Tabellen für Header, Sidebar und Footer wurden zu einer einzigen Matrix-Tabelle zusammengeführt (jede veröffentlichte Seite nur noch einmal, mit zentrierten Spalten für Header, Sidebar, Footer und einem gemeinsamen Label-Feld `menu_label[<slug>]`). Dazu gibt es ein Suchfeld, den Schalter „Nur zugewiesene“ (im Browser unter `ww_menus_only_assigned` gemerkt) sowie Live-Zähler je Bereich; der Sprachfilter im Seitenbaum wirkt weiterhin mit (`themes/default/admin/menus.php`, `assets/css/admin.css`, `app/router.php`). Drei neue Sprachschlüssel (`menus_search`, `menus_only_assigned`, `menus_no_matches`) in allen 8 Sprachen.

## [1.81.0] – 2026-12-24

### Hinzugefügt

- **Anheftbare Aktions- und Filterleiste auf `/admin/pages`:** `.pages-actions` und `.pages-tools` liegen gemeinsam in `.pages-sticky-bar` (`data-page-actions`, `data-actions-storage="ww_pages_actions_sticky"`) und lassen sich über **einen** Schalter („Oben anheften“) oben fixieren oder lösen – identisch zum Muster in `/admin/pages/new`, `/admin/menus` und `/admin/settings` (`themes/default/admin/pages.php`, `assets/css/admin.css`).

## [1.80.5] – 2026-12-24

### Behoben

- **Eigene Farbe bleibt bei 0 % Deckkraft / „Transparent“ erhalten:** `syncInputsFromBase()` überschreibt keine transparent geschalteten Felder mehr, und sowohl der Deckkraft-Regler als auch die „Transparent“-Checkbox merken sich die zuletzt gewählte Farbe in `dataset.lastHex`, sodass sie beim Zurückstellen auf > 0 % sofort wiederhergestellt wird (`themes/default/admin/settings.php`).

## [1.80.4] – 2026-12-24

### Geändert

- **Reihenfolge in „Flächen & Rahmen“:** „Grundfarbe (Basis)“ (`bg_base`) steht jetzt vor „Hintergrund“ (`bg_primary`) in `custom_color_keys()` und `custom_color_groups()` (`app/helpers.php`), passend zur Schichtenfolge von unten nach oben.

## [1.80.3] – 2026-12-24

### Behoben

- **Einheitliche Rahmenfarbe bei Farbfeld-Karten:** Die Akzent-Umrandung für `.custom-color-item.is-override` entfernt; alle Rahmen der einzelnen Farbfelder richten sich jetzt ausschließlich nach `--border-color` samt deren Deckkraft (`assets/css/admin.css`).

## [1.80.2] – 2026-12-24

### Geändert

- **Rahmen um einzelne Farbfelder:** Jedes `.custom-color-item` in der eigenen Farbwelt erhält einen dezenten Rahmen, Innenabstand und eine leicht abgesetzte Kartenfläche; überschriebene Felder (`.is-override`) sind zusätzlich dezent im Akzentton umrandet (`assets/css/admin.css`).

## [1.80.1] – 2026-12-24

### Behoben

- **„Transparent“-Checkbox bei nicht-transparenten Farbfeldern entfernt:** `text_primary`, `text_secondary`, `text_muted`, `on_accent`, `link_color` und `bg_base` (alle Felder ohne Deckkraft-Regler) zeigen keine Transparent-Checkbox mehr; ein gleich breiter, unsichtbarer Platzhalter hält das Raster unverändert ausgerichtet (`themes/default/admin/settings.php`, `assets/css/admin.css`). Beim Speichern wird `transparent` für diese Felder ebenfalls ignoriert (`app/router.php`).

## [1.80.0] – 2026-12-24

### Hinzugefügt

- **Eigene Farbwelt ausgebaut (`/admin/settings` → „Farben / Hintergrund“):**
  - Farb-Felder je Modus in fünf Gruppen gegliedert (*Flächen & Rahmen*, *Text*, *Akzent & Links*, *Zustände*, *Code, Tabellen & Zitate*) via `custom_color_groups()` in `app/helpers.php`.
  - **Hex-Eingabefeld** neben jedem Farbwähler (copy/paste-freundlich, 3- und 6-stelliges Hex, live synchronisiert).
  - **Einzel-Reset (`↺`)** je Farbfeld (über `custom_light_override`/`custom_dark_override` in `app/router.php`), sodass zurückgesetzte Farben wieder echt von der gewählten Vorlage erben.
  - **Live-Vorschaukarten für Hell und Dunkel nebeneinander** mit WCAG-Kontrastprüfung (Text/Fläche, Link/Fläche, Button-Text/Akzent) direkt im Editor.
  - **JSON-Export und -Import** für eigene Farbwelten (inkl. Vorlage und Textur-Stärke, validiert im Browser).
  - **Neue Farbfelder `--bg-base` und `--link-color`:** Links nutzen `var(--link-color, var(--accent-color, #b8860b))` in `assets/css/site.css`, `assets/css/editor.css` und `assets/css/admin.css` (wirkt auf alle vier Site-Themes und den Admin, bestehende Welten bleiben unverändert).
  - **Textur-Stärke-Regler (`texture_strength`, 25–300 %, Standard 100 %):** skaliert `--textur-kopf` und `--textur-inhalt` über `--textur-staerke` in `assets/css/palettes.css` für alle Farbwelten live.

### Geändert

- **`--success-color` in allen 9 festen Farbwelten ergänzt:** Nord, Wacholder, Sol, Flexoki, Vanille, Wüste und Dämmerung (jeweils hell & dunkel) definieren jetzt eine eigene, harmonische Erfolgsfarbe in `assets/css/palettes.css` statt auf Pergament zurückzufallen.

## [1.79.15] – 2026-12-23

### Geändert

- **Demo `wikiwise-demo-marjan.zip` aktualisiert:** Neuer Exportstand (Version 1.79.14) mit überarbeiteten Seiteninhalten (`home`, `home-en`, `cms-readme`, `cms-readme-en`, `readme-features`, `readme-features-en`) und aktiviertem Punktraster (`texture_dots`); weiterhin 18 Seiten (DE/EN), 11 Uploads, keine Benutzerkonten. Import in isolierter Testinstallation geprüft.

## [1.79.14] – 2026-12-23

### Behoben

- **Hintergrundbild oben abgeschnitten:** `.sw-bg-bild` richtete das formatfüllende Bild (`background-size: cover`) mittig aus; bei einem 1653 × 1080 großen Bild auf 1920 × 1080 wurden dadurch oben und unten je rund 87 px abgeschnitten. Mit `background-position: center top` bleibt der obere Bildbereich vollständig sichtbar, beschnitten wird nur noch unten (`assets/css/background.css`).

## [1.79.13] – 2026-12-23

### Geändert

- **Menü-Verwaltung (`/admin/menus`):** Das Sprach-Label in der Baum-Toolbar ist jetzt fett (`<b>`), und der Sprachfilter (`#tree-lang-filter`) nutzt `width: auto` und ist damit nur noch so breit wie nötig statt über die volle Zeile (`themes/default/admin/menus.php`, `assets/css/tree.css`).

## [1.79.12] – 2026-12-23

### Geändert

- **Versionen einer Seite (`/admin/pages/revisions`):** Der Knopf zurück in den Editor heißt jetzt „Zurück zur Bearbeitung“ statt „Seite bearbeiten“; neuer Sprachschlüssel `back_to_edit` in allen 8 Sprachen (`themes/default/admin/revisions.php`, `lang/*.php`).

## [1.79.11] – 2026-12-23

### Hinzugefügt

- **Schlagwort-Seite (`/admin/tags`):** Neuer Knopf „Zurück zu Seiten“ führt direkt zurück zu `/admin/pages` (`themes/default/admin/tags.php`, nutzt den vorhandenen Sprachschlüssel `back_to_pages`).

## [1.79.10] – 2026-12-23

### Geändert

- **Dateimanager (`/admin/files`):** In beiden Tabs (Dateien und Galerien) steht über dem Suchfeld nicht mehr zusätzlich der Text „Dateien suchen …“ – der Platzhalter genügt. Die Barrierefreiheit bleibt über `aria-label` erhalten (`themes/default/admin/files.php`).

## [1.79.9] – 2026-12-23

### Behoben

- **Wiederherstellen-Bestätigung (`/admin/backups`):** Bei geöffneter Wiederherstellen-Box war der „Löschen“-Link derselben Zeile (Summary des geschlossenen Lösch-Details) weiterhin sichtbar. Das Skript setzt jetzt `.has-open-confirm` an `.backup-actions`, und die CSS-Regel `.backup-actions.has-open-confirm .backup-confirm:not([open]) > summary.link-btn { display: none; }` blendet ihn aus, solange eine Bestätigung offen ist (`themes/default/admin/backup.php`, `assets/css/admin.css`).

## [1.79.8] – 2026-12-23

### Geändert

- **Wiederherstellen-Bestätigung (`/admin/backups`):** Im geöffneten Zustand wird auch hier das obere Summary ausgeblendet; sichtbar bleiben Hinweis, „Jetzt wiederherstellen“ und „Abbrechen“ (allgemeine Regel `.backup-confirm[open] > summary` in `assets/css/admin.css`).

## [1.79.7] – 2026-12-23

### Geändert

- **Server-Block im Dashboard:** Bei „Speicher & Zeit“ stehen die beiden Code-Boxen (`memory_limit`, `max_execution_time`) nun mit Abstand nebeneinander; bei „Webserver“ liegen Software, Protokoll und Trennpunkt gemeinsam in einer Code-Box (übernommene Anpassung aus der lokalen Installation).
- **Backup-Liste (`/admin/backups`):** Auch die Wiederherstellen-Bestätigung zeigt jetzt „Abbrechen“ und lässt sich damit schließen (`themes/default/admin/backup.php`, nutzt die vorhandene Aktion `[data-backup-confirm-cancel]` und den Sprachschlüssel `cancel`).

## [1.79.6] – 2026-12-23

### Behoben

- **Upload-Limits im Dashboard:** Die dritte Zeile „max … MB (… Files)“ steht jetzt wie die beiden anderen in `<code>` und hat damit denselben hellen Hintergrund (`themes/default/admin/dashboard.php`).

## [1.79.5] – 2026-12-23

### Geändert

- **Dateimanager (`/admin/files`):** Der überflüssige Knopf „Dateien hochladen“ (`data-files-upload-submit`) ist entfernt; der Upload startet weiterhin automatisch beim Auswählen oder Ablegen von Dateien (`themes/default/admin/files.php`).
- **Server-Block im Dashboard:** Die drei Angaben unter „Upload-Limits“ (`upload_max_filesize`, `post_max_size`, maximale Größe/Dateizahl) stehen jetzt untereinander (`.server-info-line` in `assets/css/admin.css`, `themes/default/admin/dashboard.php`).

## [1.79.4] – 2026-12-23

### Geändert

- **Galerie-Upload in `/admin/files?tab=gallery`:** Die Upload-Fläche nutzt jetzt dieselbe Dropzone-Optik wie der Dateien-Tab (`.files-upload-row`/`.files-dropzone` mit Icon, Haupt- und Nebentext), inklusive Hover- und Drag-&-Drop-Rückmeldung (`.files-dropzone.is-over` in `assets/css/admin.css`, Markup in `themes/default/admin/files.php`). Die automatische Verkleinerung und der direkte Upload bleiben unverändert.

## [1.79.3] – 2026-12-23

### Geändert

- **Backup-Liste (`/admin/backups`):** Die geöffnete Lösch-Bestätigung zeigt jetzt zusätzlich „Abbrechen“ und lässt sich damit wieder schließen. Beim Öffnen einer Bestätigung (Löschen oder Wiederherstellen) schließen sich alle anderen offenen `details.backup-confirm` automatisch (`themes/default/admin/backup.php`, Stile `.backup-confirm-actions` in `assets/css/admin.css`, Sprachschlüssel `cancel`).

## [1.79.2] – 2026-12-23

### Geändert

- **Backup-Liste (`/admin/backups`):** Beim Öffnen der Lösch-Bestätigung (`details.backup-confirm`) wird das Summary „Löschen“ ausgeblendet, sodass nur noch der Knopf „Endgültig löschen“ erscheint (Regel in `assets/css/admin.css`).

## [1.79.1] – 2026-12-23

### Behoben

- **Besucherstatistik zählte eigene Aufrufe mehrfach:** Ohne Anmeldung im Frontend wurde bisher jeder einzelne Seitenaufruf gezählt, sodass eigene Klicks, Neuladen und lokale Rundgänge die Zahlen schnell auf Hunderte trieben. Jetzt merkt sich `stats_record_view()` in `app/stats.php` in der bestehenden PHP-Session, dass schon gezählt wurde, und zählt **höchstens einen Aufruf pro Browser-Sitzung** – weiterhin ohne eigenes Statistik-Cookie, ohne IP-Adressen und ohne externe Dienste. Angemeldete Nutzer bleiben komplett außen vor. Hinweis- und Zählertexte in allen 8 Sprachen sowie Doku angepasst.

## [1.79.0] – 2026-12-23

### Hinzugefügt

- **Demo `wikiwise-demo-marjan`:** Fünftes mitgeliefertes Demo-Archiv in `demos/` mit eigenem Inhalt im Theme `default` (18 Seiten auf Deutsch und Englisch, Galerie, Audio- und Video-Vorschau, eigene Farbwelt, Slogan „Normal ist langweilig...“). Doku in `demos/README.md` sowie `README.md`/`README.en.md` und `README_features.md`/`README_features.en.md` ergänzt.

## [1.78.0] – 2026-12-22

### Hinzugefügt

- **Werkzeugleiste: „Beim ersten Besuch geöffnet“:** Neuer Schalter an erster Stelle der Karte „Werkzeugleiste im Kopf (Frontend)“ unter Einstellungen → Darstellung (`nav_tools_auto_open`, Standard an). Er legt fest, ob die Werkzeugleiste am Desktop bei leerem Browser-Speicher offen oder zugeklappt startet (der Griff bleibt sichtbar); das Phone startet wie bei der Seitenleiste weiterhin eingeklappt. Umgesetzt im frühen Kopf-Skript und am Griff aller vier Site-Themes (`themes/*/site/layout.php`), in `assets/js/nav-right.js` (Standard beim Fensterbreiten-Wechsel), in `app/storage.php`/`app/router.php` sowie mit zwei neuen Sprachschlüsseln in allen 8 Sprachen.

## [1.77.3] – 2026-12-22

### Behoben

- **Seitenleisten-Zustand für Admins im Frontend:** Der beim angemeldeten Admin angezeigte Seitenbaum war am Desktop bei jedem Laden fest aufgeklappt und überging die gespeicherte Wahl (`ww-sidebar-collapsed`). Jetzt gilt auch dort der gespeicherte Zustand (Standard bleibt offen); das frühe Kopf-Skript und die Breakpoint-Behandlung in allen vier Site-Themes (`themes/*/site/layout.php`) verzichten auf das erzwungene Aufklappen, und der nicht mehr definierte `hasTree`-Zweig entfällt.

## [1.77.2] – 2026-12-22

### Behoben

- **Hintergrundfarbe mit Deckkraft in „Eigene Farben“:** Bei 0 % Bild-Deckkraft deckte der Schleier das Bild komplett mit einer deckenden Schleierfarbe ab; die eingestellte Deckkraft der Hintergrundfarbe (z. B. 2 % statt 70 %) war dadurch nicht sichtbar. Die Bild-Deckkraft (`bg_light_opacity`/`bg_dark_opacity`) liegt jetzt direkt als `opacity` am `.sw-bg-bild` (Schleier-Element entfällt in allen vier Site-Themes, Admin und `assets/css/background.css`); die Seitenfläche legt `--bg-primary` als Verlauf über die deckende Farbe der Vorlage `--bg-base` (in `assets/css/palettes.css` je Welt und Modus, `assets/css/site.css`, `assets/css/admin.css`). Die `--bg-veil`-Ausgabe aus 1.77.1 entfällt wieder; die Regler-Vorschau in `themes/default/admin/settings.php` setzt die Deckkraft direkt am Bild.

## [1.77.1] – 2026-12-22

### Behoben

- **Deckkraft-Regler des Hintergrundbilds in „Eigene Farben“:** Der Schleier über dem Hintergrundbild nutzt jetzt eine eigene, immer deckende Farbe `--bg-veil` (in `assets/css/palettes.css` je Farbwelt und Modus angelegt, `.sw-bg-schleier` in `assets/css/background.css`). Bisher zog er `var(--bg-primary)` – war der eigene Hintergrund halbtransparent (z. B. `rgba(…, 0.07)`) oder transparent, blieb der Schleier selbst bei 100 % nahezu unsichtbar, sodass der Regler für `bg_light_opacity`/`bg_dark_opacity` scheinbar wirkungslos war. `palette_css_vars()` in `app/helpers.php` übernimmt für `--bg-veil` den Farbton von `bg_primary` ohne Alpha (bei `transparent` greift die Farbe der Vorlage); die Farb-Vorschau in `themes/default/admin/settings.php` pflegt `--bg-veil` beim Ändern von Farbe, Deckkraft und Transparent-Kästchen mit.

## [1.77.0] – 2026-12-22

### Neu

- **Deckkraft-Regler für eigene Farben:** Unter Einstellungen → Farben / Hintergrund → Eigene Farben haben Flächen-, Rahmen-, Akzent-, Zustands- und Code/Tabellen/Zitatlinien-Felder jetzt einen Regler von 0–100 % (Anzeige daneben). 100 % speichert weiterhin `#rrggbb`, Zwischenwerte werden als `rgba(r, g, b, a)` gespeichert und als CSS-Variable ausgegeben, 0 % entspricht dem Transparent-Kästchen (beide bleiben synchron); eine neue Farbwahl übernimmt die eingestellte Deckkraft. Textfarben (`text_primary`, `text_secondary`, `text_muted`, `on_accent`) bleiben bewusst ohne Regler und voll deckend. Neue Helfer `custom_color_alpha_keys()`, `custom_color_split()`, `custom_color_with_alpha()` in `app/helpers.php`; vier neue Sprachschlüssel `custom_alpha_label`/`custom_alpha_opaque`/`custom_alpha_transparent`/`custom_alpha_hint` in allen 8 Sprachen.

## [1.76.0] – 2026-12-22

### Neu

- **Fixierbare Aktionsleiste in Einstellungen und Menüs:** `/admin/settings` und `/admin/menus` haben jetzt oben dieselbe Aktionsleiste wie der Seiten-Editor – mit **Speichern** und dem Schalter **Oben anheften**, der die Leiste beim Scrollen oben fixiert (Zustand je Seite im Browser gespeichert, `localStorage`-Schlüssel `ww_settings_actions_sticky`/`ww_menus_actions_sticky`). Die bisherigen Speichern-Knöpfe unten entfallen; in Menüs hängt der obere Knopf per `form="menus-form"` am Menü-Formular.

### Geändert

- **Bildnachweis-Plugin:** Die Beispiel-Einträge in `plugins/bildnachweis/plugin.php` durch eigene Bildangaben ersetzt; die Lizenz-Links passend zugeordnet (Pexels License für das Pexels-Bild, Craiyon Terms of Use für das Craiyon-Bild).

## [1.75.0] – 2026-12-22

### Neu

- **Eigene Farben: transparent je Feld:** Unter Einstellungen → Farben / Hintergrund hat jedes Farbfeld der eigenen Farben (Hell und Dunkel) ein kleines Kästchen, das die Farbe auf `transparent` setzt – mit Tooltip statt sichtbarer Beschriftung und einem Hinweis im Absatz über der Liste. `transparent` wird in `settings.json` gespeichert (Router prüft zusätzlich das Kästchen) und als CSS-Variable ausgegeben (z. B. `--border-color: transparent`); das Farbfeld wird währenddessen ausgegraut, eine Farbwahl hebt das Kästchen wieder auf. „Aus Welt übernehmen“ und „Zurücksetzen“ setzen die Kästchen zurück. Zwei neue Sprachschlüssel `custom_transparent_toggle`/`custom_transparent_hint` in allen 8 Sprachen.

## [1.74.2] – 2026-12-22

### Behoben

- **Kontaktformular zentriert:** `.ww-contact-form` nutzt jetzt `margin: 1.25rem auto 0`, damit das Formular in der breiteren Textspalte mittig steht statt links anliegend.

## [1.74.1] – 2026-12-22

### Geändert

- **Plugin `hello` heißt in der Liste jetzt „Powered by“:** Anzeigename in `plugins/hello/plugin.json` geändert; Ordner und Einstellungs-Schlüssel `hello` bleiben unverändert, damit der vorhandene Schalter unter Einstellungen → Plugins erhalten bleibt.

## [1.74.0] – 2026-12-22

### Neu

- **Bildnachweis – mehrere Urheber je Bild:** Im Plugin `bildnachweis` kann `author` jetzt neben einem einzelnen Namen auch eine Liste von Namen aufnehmen (z. B. `'author' => ['Max Beispiel', 'Anna Muster']`); angezeigt werden sie im Fenster mit Komma getrennt. Mehrere Bilder sind weiterhin einfach weitere Einträge in `credits` – jetzt mit einem zweiten Beispiel-Eintrag (zwei Urheber) in `plugins/bildnachweis/plugin.php`. Außerdem die Schriftgröße des Footer-Links auf `0.8rem` angepasst.

## [1.73.0] – 2026-12-22

### Neu

- **Plugin `bildnachweis`:** Mitgeliefertes Plugin, das ganz unten im Footer (unter der Copyright-/Hello-Zeile) den Link „Bildnachweise“ anzeigt. Ein Klick öffnet ein barrierefreies Dialogfenster mit einer Liste der Bilder samt Urheber, Quelle, Lizenz und Änderungshinweisen; Quelle und Lizenz werden als Links dargestellt, wenn eine Adresse eingetragen ist. Die Angaben stehen direkt in `plugins/bildnachweis/plugin.php` (mit Beispiel-Eintrag zum Ersetzen); alternativ lässt sich dort über `external_url` ein einfacher externer Link statt des Fensters setzen, über `label` ein eigener Linktext. Oberflächentexte in allen acht Sprachen, `plugin.json` mehrsprachig, abschaltbar unter Einstellungen → Plugins.
- **Neuer Footer-Hook `site_footer_after`:** Wird in allen vier Site-Themes nach der Copyright-Zeile im Footer ausgelöst (im Theme `minimal` unterhalb des Footer-Rasters) und erlaubt Plugins eigene Footer-Zusätze. Dokumentiert in `plugins/README.md` und `README_features.md`/`.en.md`.

## [1.72.0] – 2026-12-22

### Neu

- **Einstellbare Gesamtbreite des Frontends (`site_width`):** Einstellungen → Darstellung hat ein neues Zahlenfeld „Gesamtbreite (px)“ direkt über den Breiten für Seitenleiste und Textspalte (320–3000 px, Standard 1500 px). Der Wert kann nie unter die Textspaltenbreite fallen; serverseitig wird auf `max(page_width, …)` begrenzt, die Oberfläche zieht das Eingabefeld automatisch mit. Alle vier Site-Themes legen Header, Inhalt und Footer in einen gemeinsamen Rahmen (`<div class="site-shell">`, CSS-Variable `--site-width`) mit 1-px-Rand und abgerundeten Ecken; auf Fenstern bis 720 px und im Druck entfällt der Rahmen. Die feste Seitenleiste richtet sich per Skript an der Rahmenkante aus (`--site-left`/`--site-right`, mit CSS-Fallback) – links in `default`, `docs` und `minimal`, rechts in `editorial`. Die Einstellung wird auch von Demo-Export/Import übernommen. Neue Sprachschlüssel `site_width`/`site_width_hint` in allen acht Sprachen.

## [1.71.2] – 2026-12-22

### Dokumentation

- **Deutsche und englische READMEs abgeglichen:** Beide Sprachfassungen von `README.md`/`README.en.md` und `README_features.md`/`README_features.en.md` beschreiben jetzt denselben Stand – sieben Einstellungs-Tabs inklusive Kontakt und Plugins (vorher fünf/sechs), acht installierte Sprachen (`de`, `en`, `ru`, `es`, `fr`, `ja`, `ko`, `zh-CN`) statt nur Deutsch/Englisch, TinyMCE mit lokalen Sprachpaketen für alle installierten Sprachen, Sprachumschalter und automatische Kontakt-Antworten in allen installierten Sprachen. Ergänzt: `page_content`-Filter im englischen README, alle vier README-Dateien samt `cms-readme-en`/`readme-features-en` im deutschen Demo-Abschnitt, `data/readme-cache/` in der Datentabelle der Funktionsdoku.

## [1.71.1] – 2026-12-22

### Behoben

- **README-Rückfall schreibt nicht mehr in den Installationsordner:** 1.71.0 legte von GitHub geholte README-Dateien im Installationsordner ab; dort gehörten sie danach dem Webserver-Benutzer (lokal `www-data`), sodass der Deploy-Benutzer sie nicht mehr ändern konnte. `demo_readme_source_html()` in `app/demo.php` legt die Kopie jetzt unter `data/readme-cache/` ab (`demo_readme_cache_dir()`, `demo_readme_cache_path()`, `demo_readme_cache_store()`), greift auf diese Kopie zurück, wenn GitHub nicht erreichbar ist, und lässt den Installationsordner unberührt. `demo_readme_sync()` meldet `cached`, `cache_failed` und `cache_fallback`; Handler und Doku angepasst, Sprachschlüssel `readme_sync_saved_cache`/`readme_sync_cache_failed` (ersetzen `readme_sync_saved_local`/`readme_sync_save_failed`) sowie `readme_sync_cache_fallback` in allen 8 Sprachen, `/data/readme-cache/` in `.gitignore`.

## [1.71.0] – 2026-12-22

### Neu

- **Fehlende README-Dateien werden im Installationsordner gespeichert:** `demo_readme_source_html()` in `app/demo.php` legt eine von GitHub geholte Datei (`README.md`, `README_features.md`, `README.en.md`, `README_features.en.md`) als Kopie in den Installationsordner, wenn sie dort fehlt und der Ordner beschreibbar ist (`$savedLocal`). `demo_readme_sync()` meldet das unter `saved` bzw. `save_failed`; `handle_admin_demo_readme_sync()` zeigt „Fehlende README-Dateien im Installationsordner gespeichert: …“ als Erfolg und bei fehlenden Schreibrechten einen Fehlerhinweis. Zwei neue Sprachschlüssel `readme_sync_saved_local`/`readme_sync_save_failed` in allen 8 Sprachen, Doku ergänzt.

## [1.70.4] – 2026-12-22

### Geändert

- **README-Abgleich meldet GitHub-Rückfall:** Fehlt eine README-Datei im Installationsordner und wird von GitHub geholt, vermerkt `demo_readme_sync()` sie unter `github`, der Handler zeigt dazu einen Hinweis („Nicht im Installationsordner gefunden – von GitHub geholt (Stand kann abweichen): …“) auch wenn der Seiteninhalt unverändert bleibt, und die Zustandszeile auf `/admin/backups` zeigt „Datei fehlt lokal – GitHub-Rückfall“ statt „aktuell“ (`local_exists` in `demo_readme_sync_status()`, Template `backup.php`). Zwei neue Sprachschlüssel `readme_sync_github_fallback`/`readme_sync_status_no_local` in allen 8 Sprachen, Doku ergänzt.

## [1.70.3] – 2026-12-22

### Behoben

- **README-Abgleich nimmt zuerst die lokalen Dateien:** `demo_readme_source_html()` in `app/demo.php` liest `README.md`, `README_features.md`, `README.en.md` und `README_features.en.md` aus dem Installationsordner (dort sind sie nach jedem Deploy aktuell) und fragt GitHub nur, wenn eine Datei dort fehlt. Vorher kam zuerst GitHub – bei nicht gepushten Commits war der Stand auf `main` älter und der Knopf **README-Seiten aktualisieren** ließ die Seiten scheinbar unverändert. Hinweistexte (`readme_sync_hint`) in allen 8 Sprachen und Doku angepasst.

## [1.70.2] – 2026-12-22

### Behoben

- **Menübäume verlieren keine Seiten mehr:** `render_menu_tree()` in `app/helpers.php` prüft am Wurzelaufruf über `menu_tree_normalize_parents()`, ob der Eltern-Slug im aktuellen Menü überhaupt vorkommt. Fehlt die Elternseite (z. B. falscher Slug `galerie-en` statt `gallery-en` wie bei den englischen Unterseiten `gallery-2-en`, `gallery-3-en`, `medienvorschau-en`) oder bilden Seiten einen Kreis, erscheinen sie als oberste Ebene, statt still aus dem Menü zu fallen – wie in der Admin-Seitenstruktur. Leere Elternangaben werden zu `null`.

## [1.70.1] – 2026-12-22

### Geändert

- Der Hinweis zu ausgeblendeten Seiten deaktivierter Sprachen auf `/admin/pages` sowie der Umschalter `?inactive=1` sind entfernt: Seiten in deaktivierten Sprachen erscheinen einfach nicht in der Liste und tauchen erst wieder auf, wenn die Sprache aktiviert wird. Die vier Sprachschlüssel `pages_inactive_*` und die Stile `.pages-inactive-hint` sind gelöscht (991 Schlüssel je Sprache), Doku angepasst.

## [1.70.0] – 2026-12-22

### Neu / Geändert

- **Sortierung auf `/admin/pages` bleibt für die Sitzung erhalten:** Das Sortier-Skript merkt Schlüssel und Richtung in `sessionStorage` (`ww_pages_sort`) und stellt sie beim Neuladen wieder her (inkl. ▲/▼-Marke und `aria-sort`). Die vorhandene Sprachfilter-Merkfunktion bleibt in `localStorage`.
- **Seiten deaktivierter Sprachen ausblenden:** `handle_admin_pages_list()` in `app/router.php` filtert die Liste auf `available_langs()`; Seiten in abgeschalteten Sprachen (z. B. die Kontakt-Systemseiten deaktivierter Sprachen) erscheinen nicht mehr. Über dem Tablett steht ein Hinweis mit Anzahl und Link **Anzeigen** (`/admin/pages?inactive=1`) bzw. **Ausblenden**; Sitemap-Berechnung nutzt weiterhin alle Seiten.
- 4 neue Sprachschlüssel `pages_inactive_hidden`, `pages_inactive_shown`, `pages_inactive_show`, `pages_inactive_hide` in allen 8 Sprachen (995 Schlüssel je Sprache), Styles `.pages-inactive-hint` in `assets/css/admin.css`, Doku in beiden Sprachen ergänzt.

## [1.69.0] – 2026-12-22

### Neu

- **Seitenliste (`/admin/pages`) zeigt mehr Zusammenhänge pro Zeile:**
  - **Unterseiten:** Bei Seiten mit `parent` steht unter dem Titel eine gedämpfte Zeile **↳ Elternseite** mit Link in den Editor der übergeordneten Seite (fehlt sie, wird der Slug ohne Link gezeigt). Elternseiten zeigen ein Abzeichen **▾ n Unterseiten** (direkte Unterseiten, gezählt über `parent`). Elternseite und Abzeichen fließen in die Suche ein.
  - **Spalte „Geändert“:** sortierbar über `data-updated` (ISO-Wert), Anzeige `d.m.Y H:i` in Ortszeit; ein Klick auf das Datum öffnet die Versionsliste der Seite (`/admin/pages/revisions?slug=…`), Tooltip „Versionen ansehen“.
  - **Übersetzungen:** kleine Flaggen der in `translations` eingetragenen Sprachen neben der Sprachflagge, Tooltip mit den Sprachnamen; auch durchsuchbar.
  - **Menü-Tooltip:** Die Ja/Nein-Zelle nennt im Tooltip, wo die Seite steht (Header, Sidebar, Footer).
- Leere Tabellenzeile auf `colspan="7"` erweitert, Stile `.page-subpages-badge`, `.page-parent-line`, `.page-lang-translations`, `.page-updated-link` in `assets/css/admin.css`, 6 neue Sprachschlüssel (`pages_updated`, `pages_subpage_of`, `pages_subpage_one`, `pages_subpages_count`, `pages_translations_title`, `pages_menu_in`) in allen 8 Sprachen (991 Schlüssel je Sprache), Doku in beiden Sprachen ergänzt.

## [1.68.2] – 2026-12-22

### Geändert

- Hinweistext auf `/admin/tags` (`tags_hint`) ausführlicher: Schlagworte werden beim Erstellen/Bearbeiten einer Seite hinzugefügt, die Seite ist für seitenübergreifende Operationen gedacht, Änderungen wirken sofort und Umbenennen auf ein vorhandenes Schlagwort führt zusammen. In allen 8 Sprachen angepasst.

## [1.68.1] – 2026-12-22

### Geändert

- Die Zeile **Versionen je Seite** steht jetzt direkt unter der Seitentabelle auf `/admin/pages` (vor den Aufklapp-Blöcken) statt über dem Sitemap-Block.

## [1.68.0] – 2026-12-21

### Neu

- **Versionen je Seite global einstellbar:** Unten auf `/admin/pages` (direkt über dem Sitemap-Block) steht eine kompakte Formularzeile mit Zahlenfeld und Speichern-Knopf (`/admin/pages/revisions-limit`, nur Admin). Die Einstellung `revisions_limit` in `settings.json` gilt für alle Seiten: Standard 20, Bereich 0–500, `0` schaltet das Speichern von Versionen ab. `revisions_limit()` in `app/revisions.php` liest sie (Filter `page_revisions_limit` bleibt), `revisions_record()` bricht bei 0 ab, `revisions_trim()` entfernt beim Verringern sofort alle überzähligen Fassungen (und leert bei 0 die Liste). Die Zeile zeigt außerdem die aktuelle Anzahl und Dateigröße (`revisions_usage()`).
- Fünf neue Sprachschlüssel `revisions_limit_*` in allen 8 Sprachen (986 Schlüssel je Sprache); `revisions_hint` nennt keine feste Zahl mehr.

## [1.67.0] – 2026-12-21

### Neu

- **Vorschau früherer Seitenversionen:** In `/admin/pages/revisions?slug=…` führt je Fassung ein Knopf **Vorschau** auf `/admin/pages/revisions/preview?slug=…&revision=…` (nur angemeldet, `noindex`, `no-store`, ohne Statistik). Die Fassung wird im normalen Seitenlayout gezeigt, mit eigenem Hinweis-Banner (Datum, Benutzer, Link zurück zur Versionsliste) in allen vier Site-Themes; der Bearbeiten-Link am Seitenende entfällt in der Vorschau. Die Tabelle ordnet **Vorschau** und **Wiederherstellen** nebeneinander an (`.revisions-actions`).
- 4 neue Sprachschlüssel `revisions_preview*` in allen 8 Sprachen (980 Schlüssel je Sprache).
- `style(background)`: auf schmalen Fenstern wird die Seitenleiste nur noch zu 45 % hinterlegt (vorher 90 %); die alte Zeile bleibt auskommentiert stehen.

## [1.66.0] – 2026-12-20

### Neu

- **Modus festgenagelt, wenn der Hell/Dunkel-Umschalter aus ist:** Neuer Helfer `dark_mode_locked()` in `app/helpers.php` – sobald `nav_mode_toggle` ausgeschaltet ist, gilt allein der Standard-Modus (1. Besuch) aus `settings.json`. `current_dark_mode()` übergeht dann alte Session- und Cookie-Werte; die Route `/theme/mode` setzt keinen Modus mehr, sondern verwirft die alten Merker und leitet nur weiter. Der Hell/Dunkel-Umschalter in der Admin-Sidebar wird ausgeblendet.
- **Keine automatische Dunkel-Schaltung des Browsers:** Bei gesperrtem Modus gibt `mode_color_scheme_meta()` ein `<meta name="color-scheme" content="only light|dark">` aus (Site-Kopf in `themes/default/site/head_meta.php`, Admin-Layout in `themes/default/admin/layout.php`), damit z. B. Chrome-Auto-Dark die Seite nicht eigenmächtig verdunkelt.
- Hinweistexte `nav_mode_toggle_hint` und `default_color_mode_hint` in allen 8 Sprachen sowie `README_features.md`/`README_features.en.md` angepasst.

## [1.65.0] – 2026-12-20

### Neu

- **Eingebaute Farbwelt „Nacht“:** reines Schwarz (`#000000`) im Dunkel-Modus mit warmem Goldton (`#f2b45a`), abgestimmten Flächen, Rahmen, Texten, Zuständen, Code-/Tabellenflächen und Texturwerten (`body.pal-nacht`/`body.dark-mode.pal-nacht` in `assets/css/palettes.css`); die helle Ausprägung ist ein helles Mondweiß mit demselben Goldton. Aufgenommen in `available_palettes()` (`app/helpers.php`) und mit `palette_nacht` in allen 8 Sprachen benannt.
- **„Eigene“ Farbwelt erweitert:** `custom_color_keys()` kennt jetzt 17 feste Farbvariablen statt 8 – zusätzlich Hover- und aktive Fläche, Sekundär- und gedämpften Text, Akzent- und Gefahr-Hover, Code-Fläche, Tabellenkopf und Zitatlinie. Damit passen auch Hover-Zustände, Zitate und die Seitenleiste samt Menü-Links (Hover, aktive Fläche, Textfarbe) zur eigenen Welt. Die Farbfelder stehen unter Einstellungen → Farben / Hintergrund als Raster; `palette_css_vars()` setzt die neuen Variablen inline, „Aus Welt übernehmen“ liest sie mit. Die Farbbezeichnungen kommen über `custom_color_*` aus den Sprachdateien (18 neue Schlüssel je Sprache, 976 Schlüssel gesamt).

## [1.64.1] – 2026-12-20

### Behoben

- **Aktualisierungsseite (`/admin/update`) lud nicht (HTTP 500):** `handle_admin_update()` in `app/router.php` übergab dem Admin-Layout kein `settings`, worauf `palette_body_class()` mit `null` abbrach. Die Seite übergibt jetzt `read_settings()` wie die übrigen Admin-Seiten.

## [1.64.0] – 2026-12-20

### Neu

- **Aktualisierung direkt aus dem CMS (`/admin/update`):** Admins sehen installierte und neueste stabile Version aus dem GitHub-Repository (`update_latest_tag()`/`update_install()` in `app/update.php`, eine Stunde zwischengespeichert in `data/update-check.json`) und können die neue Version mit einem Klick einspielen. Das GitHub-Archiv wird nur per HTTPS von GitHub geladen, im Arbeitsordner entpackt, auf Wurzelordner, Pfade und `WIKIWISE_VERSION` geprüft und dann über die Programmordner kopiert (`app/`, `assets/`, `demos/`, `lang/`, `plugins/`, `themes/` und die Wurzeldateien); `data/` und lokale Dateien wie `AGENTS.md` bleiben unangetastet. Vorher sichert `data/updates/code-v<alt>-<Datum>.zip` alle ersetzten Dateien; bei einem Fehler werden sie automatisch zurückgeholt. Neuer Menüpunkt **Aktualisierung** (🔄) in der Admin-Sidebar, Template `themes/default/admin/update.php`, 18 Sprachschlüssel `update_*` in allen 8 Sprachen; `update-check.json` ist von Sicherungen ausgenommen.

## [1.63.0] – 2026-12-20

### Geändert

- **Upload-Adressen relativ speichern:** Bilder, Galerie-Bilder, Audio und Video aus dem Editor werden beim Speichern einer Seite jetzt als `data/uploads/…` statt mit voller Domain (z. B. `https://cms.wikiwise.de/data/uploads/…`) in `pages.json` abgelegt (`content_upload_urls_relative()` in `app/helpers.php`, Aufruf in `handle_admin_page_save()`, beim Markdown-Import und im Editor-Formular). Ein Domain- oder Ordnerwechsel bricht die Verweise damit nicht mehr.
- **Darstellung löst Upload-Pfade zentral auf:** Ausgabe in allen Site-Themes (Seite, Kontakt, Fluss), Vorschau, Editor, Suche/SEO (`og:image`), Feed und Markdown-Export wandeln Upload-Adressen über `content_upload_urls_absolute()` in die aktuelle Installations-URL um. Das gilt auch für ältere absolute Adressen (etwa von einer früheren Domain) und `../data/uploads/…`, sofern die Datei unter `data/uploads/` vorhanden ist; fremde Adressen und reine Textnennungen bleiben unverändert.

## [1.62.6] – 2026-12-17

### Behoben

- **Backup-Download und Wiederherstellung wieder kompatibel:** Dateien im `data/`-Ordner, die nicht zur Datenstruktur gehören (z. B. eine Kopie `data/users.json_kopie`), wurden bisher ins Daten-Backup gepackt, von der Wiederherstellung aber als unsicher abgelehnt (`zip_unsafe`) – dadurch ließ sich ein frisch heruntergeladenes Backup nicht wieder einspielen. Der Download (`backup_create_data_zip()` in `app/backup.php`) übernimmt jetzt nur noch JSON-Dateien und zulässige Uploads nach denselben Regeln wie der Import, und die Wiederherstellung (`backup_prepare_zip()`) ignoriert unbekannte Dateien außerhalb von `uploads/`, sodass auch bereits heruntergeladene Backups wieder funktionieren.

### Geändert

- **Versionszeile in der Admin-Sidebar verlinkt:** `Version 1.62.6` in `themes/default/admin/layout.php` führt jetzt zum GitHub-Repository `https://github.com/heino17/WikiWise-CMS` (neuer Tab, `rel="noopener noreferrer"`, Hover/Fokus in `assets/css/admin.css`).

## [1.62.5] – 2026-12-16

### Dokumentation

- **Mitgelieferte Demo-Archive in der Doku:** `README.md`, `README.en.md`, `README_features.md` und `README_features.en.md` nennen jetzt die vier im Ordner `demos/` liegenden Demo-Archive (`wikiwise-demo-default.zip`, `-docs`, `-editorial`, `-minimal` – je eines pro Theme) samt Auswahlliste beim Installieren und unter Sicherung; `demos/README.md` beschreibt die vier Archive als mitgeliefert und nutzt `wikiwise-demo-default.zip` als Beispiel.

## [1.62.4] – 2026-12-16

### Behoben

- **Demo-Archive: Upload-Adressen beim Einspielen anpassen:** Bilder, Audio und Video stehen im Seiteninhalt mit voller Adresse (z. B. `http://localhost/cms-wikiwise/data/uploads/…`). Beim Import einer Demo werden solche absoluten Upload-Verweise jetzt auf die aktuelle Installation umgeschrieben, sofern die Datei im Archiv liegt (`demo_rewrite_upload_urls()` in `app/demo.php`, Aufruf in `backup_prepare_zip()` in `app/backup.php`). Damit bleiben Galerien und Mediendateien auch auf einer anderen Adresse oder in einem anderen Ordner funktionsfähig; fremde Adressen bleiben unangetastet.

## [1.62.3] – 2026-12-16

### Geändert

- **Icons in der Admin-Navigation:** Alle Einträge im `<nav>` der Admin-Sidebar bekommen ein Deko-Icon als `aria-hidden`-Span vor dem Text (`themes/default/admin/layout.php`, Zuordnung `$wwNavIcons`), Layout per Flex mit fester Icon-Breite (`.admin-nav-icon` in `assets/css/admin.css`), damit die Beschriftungen untereinander stehen. Die Textlabels bleiben unverändert.

## [1.62.2] – 2026-12-16

### Geändert

- **Sprachfilter auf `/admin/pages` merkt sich die Auswahl:** Der gewählte Eintrag im Dropdown „Nach Sprache filtern“ (`data-pages-lang-filter`) wird im Browser gespeichert (`localStorage`, Schlüssel `ww_pages_lang_filter`) und beim nächsten Öffnen der Seitenübersicht wiederhergestellt, sofern die Sprache noch in der Liste vorkommt (`themes/default/admin/pages.php`).

## [1.62.1] – 2026-12-16

### Behoben

- **Schraffur im fixierten Kopf:** Bei aktivem Hintergrundbild verdeckte die milchige Frost-Schicht (`::before`) über dem klebenden Kopf die Kopf-Schraffur, sobald dieser beim Scrollen fixiert war (`is-scrolled`). Die Frost-Schicht bekommt jetzt dieselbe Schraffur wie die Kopf-Fläche (`assets/css/background.css`), sodass die Schraffur auch im fixierten Kopf sichtbar bleibt.

## [1.62.0] – 2026-12-16

### Hinzugefügt

- **Extra-Schmankerl „welcome“:** Mitgeliefertes Plugin (`plugins/welcome/`) zeigt auf der Startseite der jeweiligen Sprache eine Begrüßungskarte. Besucher (nicht angemeldet) sehen eine Einladung zu WikiWise CMS mit GitHub-Link, ZIP-Download und Doku-Verweis, Admins eine Karte mit den ersten Schritten (Seite anlegen, Theme wählen, Demo verwalten, Plugins, Sicherheit), Redakteure eine kurze Aufgabenübersicht. Die Karte erscheint nicht in der Entwurfsvorschau und ist unter Einstellungen → Plugins abschaltbar; Stile `.ww-welcome*` in `assets/css/site.css`.

### Geändert

- **Filter `page_content`:** Die vier Site-Templates (`themes/*/site/page.php`) geben den Seiteninhalt jetzt über `apply_filters('page_content', $content, $page, ['preview' => …, 'settings' => …])` aus, sodass Plugins Inhalte ergänzen können.

## [1.61.0] – 2026-12-16

### Hinzugefügt

- **Favicon:** Mitgeliefertes `assets/favicon.ico` (16/32/48/64 px) und `assets/apple-touch-icon.png` mit dem Phönix-Emoji 🐦‍🔥, horizontal gespiegelt, sodass er nach rechts blickt. `favicon_links()` in `app/helpers.php` gibt die `<link>`-Verweise mit Installationspfad aus; eingebunden in `themes/default/site/head_meta.php` (gilt für alle vier Site-Themes, auch Vorschau und Offline-Ansicht) und in `themes/default/admin/layout.php`.

## [1.60.0] – 2026-12-16

### Hinzugefügt

- **Englische README-Seiten:** `README.en.md` und `README_features.en.md` übersetzen die deutsche Dokumentation vollständig. Der README-Abgleich (`demo_readme_sync_targets()` in `app/demo.php`) führt jetzt vier Ziele mit fester Sprache: `README.md` → `cms-readme` (Deutsch), `README_features.md` → `readme-features` (Deutsch), `README.en.md` → `cms-readme-en` (Englisch), `README_features.en.md` → `readme-features-en` (Englisch). Fehlende Seiten werden in der zum Ziel gehörenden Sprache angelegt, unabhängig von `default_lang`; vorhandene Seiten behalten Titel, Sprache, Status und Menü. `demo_readme_page_title()` berücksichtigt die Zielsprache.
- **Link-Umschreibung für beide Sprachen:** `demo_readme_rewrite_links()` kennt `README.en.md` → `cms-readme-en` und `README_features.en.md` → `readme-features-en` zusätzlich zu den deutschen Zielen; Links zwischen deutscher und englischer Fassung landen auf der passenden Seite, übrige `.md`-Dateien weiter auf GitHub. Statusanzeige und Hinweistext (`readme_sync_hint` in allen 8 Sprachen) nennen die vier Dateien und Seiten; Sprachschlüssel unverändert 940 je Sprache.
- **Dokumentation:** `README.md` und `README_features.md` verweisen auf die englische Fassung und beschreiben den Abgleich mit vier Zielen; Version 1.60.0.

## [1.59.0] – 2026-12-15

### Geändert

- **Links in den README-Seiten:** `demo_readme_rewrite_links()` in `app/demo.php` biegt beim README-Abgleich relative Links auf Markdown-Dateien um. Gibt es eine passende Seite (`README.md` → `cms-readme`, `README_features.md` → `readme-features` oder eine veröffentlichte Seite mit passendem Slug), zeigt der Link auf diese Seite samt Anker; übrige `.md`-Dateien wie `SECURITY.md`, `CHANGELOG.md` und `LICENSE.md` zeigen auf `https://github.com/heino17/WikiWise-CMS/blob/main/<datei>` (Filter `demo_readme_github_blob_base`). Anker, externe Links und andere Dateien (`assets/tinymce/license.txt`) bleiben unverändert.

### Behoben

- **Markdown-Links mit Anker:** `ww_markdown_safe_url()` in `app/markdown.php` lässt jetzt `#` in relativen Zielen zu. Vorher wurde `README_features.md#…` verworfen und blieb im konvertierten README als Rohtext stehen.

## [1.58.0] – 2026-12-15

### Hinzugefügt

- **README-Abgleich mit GitHub:** Der Knopf **README-Seiten aktualisieren** (`handle_admin_demo_readme_sync()` in `app/router.php`) holt `README.md` und `README_features.md` jetzt zuerst aus dem öffentlichen GitHub-Repo (`demo_readme_remote_base()`/`demo_readme_remote_text()` in `app/demo.php`, Standard `https://raw.githubusercontent.com/heino17/WikiWise-CMS/main/`, per Filter `demo_readme_github_base` änderbar; 8 s Timeout, 4 s Verbindungstimeout, 2-MB-Grenze, HTTPS). Ist GitHub nicht erreichbar oder liefert keine Datei, wird wie bisher die lokale Datei im Installationsordner genutzt. Der Abruf findet nur beim Klick statt, nicht beim Aufruf der Sicherungsseite.
- **Fehlende README-Seiten werden angelegt:** Existiert `cms-readme` oder `readme-features` nicht, legt `demo_readme_sync()` die Seite in der Standardsprache als veröffentlichte Seite an (Titel „CMS README“ bzw. „CMS README features“ über `readme_sync_page_title_*`, leerer Schlagwort-Satz, kein Menüeintrag, fortlaufende Reihenfolge, `parent: null`). Vorhandene Seiten behalten Titel, Slug, Sprache, Status, Schlagworte und Menü wie bisher; Versionen werden nur für geänderte bestehende Seiten gesichert. Die Flash-Meldung unterscheidet „aktualisiert“ und „angelegt“ (`readme_sync_ok_both`, `readme_sync_created`), der Status vor dem Klick zeigt „Seite fehlt – wird angelegt“. 4 neue Sprachschlüssel (`readme_sync_created`, `readme_sync_ok_both`, `readme_sync_page_title_cms`, `readme_sync_page_title_features`) und angepasste Texte `readme_sync_hint`/`readme_sync_status_no_page` in allen 8 Sprachen (940 eindeutige Schlüssel je Sprache); `README.md` und `README_features.md` aktualisiert.

## [1.57.0] – 2026-12-15

### Hinzugefügt

- **Demo-Export mit Namen, Vorschau und Upload-Filter:** Unter **Sicherung → Demo-Daten** ersetzt ein Formular den bisherigen Ein-Klick-Export (`themes/default/admin/backup.php`, `handle_admin_demo_export()` in `app/router.php`, `app/demo.php`). Das Feld **Demo-Name** ist mit `wikiwise-demo-<theme>` vorbelegt (abgeleitet vom aktiven Theme über `demo_export_default_name()`, bereinigt über `demo_export_sanitize_name()`) und wird Dateiname sowie `name` und `theme` in `demo.json`. Die Vorschau (`demo_export_preview()`) zeigt Theme, Seitenzahl, ausgelassene Systemseiten, Anzahl und Größe der Uploads sowie die fünf größten Dateien unter `data/uploads/` mit Markierung „nicht verwendet“. **Nur verwendete Dateien** ist standardmäßig angehakt: `demo_used_upload_keys()` wertet Seiteninhalte und Einstellungen (`site_logo`, `bg_light`, `bg_dark`) samt Galeriepfaden aus; ohne Häkchen bleiben alle Uploads im Archiv.
- **README-Abgleich:** Der Knopf **README-Seiten aktualisieren** auf der Sicherungsseite (`POST /admin/backups/readme-sync`, `handle_admin_demo_readme_sync()`, `demo_readme_sync()`/`demo_readme_sync_status()`) liest `README.md` und `README_features.md` aus dem Installationsordner, wandelt sie über den Markdown-Konverter und ersetzt den Inhalt von `cms-readme` und `readme-features`. Titel, Slug, Sprache, Status, Schlagworte und Menü bleiben unverändert; bei Änderungen wird die bisherige Fassung als Version gesichert. Daneben steht der Zustand je Datei („aktuell“, „Aktualisierung verfügbar“, „Datei/Seite fehlt“).
- **Demo-Auswahl mit Theme und Größe:** `demo_library_list()` liefert zusätzlich `theme`; `demo_choice_label()` zeigt „Name · Theme · Seiten · Größe“ in Installer, Dashboard und Sicherungsseite. Die Texte `demo_contents`/`demo_privacy` beschreiben den neuen Upload-Filter. 19 neue Sprachschlüssel (`demo_export_*`, `demo_choice_option_theme*`, `readme_sync_*`) in allen 8 Sprachen (936 eindeutige Schlüssel je Sprache). Stile `.backup-demo-*`/`.backup-readme-*` in `assets/css/admin.css`; `demos/README.md`, `README.md` und `README_features.md` aktualisiert.

## [1.56.0] – 2026-12-15

### Hinzugefügt

- **Löschschutz für eingebundene Dateien:** Neue Prüfung `app/upload_usage.php` (`upload_usage_map()`, `upload_is_used()`, `upload_usage_describe()`), die Seiteninhalte (`pages.json`) und die Einstellungen (`site_logo`, `bg_light`, `bg_dark`) auf `data/uploads/`-Referenzen auswertet – allgemeine Uploads und Galeriebilder unter `data/uploads/gallery/<ordner>/`. Eingebundene Dateien bekommen in `/admin/files` (beide Tabs) ein 🔒 mit Tooltip, der die Verwendung nennt (z. B. „Verwendet in: Startseite, Einstellungen (Logo)“). Der Papierkorb wird durch das Schloss ersetzt; das Löschen wird zusätzlich serverseitig in `handle_admin_files_delete()`/`handle_admin_files_gallery_delete()` sowie in `gallery_delete_image()` abgelehnt. Galerie-Ordner mit verwendeten Bildern lassen sich nicht löschen (`gallery_delete_folder()`, Knopf mit 🔒 statt Formular). 7 neue Sprachschlüssel `upload_inuse_*`/`upload_delete_*` in allen 8 Sprachen (917 eindeutige Schlüssel je Sprache).

## [1.55.1] – 2026-12-15

### Behoben

- **„Erneut prüfen“ unter Sicherheit:** Der Knopf lädt `/admin/security` jetzt wirklich neu, statt nur zum Anker `#integrity` zu springen. Der Link trägt einen eindeutigen `?recheck=…`-Parameter, dadurch holt der Browser die Seite frisch; die Uhrzeit der Integritätsprüfung zeigt jetzt Sekunden (`d.m.Y H:i:s`), sodass auch ein schneller Klick die Aktualisierung sichtbar macht (`themes/default/admin/security.php`, `themes/default/admin/backup.php`).

## [1.55.0] – 2026-12-15

### Hinzugefügt

- **Integritätsprüfung der JSON-Dateien:** Neues Modul `app/integrity.php` prüft alle `data/*.json` auf Lesbarkeit, leere Dateien und gültiges JSON (`integrity_scan()`, `integrity_copies()`, `integrity_reason_label()`). Beim Lesen einer leeren oder kaputten Datei legt `read_json()` in `app/storage.php` den bisherigen Inhalt bytegenau als `.kaputt`-Kopie unter `data/corrupt/` ab (gleicher Inhalt wird nicht doppelt gesichert, höchstens 20 Kopien je Datei, eigener `.htaccess`-Schutz), bevor ein späteres Speichern die Datei überschreiben kann. `data/corrupt/` ist in `.gitignore` und wird aus Daten-/Komplett-Backups, Snapshots und Demo-Exporten ausgeschlossen (`backup_create_data_zip()`).
- **Sichtbare Warnung im Admin:** Ist eine JSON-Datei beschädigt, zeigt das Admin-Layout auf allen Seiten außer Sicherheit und Sicherung einen roten Warnblock mit Dateiname, Größe, Änderungszeit und Ursache (`themes/default/admin/layout.php`, `.integrity-alert*` in `assets/css/admin.css`). Unter **Sicherheit → Datenintegrität** (`/admin/security`) gibt es den Prüfstatus, eine Tabelle der beschädigten Dateien, aufklappbare Listen aller geprüften Dateien und der `.kaputt`-Fassungen sowie „Erneut prüfen“; die **Sicherungsseite** (`/admin/backups`) zeigt oben einen kurzen Statusblock. Neue Stile `.integrity-*` in `assets/css/admin.css`. 22 neue Sprachschlüssel `integrity_*` in allen 8 Sprachen (910 eindeutige Schlüssel je Sprache).

## [1.54.0] – 2026-12-15

### Geändert

- **Hintergrundbild-Karten in den Einstellungen:** Der Block unter Einstellungen → Farben / Hintergrund ist jetzt in zwei Karten aufgeteilt (Hell zuerst, dann Dunkel) mit eigenem Symbol, Dateiname, Upload samt Vorschau und Deckkraft-Regler (`themes/default/admin/settings.php`, Stile `.settings-bg-*` in `assets/css/admin.css`). Auf dem Desktop stehen die Karten nebeneinander, unter 900 px untereinander. 2 neue Sprachschlüssel `bg_filename_label` und `bg_opacity_label` in allen 8 Sprachen; die alten vier `bg_light_file`/`bg_light_opacity`/`bg_dark_file`/`bg_dark_opacity` entfernt (888 eindeutige Schlüssel je Sprache).

## [1.53.0] – 2026-12-15

### Hinzugefügt

- **Plugin-Verwaltung unter Einstellungen → Plugins:** Neuer Tab in `themes/default/admin/settings.php` mit einer Schalter-Liste aller gefundenen Plugins (`plugins/*/plugin.php`), Name und Beschreibung aus optionaler `plugins/<name>/plugin.json` (auch mehrsprachig, ohne Datei Ordnername). Die Schalter werden in `settings.json` unter `plugins` gespeichert; fehlende Einträge gelten als an, ausgeschaltete Plugins werden beim Start nicht mehr geladen (`app/plugins.php`: `plugin_enabled()`, `plugin_catalog()`, `plugin_load_all()`, Aufruf aus `app/bootstrap.php`). Neue Stile `.settings-plugins-*` in `assets/css/admin.css`. 4 neue Sprachschlüssel `settings_tab_plugins`, `settings_plugins_legend`, `settings_plugins_hint`, `settings_plugins_empty` in allen 8 Sprachen (890 eindeutige Schlüssel je Sprache).

### Geändert

- **Beispiel-Plugin `hello`:** Footer-Zusatz heißt jetzt „Powered by OpenCode & Freecode“; Beschreibung in `plugins/hello/plugin.json` für alle 8 Sprachen ergänzt.

## [1.52.0] – 2026-12-15

### Hinzugefügt

- **Fenster „Feed abonnieren“:** Ein Klick auf den RSS-Knopf öffnet ein Dialogfenster (`themes/default/site/feed_dialog.php`, von allen vier Site-Layouts eingebunden, `assets/js/feed-dialog.js`, Stile `.feed-dialog*` in `assets/css/site.css`) mit RSS- und Atom-Adresse in der Sprache der Seite, je einem Kopieren-Knopf mit Rückmeldung „Kopiert!“ (inkl. Fallback ohne Clipboard-API) und einem kurzen Hinweis, wo die Adresse eingefügt wird. Schließen per ×, „Schließen“, Esc oder Klick auf den Hintergrund; ohne JavaScript bleibt der Knopf ein normaler Link auf `/feed.xml`. 10 neue Sprachschlüssel `feed_dialog_*` in allen 8 Sprachen (886 eindeutige Schlüssel je Sprache).

## [1.51.0] – 2026-12-15

### Hinzugefügt

- **RSS-Knopf einzeln schaltbar:** Unter Einstellungen → Darstellung → „Werkzeugleiste im Kopf“ gibt es den Schalter „RSS-Knopf“ (`feed_button`, Standard: an). Ausgeschaltet verschwindet nur der Knopf in der Werkzeugleiste; `/feed.xml`, `/atom.xml` und die `<link rel="alternate">`-Einträge im Seitenkopf bleiben erreichbar. Ist der Feed unter Extras aus, bleibt der Knopf unabhängig davon weg (`feed_button_enabled()` in `app/feed.php`, alle vier Site-Layouts). Zwei neue Sprachschlüssel `feed_button` und `feed_button_hint` in allen 8 Sprachen (876 eindeutige Schlüssel je Sprache).

## [1.50.0] – 2026-12-15

### Hinzugefügt

- **RSS-Knopf in der Werkzeugleiste:** Alle vier Site-Themes (`themes/default|docs|editorial|minimal/site/layout.php`) zeigen bei aktivem Feed einen Feed-Knopf mit dem Symbol und dem Titel „RSS-Feed abonnieren“. Er öffnet `/feed.xml` in der Sprache der gerade geöffneten Seite (`?lang=…` bei abweichender Sprache); ausgeschalteter Feed und Offline-Modus blenden ihn aus. Neuer Sprachschlüssel `feed_subscribe` in allen 8 Sprachen (874 eindeutige Schlüssel je Sprache), Stil `.feed-toggle` in `assets/css/site.css`.
- **Beschreibung im Seiten-Editor klappbar:** Der komplette Block `description-field-row` (Feld, Hinweis und SERP-Vorschau, `themes/default/admin/page_form.php`) ist jetzt ein `<details>` und standardmäßig geschlossen. Ein Klick auf „Meta-Beschreibung für Suchmaschinen“ öffnet ihn; bei gesetzter Beschreibung zeigt die Kopfzeile die Zeichenzahl als Marke. Aufklapp-Pfeil und Stile (`.description-details`, `.description-summary-badge`) in `assets/css/admin.css` (Pfeildrehung entfällt bei `prefers-reduced-motion`).

## [1.49.0] – 2026-12-15

### Hinzugefügt

- **RSS- und Atom-Feed:** `app/feed.php` erzeugt bei jedem Abruf `/feed.xml` (RSS 2.0) und `/atom.xml` (Atom 1.0) aus den veröffentlichten Seiten einer Sprache (Standardsprache, mit `?lang=xx` jede aktive Sprache; unbekannte Kürzel fallen auf die Standardsprache zurück). Neueste Änderung zuerst, höchstens 20 Einträge (Filter `feed_limit`), ohne Entwürfe, geplante Seiten und Systemseiten. Je Eintrag: Titel, kanonische Adresse, Beschreibung, Inhalt (relative Bild-/Link-Adressen absolut, `]]>`-sicher in CDATA), Schlagworte, Erstell-/Änderungsdatum.
- **Feed-Erkennung im Seitenkopf:** `themes/default/site/head_meta.php` verlinkt RSS und Atom passend zur Sprache der Seite (`<link rel="alternate" type="application/rss+xml|application/atom+xml">`), solange der Feed eingeschaltet ist.
- **Schalter:** Einstellungen → Extras (`feed_enabled`, Standard an); ausgeschaltet antworten beide Feed-Adressen mit 404 und der Kopf verlinkt sie nicht. Neue Sprachschlüssel `feed_enabled` und `feed_enabled_hint` in allen 8 Sprachen (873 eindeutige Schlüssel je Sprache).
- **Zwischenspeicher:** eine Stunde `Cache-Control`, `Last-Modified` und `304` über `If-Modified-Since`; im Offline-Modus bleiben die Feeds erreichbar, liefern aber leere Feeds.

## [1.48.0] – 2026-12-15

### Hinzugefügt

- **Versionen/Revisionen:** `app/revisions.php` + `data/revisions.json` – bei jedem Speichern wird die bisherige Seitenfassung abgelegt (je Seite die letzten 20, Filter `page_revisions_limit`; nur bei echten Änderungen, `updated` zählt nicht). Jede Fassung ist eine vollständige Kopie samt Zeit, Benutzer, Titel, Sprache und Status.
- **Versionen-Seite** `/admin/pages/revisions?slug=…` (`themes/default/admin/revisions.php`) mit Tabelle (Datum, Von, Titel, Sprache, Status) und Knopf **Wiederherstellen**; Box **Versionen** ganz unten im Seiten-Editor (`revisionsCount` aus `handle_admin_page_edit()`).
- **Wiederherstellen** (`/admin/pages/revisions/restore`): setzt Inhaltsfelder auf die gewählte Fassung, sichert vorher die aktuelle Fassung als eigene Version, behält bei Systemseiten die gesperrten Felder bei; Fassungen wandern beim Umbenennen mit (`revisions_move()`) und verschwinden mit der Seite (`revisions_forget()`).
- 13 neue Sprachschlüssel `revisions*` in allen 8 Sprachen (871 eindeutige Schlüssel je Sprache).

## [1.47.0] – 2026-12-15

### Hinzugefügt

- **SERP-Vorschau im Seiten-Editor:** Unter dem Beschreibungsfeld zeigt eine Karte Titel, Adresse und Beschreibung so, wie sie in der Google-Suche erscheinen. Sie zieht beim Tippen live nach (Titel, Slug, Sprache, Beschreibung, TinyMCE-Inhalt) – ohne eigene Beschreibung mit dem Textanfang, ohne Text mit dem Slogan. Dazu ein Zähler („Titel x/60 · Beschreibung y/155 Zeichen“); die Karte bleibt auch im dunklen Admin hell. Stile `.serp-preview*` in `assets/css/admin.css`.
- **JSON-LD (strukturierte Daten):** `themes/default/site/head_meta.php` gibt pro veröffentlichter Seite ein `<script type="application/ld+json">` aus – ein `@graph` aus `Organization` (Name, Adresse, Logo), `WebSite` (Name, Sprache, bei aktiver Suche mit `SearchAction`) und `WebPage` (Titel, Beschreibung, Adresse, Sprache, Datum, Bild, Schlagworte). Funktion `seo_json_ld()` in `app/seo.php`, nutzt dieselben Daten wie die Meta-Angaben, entschärft für `<script>` (`JSON_HEX_TAG`); Vorschau, Suche und 404 bekommen nichts.
- 4 neue Sprachschlüssel (`serp_preview_*`) in allen 8 Sprachen (858 eindeutige Schlüssel je Sprache).

### Geändert

- `seo_logo_url()` in `app/seo.php` bündelt die Logo-Adresse für `og:image` und JSON-LD.

## [1.46.0] – 2026-12-15

### Hinzugefügt

- **Besucherstatistik (cookiefrei):** Neue Seite `/admin/stats` (nur Admins, Link in der Admin-Sidebar) mit Kennzahlen (Heute, Gestern, letzte 7/30 Tage, Gesamt), Balkenverlauf der letzten 30 Tage und den zehn beliebtesten Seiten inklusive Aufrufe heute, 30-Tage-Summe und Anteilsbalken; „Statistik zurücksetzen“ mit Rückfrage. Dazu eine Dashboard-Karte mit den Aufrufen von heute und den letzten 30 Tagen.
- **Zählung ohne Cookies, IP-Adressen oder externe Dienste:** `app/stats.php` speichert nur Tageszahlen je Seite in `data/stats.json` (365 Tage Aufbewahrung, ältere Tage fallen automatisch heraus). Gezählt werden GET-Aufrufe veröffentlichter Seiten in `show_page()` (inkl. Kontaktseite); angemeldete Nutzer, Bots, leere Browser-Kennungen, POST-Anfragen, Vorschauen und Prefetch/Prerender bleiben draußen. Schreibfehler stören die Seitenausgabe nicht.
- **Schalter unter Einstellungen → Extras:** `stats_enabled` (Standard: an) schaltet die Zählung ab; vorhandene Werte bleiben erhalten, die Statistik-Seite zeigt einen Hinweis.
- 22 neue Sprachschlüssel (`stats`, `stats_hint`, `stats_*`) in allen 8 Sprachen (854 eindeutige Schlüssel je Sprache).

### Geändert

- `data/stats.json` ist als Laufzeitdatei in `WW_BACKUP_IGNORED_JSON` aufgenommen und damit aus Daten-Backups und Demo-Exporten ausgeschlossen.

## [1.45.1] – 2026-12-15

### Geändert

- **Einstellungen → Darstellung aufgeräumt:** Die Felder stehen jetzt in zwei Karten im Stil der Sprachliste („Seite & Seitenleiste“ mit Breiten, Theme, Sticky-Header, Seitentitel, Seitenleiste, Nach-oben-Knopf; „Werkzeugleiste im Kopf“ mit Suche, Hell/Dunkel, Farbwelt, Fluss und Schlagworten). Jede Karte ist eine Liste aus Schalter-Zeilen mit Trennlinie und Schalter rechts; auf Desktop stehen die Karten nebeneinander, unter 900 px untereinander. Neuer Sprachschlüssel `appearance_layout_legend` in allen 8 Sprachen (832 eindeutige Schlüssel je Sprache).

## [1.45.0] – 2026-12-15

### Hinzugefügt

- **Werkzeugleiste im Kopf abschaltbar (`/admin/settings` → Darstellung):** Vier neue Schalter – `nav_mode_toggle` (Hell/Dunkel), `nav_palette_toggle` (Farbwelt), `river_enabled` (Fluss) und `tags_enabled` (Schlagworte) – standardmäßig an, damit bestehende Installationen nichts verlieren. Ausgeblendete Umschalter verschwinden nur aus der Leiste (direkte `/theme/…`-Links wirken weiter); sind alle Werkzeuge aus, entfallen Panel und Ausklapp-Griff ganz (der Admin-Link bleibt). Neue Helfer `river_enabled()`, `frontend_tags_enabled()` und `tag_river_url()` in `app/helpers.php`, alle vier Site-Layouts angepasst.
- **„Fluss verlassen“ im Fluss:** Neuer Knopf im Fluss-Kopf (`themes/default/site/river.php`, `.river-leave` in `assets/css/site.css`), der zurück zur Seite führt, auf der das Schlagwort angeklickt wurde. Tag-Links auf Seiten, Kontaktseite und Suchtreffern geben dafür `from` mit (Seiten-Slug); ohne `from` geht es zur Startseite der aktuellen Sprache.
- **Schlagworte hängen am Fluss:** Ist der Fluss aus, sind Schlagworte im Frontend automatisch ausgeblendet und der Tags-Schalter unter Darstellung ist ausgegraut (behält seinen Wert). Ist nur `tags_enabled` aus, verschwinden Schlagwort-Links unter Seiten/Kontakt/Suchtreffern und der Tag-Filter im Fluss; `/admin/tags` und das Tag-Feld im Editor bleiben unverändert nutzbar. Ohne Fluss antwortet `/fluss` mit 404.
- 11 neue Sprachschlüssel (`nav_tools_legend`, `nav_mode_toggle*`, `nav_palette_toggle*`, `river_enabled*`, `tags_enabled*`, `river_leave*`) in allen 8 Sprachen (831 eindeutige Schlüssel je Sprache).

## [1.44.0] – 2026-12-15

### Geändert

- **Automatischer Datei-Upload in `/admin/files`:** Sobald im Datei-Dialog Dateien ausgewählt oder per Drag & Drop auf die Dropzone gezogen werden, schickt das Formular sie sofort selbst ab (`themes/default/admin/files.php`, `data-files-upload-form` inkl. Doppel-Absende-Schutz); der „Dateien hochladen“-Button bleibt als Fallback ohne JavaScript erhalten.

## [1.43.1] – 2026-12-15

### Geändert

- **Ursachenangabe zum Rotstich bei verkleinerten Bildern (1.25.3) korrigiert:** Nicht der WebP-Encoder von Firefox 153/Waterfox 153 verfälscht die Farben, sondern ein aktiver Canvas-Fingerprint-Schutz wie **Canvas Defender** verändert die Canvas-Pixel vor dem Export (fester Rauschwert je Kanal, beim Umweg über `toBlob` doppelt angewendet). Der Kommentar in `assets/js/gallery-editor.js` nennt jetzt diesen Grund; die Schutzprüfung `webpIsSafe()` selbst bleibt unverändert sinnvoll.

## [1.43.0] – 2026-12-15

### Hinzugefügt

- **Hinweiszeile unter den Tabs in `/admin/files`:** Jeweils ein kurzer Satz mit dem passenden TinyMCE-Werkzeugleisten-Symbol (`.files-tab-hint` in `assets/css/admin.css`) verweist auf die Verwendung im Editor – „Dateien“ auf den Bild-Knopf, „Galerien“ auf den Galerie-Knopf samt Ordnerauswahl. 2 neue Sprachschlüssel (`files_tinymce_hint`, `gallery_tinymce_hint`) in allen 8 Sprachen (820 eindeutige Schlüssel je Sprache).

## [1.42.0] – 2026-12-15

### Hinzugefügt

- **Galerie-Ordner umbenennen (`/admin/files?tab=gallery`):** Gewählte Galerie-Unterordner können jetzt direkt in der Ordner-Leiste umbenannt werden (`gallery_rename_folder()` in `app/gallery.php`, Route `/admin/files/gallery/folder-rename` in `app/router.php`). Bereits in Seiten eingebundene Bild-URLs (`data/uploads/gallery/<alt>/`) werden dabei automatisch in `data/pages.json` auf den neuen Ordnernamen angepasst; 4 neue Sprachschlüssel in allen 8 Sprachen (818 eindeutige Schlüssel je Sprache).

## [1.41.3] – 2026-12-15

### Hinzugefügt

- **Dateimanager-Vorschau (`/admin/files` & `/admin/files?tab=gallery`):** Im Vorschau-Modal (`#files-preview`) lassen sich alle aktuell sichtbaren Dateien/Bilder jetzt direkt über Vor-/Zurück-Pfeile (`‹`/`›`) sowie die Pfeiltasten `←`/`→` zyklisch durchblättern, inklusive Positionszähler (`n / gesamt`).

## [1.41.2] – 2026-12-14

### Geändert

- **Sitemap-Block auf `/admin/pages`:** Zeigt neben dem Datum jetzt auch die Uhrzeit (`d.m.Y H:i`) der jüngsten veröffentlichten Änderung an.

## [1.41.1] – 2026-12-14

### Geändert

- **Tier-Rätsel auf `/admin/login`:** `.auth-box .ww-puzzle` in `assets/css/puzzle.css` horizontal zentriert.

## [1.41.0] – 2026-12-14

### Hinzugefügt

- **Tier-Rätsel (3×3-Emoji-Bot-Schutz) für Login & Kontaktformular:**
  - Neues Modul `app/puzzle.php` mit serverseitiger Prüfung in der PHP-Session
    (Einmal-Token + genaue Index-Prüfung, Lösung landet niemals im HTML),
    eigenem Stylesheet (`assets/css/puzzle.css`), progressivem Skript
    (`assets/js/puzzle.js` mit Live-Zähler, Schüttel-Feedback und
    `/puzzle/refresh` ohne Seitenwechsel) und vollständigem No-JS-Fallback
    über echte Checkboxen.
  - **Zwei unabhängige Schalter unter `/admin/security`** (`/admin/security/puzzle`):
    *Tier-Rätsel beim Admin-Login anzeigen* (`login_puzzle`) und
    *Tier-Rätsel im Kontaktformular anzeigen* (`contact_puzzle`), beide
    standardmäßig aus und jederzeit einzeln schaltbar.
  - Eingebunden in `/admin/login` (`themes/default/admin/login.php`,
    `app/router.php`) sowie im Kontaktformular (`themes/default/site/contact.php`,
    `app/contact.php`).
  - 10 neue Sprachschlüssel in allen 8 Sprachen (jetzt 814 eindeutige Schlüssel
    je Sprache).

## [1.40.2] – 2026-12-14

### Geändert

- **Menü-Verwaltung (`/admin/menus`):** Kurzer Hinweistext (`menus_table_hint` in allen 8 Sprachen, jetzt 804 eindeutige Schlüssel je Sprache) direkt über den Tabellen **Header** / **Sidebar** / **Footer**, der klar erklärt, was die Tabellen steuern und dass Änderungen unten über „Speichern“ übernommen werden.

## [1.40.1] – 2026-12-14

### Hinzugefügt

- **Galerie-Upload direkt im Dateimanager (`/admin/files?tab=gallery`):**
  - Eigene Dropzone (`[data-gallery-manager-upload]`) im Tab „Galerien“, die
    dieselben Browser-Verkleinerungs- und WebP-Funktionen aus
    `assets/js/gallery-editor.js` nutzt (max. 1920 × 1080, Zielgröße ≤ 900 KB)
    und direkt in den gerade ausgewählten Galerie-Ordner hochlädt.
  - Hinweistexte `gallery_folder_empty` und `gallery_manager_hint` in allen
    8 Sprachdateien entsprechend angepasst.

## [1.40.0] – 2026-12-14

### Hinzugefügt

- **Galerie-Ordner (`data/uploads/gallery/`) & Galerie-Tab im Dateimanager:**
  - Neue Galerie-Uploads und verkleinerte `.webp`-Bilder landen jetzt sauber
    getrennt von allgemeinen Dateien unter `data/uploads/gallery/` (und
    beliebigen Unterordnern wie `data/uploads/gallery/sommerfest/`), inklusive
    Duplikat-Prüfung je Zielordner (`app/gallery.php`). Bestehende Galerien
    bleiben vollständig kompatibel.
  - **Galerie-Dialog im Seiten-Editor** (`themes/default/admin/editor_gallery.php`,
    `assets/js/gallery-editor.js`, `/admin/gallery/folder/create`):
    - Ordner-Auswahl (*Allgemein (`gallery/`)* sowie eigene Unterordner) +
      direktes Anlegen neuer Ordner im Dialog.
    - Die Bildauswahl zeigt ausschließlich den Inhalt des gewählten
      Galerie-Ordners (statt der allgemeinen Medienbibliothek) und aktualisiert
      sich sofort nach jedem Upload.
    - Neuer 1-Klick-Knopf **„Alle aus Ordner übernehmen“** sowie automatische
      Ordner-Erkennung beim Bearbeiten bestehender Galerien.
  - **Dateimanager (`/admin/files`):**
    - Neue Tab-Leiste **„Dateien“** / **„Galerien“** (`themes/default/admin/files.php`,
      `app/router.php`) mit Ordner-Auswahl, Ordner anlegen, Ordner samt Inhalt
      löschen, Bild-Vorschau und Einzelbild-Löschung.
  - **Demo-Export (`app/demo.php`):** Rekursives Einpacken von `data/uploads/`,
    damit Galerie-Unterordner in Demo-Archiven mitgesichert werden.
  - 20 neue Sprachschlüssel in allen 8 Sprachdateien (`de`, `en`, `ru`, `es`,
    `fr`, `ja`, `ko`, `zh-CN`; jetzt 803 eindeutige Schlüssel je Sprache).

## [1.39.1] – 2026-12-14

### Geändert

- **Farbwelt-Namen mehrsprachig (`available_palettes()`):**
  - Die 9 Namen der Farbpaletten (`palette_pergament` bis `palette_eigene`)
    werden jetzt zentral über `t()` aus den 8 Sprachdateien (`de`, `en`, `ru`,
    `es`, `fr`, `ja`, `ko`, `zh-CN`; jetzt 783 eindeutige Schlüssel je Sprache)
    geladen — damit erscheinen sie in `/admin/settings` (`<select name="palette">`
    und Vorlagen-Auswahl), in der Admin-Sidebar und im 🎨-Umschalter aller vier
    Site-Themes in der gewählten Sprache (`Nord`, `Sol` und `Flexoki` bleiben
    als internationale Eigennamen unverändert; interne IDs unverändert).

## [1.39.0] – 2026-12-14

### Hinzugefügt

- **Selbst gehostete CJK-Schriftarten (`Source Han Serif` VF, SIL OFL 1.1):**
  - Drei Variable-Font-Dateien (`SourceHanSerifJP-VF.otf.woff2`,
    `SourceHanSerifKR-VF.otf.woff2`, `SourceHanSerifCN-VF.otf.woff2`) unter
    `assets/fonts/` integriert (100 % offline, ohne externe Requests).
  - Neue zentrale `assets/css/fonts.css` bindet die Schriften über `:lang(ja)`,
    `:lang(ko)` und `:lang(zh-CN)` mit `font-display: swap` ein — Besucher in
    lateinischen/kyrillischen Sprachen laden 0 Bytes CJK-Fonts.
  - Eingebunden in allen vier Site-Themes (`default`, `docs`, `editorial`,
    `minimal`), im Admin-Layout sowie im TinyMCE-Editor (`contentCss` plus
    automatische Synchronisation der Seitensprache im Editor-Iframe in
    `assets/js/admin-editor.js`).
  - SIL-OFL-1.1-Hinweis für Adobe Source Han Serif in `LICENSE.md` ergänzt.

## [1.38.0] – 2026-12-14

### Hinzugefügt

- **Mehrsprachigkeit (Vereinfachtes Chinesisch `zh-CN`):**
  - Vollständige chinesische Sprachdatei `lang/zh-CN.php` (774 Schlüssel,
    0 Duplikate) für Admin-Oberfläche, Installer, Login, Editor, Galerie,
    Kontaktformular, Suche, Sicherheit, Sicherungen, Demo-Daten, Menüs,
    404-Seite und Übersetzungs-Übersicht.
  - Lokales TinyMCE-Sprachpaket `assets/tinymce/langs/zh_CN.js` (self-hosted,
    automatisch aktiv bei ausgewählter Admin-Sprache `zh-CN`).
  - Chinesische Metadaten (`🇨🇳 简体中文` / `zh-CN`), Kontaktseite
    (`/contact-zh`, „联系我们“) und `og:locale` (`zh_CN`).
  - Damit sind alle 8 Zielsprachen (`🇩🇪 DE`, `🇺🇸 US`, `🇷🇺 RU`, `🇪🇸 ES`,
    `🇫🇷 FR`, `🇯🇵 JP`, `🇰🇷 KR`, `🇨🇳 zh-CN`) vollständig enthalten.

## [1.37.1] – 2026-12-14

### Behoben

- **i18n-Aufräumen in allen 4 Themes (`default`, `docs`, `editorial`, `minimal`) & `app/helpers.php`:**
  - `Hell/Dunkel umschalten` in allen 4 Site-Layouts auf `t('switch_to_light')`/`t('switch_to_dark')` (inkl. `aria-label`) umgestellt.
  - Sidebar-Umschalter (`Seitenstruktur` / `Inhaltsverzeichnis` ein-/ausklappen) in PHP und JS aller 4 Site-Layouts auf `t('sidebar_tree_expand')`/`t('sidebar_tree_collapse')`/`t('sidebar_toc_expand')`/`t('sidebar_toc_collapse')` umgestellt.
  - `themes/default/site/404.php` (`not_found_message`, `back_to_home`), `themes/default/site/page.php` & `contact.php` (`edit_page`), `themes/default/admin/pages.php` (`page_delete_confirm`) und `app/helpers.php` (`tree_toggle_label`) auf `t(…)` umgestellt (774 eindeutige Schlüssel in DE/EN/RU/ES/FR/JA/KO).

## [1.37.0] – 2026-12-14

### Hinzugefügt

- **Mehrsprachigkeit (Koreanisch `ko`):**
  - Vollständige koreanische Sprachdatei `lang/ko.php` (767 Schlüssel, 0 Duplikate)
    für Admin-Oberfläche, Installer, Login, Editor, Galerie, Kontaktformular,
    Suche, Sicherheit, Sicherungen, Demo-Daten, Menüs und Übersetzungs-Übersicht.
  - Lokales TinyMCE-Sprachpaket `assets/tinymce/langs/ko_KR.js` (self-hosted,
    automatisch aktiv bei ausgewählter Admin-Sprache Koreanisch).
  - Koreanische Metadaten (`🇰🇷 한국어` / `KR`), Kontaktseite (`/contact-kr`,
    „문의하기“) und `og:locale` (`ko_KR`).

## [1.36.1] – 2026-12-14

### Behoben

- **Menüs (`themes/default/admin/menus.php`):** Letzte hart-codierte deutsche
  Texte (`Header`/`Sidebar`/`Footer` sowie die Tabellenköpfe `Seite`,
  `Aufnehmen` und `Label`) auf `t(…)` umgestellt (`menu_include` und
  `menu_label` in allen 6 Sprachdateien DE/EN/RU/ES/FR/JA ergänzt; 767
  eindeutige Schlüssel).

## [1.36.0] – 2026-12-14

### Hinzugefügt

- **Mehrsprachigkeit (Japanisch `ja`):**
  - Vollständige japanische Sprachdatei `lang/ja.php` (765 Schlüssel, 0 Duplikate)
    für Admin-Oberfläche, Installer, Login, Editor, Galerie, Kontaktformular,
    Suche, Sicherheit, Sicherungen, Demo-Daten und Übersetzungs-Übersicht.
  - Lokales TinyMCE-Sprachpaket `assets/tinymce/langs/ja.js` (self-hosted,
    automatisch aktiv bei ausgewählter Admin-Sprache Japanisch).
  - Japanische Metadaten (`🇯🇵 日本語` / `JP`), Kontaktseite (`/contact-jp`,
    „お問い合わせ“) und `og:locale` (`ja_JP`).

## [1.35.0] – 2026-12-14

### Hinzugefügt

- **Mehrsprachigkeit (Französisch `fr`):**
  - Vollständige französische Sprachdatei `lang/fr.php` (765 Schlüssel, 0 Duplikate)
    für Admin-Oberfläche, Installer, Login, Editor, Galerie, Kontaktformular,
    Suche, Sicherheit, Sicherungen, Demo-Daten und Übersetzungs-Übersicht.
  - Lokales TinyMCE-Sprachpaket `assets/tinymce/langs/fr_FR.js` (self-hosted,
    automatisch aktiv bei ausgewählter Admin-Sprache Französisch).
  - Französische Metadaten (`🇫🇷 Français` / `FR`), Kontaktseite (`/contact-fr`,
    „Contact“) und `og:locale` (`fr_FR`).

## [1.34.0] – 2026-12-14

### Hinzugefügt

- **Mehrsprachigkeit (Spanisch `es`):**
  - Vollständige spanische Sprachdatei `lang/es.php` (765 Schlüssel, 0 Duplikate)
    für Admin-Oberfläche, Installer, Login, Editor, Galerie, Kontaktformular,
    Suche, Sicherheit, Sicherungen, Demo-Daten und Übersetzungs-Übersicht.
  - Lokales TinyMCE-Sprachpaket `assets/tinymce/langs/es.js` (self-hosted,
    automatisch aktiv bei ausgewählter Admin-Sprache Spanisch).
  - Spanische Metadaten (`🇪🇸 Español` / `ES`), Kontaktseite (`/contacto`,
    „Contacto“) und `og:locale` (`es_ES`).

## [1.33.2] – 2026-12-14

### Behoben

- **Benutzer & Einstellungen (`themes/default/admin/users.php`, `settings.php`):**
  Letzte hart-codierte deutsche Texte auf `t(…)` umgestellt (`existing_users`,
  `user_delete_confirm`, übersetzte Rollen, `sidebar_width_hint`,
  `page_width_hint`, `palette_preview_hint`, `bg_image_section`,
  `bg_light_file`/`bg_light_opacity`, `bg_dark_file`/`bg_dark_opacity`,
  `bg_image_placeholder`, `bg_opacity_hint`; alle 765 Schlüssel in DE/EN/RU).

## [1.33.1] – 2026-12-14

### Behoben

- **Seiten-Editor (`themes/default/admin/page_form.php`):** Letzte hart-codierte
  deutsche Texte („Seite bearbeiten“, „Neue Seite“, „leer = aus Titel“,
  „Inhalt“, „In Menü anzeigen“, „Header“/„Sidebar“/„Footer“) auf `t(…)`
  umgestellt (`edit_page`, `slug_from_title` ergänzt).
- **Sprachdateien (`lang/de.php`, `lang/en.php`, `lang/ru.php`):** Doppelte
  Array-Schlüssel bereinigt und den Eingabe-Hinweis im Seiten-Editor als
  eigenen Schlüssel `tags_input_hint` von `tags_hint` (Schlagwort-Verwaltung)
  getrennt (je 753 eindeutige Schlüssel, 0 Duplikate).

## [1.33.0] – 2026-12-14

### Hinzugefügt

- **Russisch (`ru`):** Vollständige russische Oberfläche (`lang/ru.php`, 750
  Schlüssel), lokales TinyMCE-6-Sprachpaket (`assets/tinymce/langs/ru.js`),
  Kontaktseite unter `/kontakty` („Контакты“) und `og:locale` = `ru_RU`.
- **Kyrillisch-Transliteration in `slugify()`:** Russische Seitentitel werden
  automatisch sauber in lateinische URL-Slugs übertragen (z. B. „Контакты“ →
  `kontakty`, „О нас“ → `o-nas`).
- **Zentrale Sprach-Helfer (`app/helpers.php`):** Feste Sprach-Reihenfolge
  (`de`, `en`, `ru`, `es`, `fr`, `ja`, `ko`, `zh-CN`) sowie `lang_short()`,
  `lang_flag()` und `lang_name()` – nach außen wird bei Englisch überall
  konsistent `🇺🇸` / `US` angezeigt; dynamisches Laden lokaler
  TinyMCE-Sprachpakete in `themes/default/admin/page_form.php`.

## [1.32.3] – 2026-12-14

### Hinzugefügt

- **Lizenz (`LICENSE.md`):** MIT-Lizenzdatei samt Drittkomponenten-Hinweis für
  TinyMCE 6.8.5 (ebenfalls MIT) angelegt und in `README.md` verlinkt.

### Entfernt

- Überflüssige Test-Datei `i.html` aus dem Projektordner entfernt.

## [1.32.2] – 2026-12-14

### Geändert

- **Dokumentation (`README.md`):** Komplett auf den aktuellen Stand gebracht und
  mit UTF-8-Icons aufgelockert – inklusive aller Highlights (Zeitplan,
  Entwurfs-Vorschau, Hinweis-/Aufklapp-Blöcke, Redaktionsnotizen, fixierbare
  Editor-Leiste, Galerie-Wischen, Volltextsuche, Übersetzungs-Übersicht &
  Sprach-Fallback, SEO/Sitemap/robots.txt/301-Weiterleitungen, Sicherheits-Bereich,
  „Angemeldet bleiben“ & „Alle Geräte abmelden“, Barrierefreiheit) sowie
  korrigierter Tab-Anzahl (6) und Anker-Link (`#25-voraussetzungen--grenzen`).

## [1.32.1] – 2026-12-14

### Geändert

- **Seiten-Editor (`/admin/pages/edit`):** In der Aktionsleiste sitzt
  **Speichern** jetzt wieder ganz links vor **Speichern/schließen**
  (`.form-actions .save-close { order: -1; }` entfernt).

## [1.32.0] – 2026-12-14

### Neu

- **Seiten-Editor (`/admin/pages/edit`, `/admin/pages/new`):** Die
  Aktionsleiste (`.form-actions` mit *Speichern & Schließen*, *Speichern*,
  *Abbrechen*, *Duplizieren*) sitzt jetzt oben im Formular und bleibt beim
  Scrollen standardmäßig oben fixiert (`position: sticky`). Ganz rechts in der
  Leiste schaltet **„Oben anheften“** die Fixierung jederzeit ein oder aus
  (Zustand im Browser über `localStorage` gespeichert).

## [1.31.7] – 2026-12-14

### Geändert

- **Seiten-Übersicht (`/admin/pages`):** Die Blöcke **Markdown-Import** und
  **Markdown-Export** starten jetzt standardmäßig eingeklappt (ohne `open`) und
  merken sich ihren Aufklapp-Zustand im Browser (`localStorage` über
  `data-remember-details`).

## [1.31.6] – 2026-12-14

### Behoben

- **Übersetzungs-Übersicht (`/admin/translations`):** `.trans-row[hidden]` und
  `.trans-reset[hidden]` auf `display: none` gesetzt, weil `.trans-row { display: grid }`
  sonst das HTML-Attribut `hidden` überschrieb und die Filter („Nur
  unvollständige“, Sprach-Karten und Suche) Zeilen sichtbar ließen.

## [1.31.5] – 2026-12-14

### Geändert

- **Bildergalerie (Lightbox-Wischen):** Wischen, Pfeile und Pfeiltasten in der
  großen Ansicht (`assets/js/gallery.js`) nutzen jetzt einen weichen
  Zwei-Phasen-Übergang (`transitionTo()`): beim Ziehen folgt das Bild direkter
  (`0.85×`) mit leichtem Scale und Fade, beim Loslassen gleitet es mit Schwung
  aus dem Bild und das nächste Bild schwebt ohne Rückwärts-Sprung von der
  Gegenseite ein (`cubic-bezier(0.22, 1, 0.36, 1)`). `prefers-reduced-motion`
  schaltet weiterhin sofort um.

## [1.31.4] – 2026-12-14

### Behoben

- **Bildergalerie (Slideshow):** Zwischen den Folien wieder `gap: 2.5rem`
  eingefügt, damit der weiche Schlagschatten der Nachbarfolie nicht als dunkler
  Schleier hinter dem Weiter-/Zurück-Pfeil ins Sichtfeld hineinragt.

## [1.31.3] – 2026-12-14

### Geändert

- **Bildergalerie (Dark Mode):** Schlagschatten für Raster und Slideshow in
  `body.dark-mode .ww-gallery` dezenter und weicher abgestimmt (niedrigere
  Deckkraft, größerer Weichzeichner, dezentere helle Haarlinie).

## [1.31.2] – 2026-12-14

### Behoben

- **Bildergalerie (Slideshow-Schatten):** `.ww-gallery.is-enhanced` setzt jetzt
  `overflow: visible` (vorher blieb `overflow-x: auto` aus dem Fallback-Slider
  aktiv und schnitt den negativen Außenabstand von `.ww-gallery-track` links
  und rechts ab). Der Schatten-Platz (`padding: 12px 16px 18px`) wandert von
  der Spur direkt auf jede einzelne Folie (`.ww-gallery-item`), kombiniert mit
  `margin: 0 -16px` und `gap: 0` an `.ww-gallery-track` – so laufen die
  Schatten bei voller Bildbreite an allen vier Seiten frei aus.

## [1.31.1] – 2026-12-14

### Behoben

- **Übersetzungs-Übersicht (`/admin/translations`):** Der Sprung-Link zu den
  Sprach-Einstellungen zeigte auf `admin/settings#tab-languages` statt
  `admin/settings#languages`, wodurch in den Einstellungen zwar der Tab-Knopf
  fokussiert, aber das Panel „Allgemein“ angezeigt wurde. Der Link zeigt jetzt
  auf `#languages`, und das Tab-Skript in `themes/default/admin/settings.php`
  akzeptiert zusätzlich auch `#tab-…` und `#panel-…`.

## [1.31.0] – 2026-12-14

### Neu

- **Übersetzungs-Übersicht (`/admin/translations`).** Eigene Verwaltungsseite
  (erreichbar über den Knopf „Übersetzungen“ auf `/admin/pages`) für zwei bis
  acht oder mehr Sprachen: oben klickbare Sprach-Karten mit Fortschrittsbalken,
  darunter kompakte Badge-Zeilen je Seitengruppe (grün veröffentlicht,
  sandfarben Entwurf/Geplant, gestrichelt `+ XX` zum direkten Neuanlegen mit
  vorausgewählter Sprache und vorverknüpften Übersetzungen via
  `?lang=…&translate_from=…`), Filter „Nur unvollständige“ und Suche.
- **Sprach-Fallback im Frontend.** Optionaler Schalter **„Sprach-Fallback
  aktivieren“** unter Einstellungen → Sprachen (`lang_fallback` in
  `settings.json`). Fehlt eine Übersetzung, bleibt der Besucher beim
  Sprachwechsel auf dem Inhalt und sieht die Fassung der Standardsprache mit
  einem dezenten Hinweis-Balken, während Oberfläche und Menüs in der gewählten
  Sprache bleiben. Noch unübersetzte Seiten der Standardsprache tauchen im Menü
  mit einem dezenten Sprach-Kürzel (`DE`) als Fallback auf.

## [1.30.1] – 2026-12-14

### Geändert

- Im Seiten-Editor (`/admin/pages/edit`) trägt das Beschreibungsfeld jetzt das
  eindeutige Label **„Meta-Beschreibung für Suchmaschinen“** (EN: „Meta
  description for search engines“) statt nur „Beschreibung“.

## [1.30.0] – 2026-12-14

### Neu

- **Interne Notiz pro Seite.** Im Seiten-Editor (`/admin/pages/edit`) liegt
  zwischen dem Veröffentlichungs-Zeitplan und dem Vorschau-Link ein zweizeiliges
  Feld **„Interne Notiz“** (`note` in `pages.json`, bis 1000 Zeichen). Es ist
  ausschließlich im Admin sichtbar und erscheint nirgends auf der öffentlichen
  Website.

## [1.29.2] – 2026-12-14

### Geändert

- Im Anmeldeprotokoll (`/admin/security`) heißt das grüne Ergebnis jetzt
  **„Login erfolgreich“** (EN: „Login successful“) statt „Angemeldet“, damit es
  nicht mit einem aktuell aktiven Sitzungsstatus verwechselt wird.

## [1.29.1] – 2026-12-14

### Behoben

- **„Alle Geräte abmelden“ beendet jetzt auch laufende Browser-Sitzungen sofort.**
  Bisher löschte der Knopf unter `/admin/security` nur `data/remember.json`,
  sodass bereits offene PHP-Sessions in anderen Browsern weiterliefen. Über
  eine zentrale Sitzungs-Kennung (`session_epoch` in `settings.json`, geprüft
  durch `auth_check_session_validity()` und `require_auth()`) sowie einen
  Passwort-Fingerabdruck in der Session fliegen nun alle offenen Sitzungen
  (inklusive der aktuellen) sofort heraus; der Knopf ist auch bei 0 gemerkten
  Geräten nutzbar.

## [1.29.0] – 2026-12-14

### Neu

- **„Angemeldet bleiben“ im Login.** Optionale Checkbox unter `/admin/login`
  (standardmäßig abgewählt), umgesetzt per Split-Token (Selector + Validator)
  in `data/remember.json` mit SHA-256-Hash, `HttpOnly`/`SameSite=Lax`-Cookie
  (`wwcms_remember`, `Secure` bei HTTPS, begrenzt auf den Installationsordner)
  und automatischer Token-Rotation bei Wiederanmeldung.
- **Verwaltung unter „Sicherheit“ (`/admin/security`).** Einstellbare Dauer in
  Tagen (`0`–`365`, Standard `30`; `0` blendet die Option im Login aus und
  meldet bestehende Geräte ab), Anzeige der aktiven gemerkten Geräte und
  Knopf **„Alle gemerkten Geräte abmelden“**.
- Abmelden löscht das aktuelle Gerät; Passwortwechsel, Sperrung oder Löschen
  eines Benutzers widerrufen sofort alle gemerkten Geräte dieses Kontos.
  `data/remember.json` ist wie `login-log.json` und `preview.json` von
  Sicherungen und Demo-Exporten ausgenommen.

## [1.28.0] – 2026-12-14

### Neu

- **`sitemap.xml`.** Liegt unter `/sitemap.xml` und wird bei jedem Abruf frisch
  aus den Seiten gebaut – keine Datei, kein Knopf, nichts, was veralten kann.
  Enthält alle veröffentlichten Seiten aller Sprachen, die Startseite der
  Standardsprache als `/`, `lastmod` aus dem Änderungsdatum und die
  Sprachfassungen als `xhtml:link` (inkl. `x-default`). Entwürfe und geplante
  Seiten fehlen, `changefreq` und `priority` ebenfalls (wertet niemand aus).
  Mit `Cache-Control` (eine Stunde), `Last-Modified` und `304 Not Modified`;
  im Offline-Modus antwortet sie mit einer leeren Liste.
- Die `robots.txt` nennt die Sitemap jetzt mit `Sitemap: …` – als volle
  Adresse, damit es auch bei einer Installation im Unterordner passt.
- Block **„Sitemap“** unten auf „Seiten“: Adresse zum Ansehen, Zahl der
  enthaltenen Seiten und die jüngste Änderung. Bewusst ohne Auslöser-Knopf.

### Geändert

- `canonical` und `og:url` der Startseite zeigen jetzt auf `/` statt auf
  `/home`. Vorher standen dort zwei Adressen für denselben Inhalt.
- `hreflang`-Verweise nutzen dieselbe kanonische Adresse wie `canonical`, damit
  Seitenkopf und Sitemap dasselbe Paar nennen.
- `home_slug_for_lang()` nimmt optional eine schon gelesene Seitenliste
  entgegen; die Sitemap liest `pages.json` dadurch nur einmal.

## [1.27.0] – 2026-12-14

### Neu

- **`robots.txt`.** Wird vom Router unter `/robots.txt` erzeugt (keine Datei im
  Projektordner) und sperrt Verwaltung, Vorschau-Links, Suche und die
  Umschalter für Sprache und Farbwelt. Bilder unter `data/uploads/` bleiben
  erlaubt. Im Offline-Modus steht `Disallow: /`. Bei einer Installation im
  Unterordner tragen die Pfade den Ordnernamen – die Datei muss dann zusätzlich
  im Wurzelverzeichnis der Domain liegen (steht so in der Doku).
- **Beschreibung je Seite.** Neues Feld „Beschreibung“ im Seiten-Editor unter
  den Schlagworten, mit Zeichenzähler („x von 155 Zeichen“). Fehlt sie, nimmt
  die Seite den Textanfang (155 Zeichen, an der Wortgrenze gekürzt), sonst den
  Slogan. Gespeichert wird als Feld `description` in `pages.json`.
- **Kopfdaten für Suchmaschinen und zum Teilen.** Alle vier Themes binden
  gemeinsam `themes/default/site/head_meta.php` ein: `description`,
  `canonical`, `hreflang` (aus beiden Richtungen gesucht, `x-default` auf die
  Standardsprache, erst ab zwei Sprachfassungen), `og:site_name`,
  `og:title`, `og:description`, `og:url`, `og:type`, `og:locale`, `og:image`,
  `og:image:alt` sowie `twitter:card`, `twitter:title`,
  `twitter:description` und `twitter:image`. `og:image` ist das erste Bild der
  Seite, sonst das aktive Logo; fehlt beides, bleibt die Zeile weg.
- **Dauerhafte Weiterleitungen (301).** Wird ein Slug geändert, bleibt die alte
  Adresse erreichbar und führt auf die neue (`data/redirects.json`). Ketten
  werden aufgelöst, Anfrage-Parameter wandern mit, ein Ziel muss veröffentlicht
  sein, und beim Löschen einer Seite verschwinden ihre Einträge. Einträge in der
  Datei, die keine gültigen Adressen sind, werden ignoriert. Unten auf
  „Seiten“ steht der Block „Weiterleitungen“ mit altem Ziel, Datum und einem
  Papierkorb je Eintrag.

### Geändert

- Vorschau-Links, Suche und 404-Seite geben bewusst keine Meta- und
  OG-Angaben aus; für Vorschau-Entwürfe gilt das auch für die allgemeinen
  (`og:site_name`, `og:title`).

## [1.26.5] – 2026-12-14

### Neu

- **Hinweis- und Aufklapp-Blöcke im Editor.** Neuer Knopf in der Toolbar,
  direkt hinter „Tabelle“: Hinweis (blau), Tipp (grün), Warnung (orange) und
  Aufklapp-Block. Der Platzhalter ist nach dem Einfügen markiert, sodass man
  sofort losschreiben kann.
- Gespeichert wird **reines HTML** (`div.ww-note` mit `ww-note-info`,
  `ww-note-tip` oder `ww-note-warning`; `details.ww-collapse` mit `summary`).
  Das Symbol zeichnet das Stylesheet, im Inhalt steht nur der Text. Gestaltung
  in `assets/css/site.css` und `assets/css/editor.css`, inklusive dunkler
  Farbwelt, `prefers-reduced-motion` und Druck.
- Sprachtexte `note_*` in `lang/de.php` und `lang/en.php`, Konfiguration über
  `features.notes` und `noteLabels` in `themes/default/admin/page_form.php`.

### Behoben

- Ein neuer Block landet nicht mehr **im** vorigen: Steht der Cursor schon in
  einem Hinweis- oder Aufklapp-Block, wird der neue Block daneben gesetzt.
- Die eigenen Toolbar-Symbole (Galerie, Hinweis-Block) wurden als gefüllte
  Flächen gezeichnet, weil der Editor `fill: currentColor` auf das SVG setzt –
  jede Form trägt jetzt `fill="none"`.

## [1.26.4] – 2026-12-14

### Geändert

- **Der Schatten in der Slideshow ist kleiner und leiser.** Er liegt jetzt
  dicht am Foto (rund 6 Pixel Verlauf statt 26) und dunkelt deutlich weniger
  ab – ein großes Foto wirkt damit aufgelegt statt aufgesetzt. Die Bildbreite
  bleibt unverändert.

### Behoben

- **Keine harte Kante mehr an den Seiten.** War das Foto so breit wie die
  Galerie, schnitt der Rand den Schatten links und rechts ab. Die Spur hat
  jetzt rundum Platz dafür – der negative Außenabstand nimmt ihn dem Foto
  wieder weg, sodass die Größe gleich bleibt.

## [1.26.3] – 2026-12-14

### Behoben

- **Schatten in der Slideshow.** Die Slideshow zeigt das Foto in einem festen
  16:10-Rahmen und passt es darin ein. Der bisherige Schatten zeichnete
  deshalb den leeren Rahmen statt des Fotos und lag neben dem Bild. Jetzt
  liegt er als Schlagschatten direkt an der Fotokante – bei Hoch-, Quer- und
  flachen Formaten gleichermaßen. Auf dunklem Grund sorgt zusätzlich eine
  feine helle Kante für die Abgrenzung, im Druck entfällt der Schatten.
- **Der Schatten wurde außerdem abgeschnitten.** Die Spur der Slideshow
  scrollt seitlich und schnitt alles außerhalb ihres Kastens ab, auch den
  Schatten unter dem Foto. Sie hat jetzt oben und unten Platz dafür.

## [1.26.2] – 2026-12-13

### Geändert

- **Text über und unter einer Galerie.** Im Editor nahm eine Galerie bisher den
  ganzen Platz ein – jedes Bild stand in Originalgröße untereinander, sechs
  Fotos ergaben mehrere tausend Pixel Höhe, und ein Schreibplatz darüber oder
  darunter war nicht zu erreichen. Jetzt erscheint die Galerie im Editor als
  kompaktes Raster mit kleinen Vorschaubildern (am Handy zwei Spalten), sodass
  die Absätze davor und dahinter sichtbar bleiben.
- **Die Galerie ist im Editor ein Stück.** Ein Klick hinein setzt keinen Cursor
  mehr zwischen die Bilder; getippter Text landet nicht mehr als loses Stück
  mitten in der Galerie. Steht sie am Ende der Seite, legt der Editor einen
  leeren Absatz dahinter als Schreibziel an und entfernt ihn beim Speichern
  wieder, solange er leer ist – gespeichert wird unverändertes HTML.
- **Doppelklick öffnet die Galerie** zum Bearbeiten, genau wie bei einem Bild.

## [1.26.1] – 2026-12-13

### Geändert

- **Schatten unter den Galerie-Bildern.** Die Vorschaubilder im Raster und in
  der Slideshow liegen jetzt auf einem weichen Schatten und heben sich beim
  Darüberfahren mit Maus oder Stift sowie bei Tastaturfokus leicht an. Auf
  dunklem Grund bliebe ein schwarzer Schatten unsichtbar – dort zeichnet eine
  feine helle Kante die Bildgrenze. Im Druck wird kein Schatten gesetzt.
  Themes können ihn über `--ww-gallery-shadow` ersetzen oder mit `none`
  abschalten.

## [1.26.0] – 2026-12-13

### Neu

- **Wischen in der großen Ansicht.** Bilder lassen sich in der Lightbox mit
  Finger, Maus oder Stift zur Seite ziehen: nach links zum nächsten, nach
  rechts zum vorherigen – derselbe Schritt wie mit den Pfeilen. Das Bild folgt
  dem Zeiger leicht, ein kurzer Schwung genügt; am ersten und letzten Bild
  gibt es nur ein kurzes Nachgeben, gewechselt wird dort nicht. Senkrechte
  Bewegungen bleiben der Seite überlassen (`touch-action: pan-y`), das
  Nachbarbild wird vorgeladen, und bei `prefers-reduced-motion` entfällt die
  Bewegung. Ein Wisch schließt die Ansicht nicht mehr versehentlich: Der
  Klick, der auf ein Ziehen folgt, wird kurz ignoriert.

## [1.25.3] – 2026-12-13

### Behoben

- **Rotstich bei verkleinerten Bildern.** Ursache war nicht der WebP-Encoder
  des Browsers, sondern ein aktiver Canvas-Fingerprint-Schutz (im konkreten
  Fall **Canvas Defender**): Die Erweiterung addiert auf jedes Canvas-Pixel
  einen festen Rauschwert, beim Umweg über `toBlob` doppelt, und erzeugt so
  ein WebP mit Magenta-Stich und halb durchsichtigem Alphakanal (Wert 245) –
  eine graue Katze wurde pink, obwohl die Vorlage stimmte. Der Galerie-Dialog
  prüft die Canvas-/WebP-Ausgabe jetzt einmal mit einer winzigen grauen Fläche
  (als PNG hinein, zeichnen, als WebP kodieren, wieder einlesen und die Farbe
  vergleichen). Stimmt sie nicht, wird JPEG genommen; bei wirklich
  durchsichtigen Stellen PNG. Ob ein Bild Transparenz hat, wird dafür an den
  Pixeln geprüft statt an der Dateiendung.
- **Doppelte Dateien in `data/uploads`.** Wird dieselbe Datei noch einmal
  hochgeladen – etwa dasselbe große Bibliotheksbild in einem neuen Dialog –,
  legt der Server keine zweite Kopie an, sondern verweist auf die vorhandene.
  Verglichen werden Dateigröße und SHA-256.

## [1.25.2] – 2026-12-13

### Behoben

- **Die Medienbibliothek füllte ihren Platz nicht.** Sie blieb bei 24 vh
  stehen, während rechts die Bildliste bis unten reichte – darunter lag eine
  leere Fläche. Jetzt wächst das Bildraster mit und scrollt bei vielen Bildern
  in sich. Chrome verpackt den Inhalt von `<details>` in eine eigene Box
  (`::details-content`); ohne eigene Regel blieb das Raster darin stecken.
- Bildreihen behalten ihre Höhe, auch wenn wenig Platz ist: vorher quetschte
  das Raster sie in schmalen Fenstern zu Streifen zusammen.
- Auf einer Spalte (schmale Fenster, Handy) stehen die Bereiche wieder
  untereinander in ihrer eigenen Höhe und der Dialog scrollt als Ganzes;
  vorher lief der Inhalt unter der Kante weiter.

## [1.25.1] – 2026-12-13

### Behoben

- **Die Bildliste füllte ihren Bereich nicht.** Sie endete nach 34 vh, egal wie
  viel Platz daneben frei war – darunter blieb eine leere Fläche. Jetzt nimmt
  die Liste die volle Höhe der Spalte ein und scrollt bei vielen Bildern in
  sich selbst. Der Dialog bleibt dabei stabil: Kopf, Darstellung und die
  Knöpfe unten stehen fest, nur die Liste und die Bibliothek scrollen.

## [1.25.0] – 2026-12-13

### Hinzugefügt

- **Bilder aus der Medienbibliothek halten die Galerie-Grenzen ein.** Bisher
  wurde ein Bibliotheksbild ungeprüft übernommen, auch mit 4000 Pixeln
  Kantenlänge. Jetzt holt der Dialog es einmal, verkleinert es im Browser auf
  1920 × 1080 und lädt die kleinere Fassung hoch (mit Hinweis „verkleinert“).
  Innerhalb desselben Dialogs wird diese Kopie wiederverwendet, damit nicht
  jeder weitere Klick eine neue Datei anlegt.

### Behoben

- **In der Bibliotheksauswahl stand bei jedem Bild „0 B“.** Die Dateigröße
  wurde nicht mitgegeben; jetzt zeigt jede Zeile ihr echtes Gewicht, und die
  Summe unten stimmt.
- **Bestehende Galerien behaupteten „0 B“.** Die Größe steckt nicht im
  gespeicherten HTML; dort steht jetzt nur das Maß, und die Summe nennt nur
  bekannte Größen.
- **Beim Bearbeiten einer bestehenden Galerie blieb die Statuszeile leer.**
- Eine neu hinzugefügte Zeile wird in den sichtbaren Bereich geholt; vorher
  konnte sie unterhalb des Ausschnitts landen und es sah aus, als wäre nichts
  passiert.

## [1.24.1] – 2026-12-13

### Behoben

- **Aus der Medienbibliothek ließ sich nur das erste Bild wählen.** Der
  Klick-Lauscher hing am ersten Bibliotheks-Knopf statt am ganzen Dialog;
  alle weiteren Klicks liefen ins Leere. Jetzt nimmt der Dialog die Klicks
  entgegen, sodass jedes Bild ankommt – auch nach dem Leeren der Liste.

## [1.24.0] – 2026-12-13

### Hinzugefügt

- **Galerie nimmt große Fotos selbst an.** Die feste 8-MB-Grenze ist weg; es
  gelten die PHP-Upload-Grenzen der Installation. Ein 14- oder 22-MB-Foto wird
  serverseitig (mit GD) auf 1920 × 1080 gebracht, statt abgelehnt zu werden.
  Neue Obergrenze sind 60 Megapixel je Bild (Filter `gallery_max_pixels`) –
  sie schützt den Speicher, nicht die Leitung, und meldet sich mit eigenem
  Text.
- **Bereits passende Bilder bleiben unverändert.** Liegt ein Bild innerhalb
  1920 × 1080, unter 900 KB und braucht keine EXIF-Drehung, wird die Datei
  Byte für Byte übernommen. Animationen (GIF), Farbpaletten und die im
  Browser erzeugte Qualität bleiben so erhalten; nichts wird doppelt kodiert.

### Behoben

- **Kleine Bilder waren in der Slideshow winzig.** Der Link um jedes Bild
  schrumpfte in der zentrierten Folie auf Bildbreite. Er füllt jetzt die
  Zelle, sodass die Folie wieder die volle Fläche nutzt.
- Scheitert das Verkleinern, obwohl es nötig wäre (kein GD, defektes Bild),
  landet nicht mehr das zu große Original in der Galerie, sondern es kommt
  eine klare Meldung.

## [1.23.1] – 2026-12-13

### Behoben

- **Galerie-Upload konnte leere Bilddateien anlegen.** `imagewebp()` kann
  Palette-Bilder (GIF, indizierte PNGs) nicht schreiben, meldet aber Erfolg –
  das Ergebnis war eine 0-Byte-Datei. Solche Bilder werden nun vorher in
  Echttfarben umgewandelt; zusätzlich gilt ein Schreibvorgang nur als
  gelungen, wenn die Datei tatsächlich Inhalt hat (sonst PNG/JPEG als
  Ausweichformat).

## [1.23.0] – 2026-12-13

### Hinzugefügt

- **Bildergalerie im Seiten-Editor.** Toolbar-Knopf „Bildergalerie“ direkt
  neben „Bild“: Bilder auswählen, hierher ziehen oder aus der
  Medienbibliothek nehmen, beschriften, mit ↑/↓ sortieren.
- **Echte Verkleinerung beim Einfügen:** Der Browser bringt jedes Bild auf
  höchstens 1920 × 1080 Pixel (proportional, ohne Beschnitt) und eine
  handliche Dateigröße – aus einem 14-MB-Foto werden wenige hundert
  Kilobyte. Kleinere Bilder bleiben unangetastet.
- Serverseitig dieselbe Grenze als Sicherheitsnetz, falls GD vorhanden ist;
  ohne GD wird das vorverkleinerte Bild unverändert gespeichert. Höchstens
  8 MB je Bild, Formate JPG, PNG, WebP, GIF.
- **Zwei Darstellungen:** Raster (2/3/4 Spalten) oder Slideshow
  (Weiterschalten aus/4/6/9 s). Die Wahl merkt sich der Browser.
- **Frontend:** große Ansicht als dunkler Dialog mit Zähler, Beschriftung,
  Pfeilen und Tastaturbedienung (←/→, Escape); ohne JavaScript öffnet der
  Klick die Bilddatei, Raster und Slideshow bleiben nutzbar. Automatik
  pausiert bei Mausberührung, Tastaturfokus und nach eigenem Blättern,
  `prefers-reduced-motion` schaltet sie ab.
- Galerie ist normales HTML (`div.ww-gallery` mit `figure`/`img`/`figcaption`)
  in `data/uploads` – keine zweite Datenquelle, Bilder erscheinen im
  Dateimanager und in jeder Sicherung. Grenzen per Filter
  `gallery_max_width` / `gallery_max_height` anpassbar.

### Behoben

- Der Slider reserviert für alle Folien denselben Rahmen, damit hohe Bilder
  keine Lücken unter flacheren hinterlassen; die große Ansicht setzt die
  Beschriftung unter das Bild statt daneben.

## [1.22.0] – 2026-12-13

### Hinzugefügt

- **Suche im Frontend.** Schalter unter Einstellungen → Darstellung. Suchfeld
  im Kopfbereich und die Seite `/suche` (englisch `/search`); gesucht wird in
  Titel, Menübeschriftung, Schlagworten und Text der veröffentlichten Seiten
  der aktuellen Sprache.
- Trefferliste mit hervorgehobenen Fundstellen und Ausschnitt um die erste
  Fundstelle; Sortierung nach Titel, Schlagwort, Text. Höchstens 50 Treffer.
- Teilwörter, Groß-/Kleinschreibung und Umlaute sind egal; bei mehreren Wörtern
  müssen alle vorkommen, Teiltreffer stehen weiter unten.
- Findet die eigene Sprache nichts, nennt die Seite die Trefferzahlen der
  anderen Sprachen und wechselt per Klick samt Suchbegriff (Route
  `/lang/switch` kennt jetzt `view=suche`).
- Die Suchseite sendet `X-Robots-Tag: noindex`; abgeschaltet liefert sie 404,
  eine gleichnamige Seite bleibt dabei erreichbar.

## [1.21.1] – 2026-12-13

### Behoben

- **Zeitzone:** PHP lief auf UTC, waehrend der Server in Ortszeit stand – ein
  Zeitplan „9:00“ wurde dadurch eine Stunde spaeter wirksam. Die Zeitzone des
  Betriebssystems gilt jetzt, solange php.ini keine eigene vorgibt. Neben den
  Zeitfeldern steht die geltende Serverzeit samt Zone.

### Geändert

- Die Box **Vorschau-Link** sitzt jetzt unter dem Zeitplan, direkt ueber den
  Schaltflaechen.

## [1.21.0] – 2026-12-13

### Hinzugefügt

- **Veröffentlichen nach Zeitplan.** Im Editor unter den Menüschaltern zwei
  optionale Felder: „Veröffentlichen am“ und „Zurück auf Entwurf am“. Geplante
  Seiten sind bis zum Stichtag öffentlich 404, danach sichtbar; zurückgestellte
  verschwinden zum Termin wieder. Kein Cronjob – geprüft wird bei jedem
  Seitenaufruf.
- Ein Veröffentlichungsdatum in der Zukunft setzt den Status automatisch auf
  „Veröffentlicht“.
- Seitenliste und Seitenstruktur zeigen **Geplant** bzw. „automatisch auf
  Entwurf gestellt“ samt Zeitpunkt.
- Menüs, Seitenstruktur, Fluss-Ansicht, Startseiten-Ermittlung und Demo-Export
  folgen dem Zeitplan (`page_is_published()` ersetzt die verstreuten
  Statusvergleiche).

## [1.20.0] – 2026-12-13

### Hinzugefügt

- **Vorschau-Link für Entwürfe.** Im Editor erzeugt ein Knopf einen Link
  `/vorschau/<slug>?t=…`, der die Seite auch als Entwurf zeigt – ohne
  Anmeldung. Die Vorschau trägt ein Band „Vorschau“, sendet `noindex` und
  `no-store` und verschickt keine Formulare. Der Link lässt sich erneuern
  (alter Link wird ungültig) oder entziehen und wandert beim Umbenennen des
  Slugs mit.
- Schlüssel liegen in `data/preview.json`; Sicherungen und Demo-Exporte lassen
  die Datei aus.

## [1.19.1] – 2026-12-13

### Behoben

- **Seitenstruktur: zwei Tab-Stopps pro Zeile.** In der Seitenleiste standen
  Zeile und Titel-Link beide in der Tab-Reihe, im Admin zusätzlich der
  Aufklapp-Pfeil. Jede Zeile ist jetzt genau ein Stopp: der Link (Seitenleiste)
  bzw. die Zeile selbst (Admin).
- **Sackgasse im Admin:** Die Zeile war fokussierbar, aber `Enter` tat nichts.
  Jetzt klappen `Enter` und `Leertaste` Unterbäume auf und zu.
- **Fokusring im Baum:** Der Ring am Titel-Link wurde von `overflow: hidden`
  oben und unten abgeschnitten; jetzt zeichnet die ganze Zeile den Ring.

### Ergänzt

- `aria-expanded` am Aufklapp-Pfeil, `aria-current="page"` am aktiven Eintrag
  und ein kurzer Tastatur-Hinweis unter der Seitenstruktur.

## [1.19.0] – 2026-12-13

### Hinzugefügt

- **„Zum Inhalt springen“:** Auf jeder öffentlichen Seite und im Adminbereich
  ist der Sprunglink der erste Tab-Stopp. Er erscheint nur bei Tastaturfokus,
  setzt den Fokus in `<main>` (`tabindex="-1"`) und spart im Admin die
  Seitenleiste – je nach Rolle 10 bis 13 Schritte, auf der Website Kopfzeile
  und Seitenstruktur.

### Ergänzt

- Neues Kapitel **Barrierefreiheit** in `README_features.md` (Sprunglink,
  Fokusringe, Dialoge, versteckte Bereiche, bekannte Grenzen); die folgenden
  Kapitelnummern rücken entsprechend.

### Geprüft

- Tastatur-Durchgang im Admin (Dashboard, Einstellungen mit sechs Tabs,
  Sicherheitsseite) und auf der Website mit neun Seiten: Sprunglink an erster
  Stelle, Fokus landet nach Enter in `main`, keine unsichtbaren Elemente in der
  Tab-Reihenfolge, keine positiven `tabindex`-Werte.

## [1.18.0] – 2026-12-13

### Hinzugefügt

- **Dashboard-Karte „Sicherheit“** (nur Admins, hinter „Gesamtgröße“):
  Fehlversuche der letzten 24 Stunden, letzte Anmeldung mit Benutzername und
  relativem Zeitpunkt, gerade gesperrte Zugänge und ein Link zur
  Sicherheitsseite. Bei Fehlversuchen oder einer Sperre färben sich Zahl und
  Rahmen rot.

### Ergänzt

- Die Doku zur Admin-Sidebar nennt jetzt Postfach und Sicherheit.

## [1.17.0] – 2026-12-13

### Hinzugefügt

- **Seite „Sicherheit“** (`/admin/security`, nur Admins): Fehlversuche der
  letzten 24 Stunden, letzte Anmeldung, gerade gesperrte Zugänge mit Restzeit
  und das Protokoll der Anmeldeversuche. Ein Knopf leert das Protokoll
  (CSRF-geschützt, mit Rückfrage).
- **Anmeldeprotokoll** in `data/login-log.json`: Zeitpunkt, versuchter
  Benutzername, Ergebnis (`ok`, `fail`, `locked`, `blocked`) und Browser.
  Aufbewahrung 30 Tage, höchstens 500 Einträge; aus Sicherungen und
  Demo-Exporten ausgenommen. Die IP-Adresse steht nur als HMAC-Hash mit
  eigenem Salz (`login_salt`) darin – wie beim Kontaktformular.

### Behoben

- **Selbstsperre beim Login:** Der Zähler lief vor der Prüfung und zählte auch
  erfolgreiche Anmeldungen; fünf Logins in 15 Minuten sperrten den Zugang.
  Jetzt zählen nur Fehlversuche, eine erfolgreiche Anmeldung setzt den Zähler
  zurück.
- **Postfach-Tabelle:** bekam denselben Tabellen-Grundstil wie Datei- und
  Seitenliste (Innenabstand, Kopfzeile). Auf breiten Fenstern klebten die
  Spalten vorher aneinander.

## [1.16.2] – 2026-12-13

### Behoben

- **Datenschutz-Link auf der Kontaktseite:** Ein Pfad wie
  `/datenschutzerklaerung` wurde nackt in den `href` geschrieben. Liegt das CMS
  in einem Unterordner, zeigte der Link damit auf das Serverdach
  (`/datenschutzerklaerung`) statt auf die Installation
  (`/cms-wikiwise/datenschutzerklaerung`). Pfade werden jetzt um den
  Installationsordner ergänzt; vollständige Adressen, protokollrelative
  Angaben, Anker und `mailto:` bleiben unverändert, und ein bereits
  mitgetippter Unterordner wird nicht doppelt vorangestellt.

## [1.16.1] – 2026-12-13

### Behoben

- **Einstellungen → Kontakt:** Hinweis und nächste Zeile lagen mit `1rem` und
  `.75rem` doppelt übereinander und wirkten dadurch luftig. Die Kontakt-Boxen
  folgen jetzt demselben dichten Rhythmus wie die übrigen Tabs.
- **Einstellungen auf schmalen Fenstern (bis 670 px):** Dort stehen die Felder
  untereinander, und `flex-basis` wirkt dabei als **Höhe**. Aus den Basisbreiten
  der Felder (`16rem`, `18rem`, `10rem`) wurden so bis zu 288 px Leerraum
  zwischen zwei Eingaben – sichtbar in Darstellung, Kontakt und beim Versand.
  Die Felder stehen jetzt dicht untereinander; die Schalterzeilen richten sich
  linksbündig aus.

## [1.16.0] – 2026-12-13

### Hinzugefügt

- **Antworten direkt aus dem CMS:** Die Detailansicht hat ein Antwortformular.
  Der Betreff wird mit `Re:` vorbelegt, die Originalnachricht als Zitat
  angehängt und die eigene Empfängeradresse als `Reply-To` gesetzt – die Antwort
  des Besuchers landet also wieder im eigenen Postfach. Beantwortete Nachrichten
  bekommen den Status **Beantwortet** (eigener Filter, Zähler in der Liste).
  Scheitert der Versand, bleibt der Text mit Fehlermeldung gespeichert und der
  Status unverändert; ohne eingerichteten Versand ist der Knopf gesperrt und ein
  Hinweis führt zu den Einstellungen.
- **Eingangsbestätigung an Besucher:** optionaler Schalter mit eigenem Betreff
  und Text. Platzhalter `%name%`, `%vorname%`/`%firstname%`, `%site%` und
  `%subject%`; leere Felder nutzen eine Vorgabe in der Sprache der Seite. Spam
  erhält keine Bestätigung.
- **Aufbewahrungsfrist:** `contact_retention_days` löscht Nachrichten nach der
  eingestellten Zahl Tage (0 = nie). Die Frist greift beim Öffnen des Postfachs
  und sofort nach dem Speichern der Einstellungen – ohne Cronjob; ein Hinweis
  meldet, wie viele Nachrichten entfernt wurden.
- **CSV-Export des Postfachs:** Der Knopf in der Liste exportiert die aktuelle
  Auswahl (Filter wird übernommen) als Semikolon-CSV mit UTF-8-BOM, Status und
  Antwortzahl. Zellen, die mit `=`, `+`, `-` oder `@` beginnen, werden
  entschärft, damit Excel sie nicht als Formel ausführt.
- **Postfach-Karte im Dashboard:** zeigt ungelesene Nachrichten, Gesamtzahl und
  Spam-Anteil; sichtbar, sobald die Funktion aktiv ist oder Nachrichten
  vorliegen.

### Geändert

- Der Postfach-Filter kennt jetzt **Beantwortet**; „Kein Spam“ setzt eine zuvor
  beantwortete Nachricht wieder auf diesen Status zurück statt auf „Gelesen“.
- Einstellungen → Kontakt hat ein Feldset **Automatik und Aufbewahrung** für
  Eingangsbestätigung und Löschfrist.

## [1.15.0] – 2026-12-13

### Hinzugefügt

- **Kontaktformular mit eigenem Postfach:** Der Schalter unter
  Einstellungen → Kontakt legt je Sprache eine echte Seite an (Deutsch
  `/kontakt`, andere Sprachen `/contact`), veröffentlicht sie und setzt die
  Menüpunkte für Header, Sidebar und Footer. Beim Ausschalten werden die Seiten
  zu Entwürfen und antworten mit 404; Titel, Einleitungstext und Schlagworte
  bleiben erhalten.
- **Pflichtfelder und Spam-Schutz:** Name, E-Mail, Nachricht und die
  Datenschutz-Einwilligung sind Pflicht. Honeypot, Zeitfalle, Rate-Limit pro IP
  und Adresse sowie eine Link-/Wortprüfung halten Bots fern; Verdächtiges landet
  als Spam im Postfach statt im Nirwana.
- **Postfach im Admin:** `/admin/messages` mit Filtern Alle/Neu/Gelesen/Spam,
  Detailansicht, „Kein Spam“, Löschen und Antworten über das Mailprogramm.
  Ungelesene Nachrichten erscheinen als Zähler an „Nachrichten“ in der Sidebar.
- **Versand über Hoster-SMTP:** STARTTLS (587) oder SSL (465) mit AUTH
  LOGIN/PLAIN, alternativ PHP `mail()` oder nur Postfach. Der Absender bleibt die
  eigene Domain, die Besucher-Adresse steht in `Reply-To`; ein Knopf verschickt
  eine Testmail.
- **Systemseiten sind im Editor gesperrt:** Slug, Sprache, Status,
  Übersetzungen und Menüpunkte der Kontaktseite steuert der Schalter in den
  Einstellungen; Titel, Inhalt und Schlagworte bleiben frei. Löschen und
  Duplizieren sind blockiert.

### Geändert

- Daten-Backups und Snapshots lassen zusätzlich `mail.json`,
  `install-size.json` und `ratelimit.json` aus; `messages.json` ist enthalten.
- Die SMTP-Zugangsdaten liegen in `data/mail.json` (Rechte 0600) und sind aus
  Sicherungen und Demo-Exporten ausgenommen. `WW_SMTP_PASSWORD` hat Vorrang.
- Der „Gelesen“-Zähler im Postfach wird korrekt berechnet; die Aktionsspalte
  bleibt einzeilig.
- Demo-Exporte lassen Systemseiten (Kontakt) weg; sie entstehen beim Aktivieren
  der Funktion neu.

## [1.14.0] – 2026-12-13

### Hinzugefügt

- **Karte „Gesamtgröße“ im Dashboard:** summiert alle Dateien im Projektordner
  (ohne `.git`, Symlinks werden übersprungen) inklusive GB-/TB-Anzeige,
  Dateizahl und Upload-Anteil (Snapshots, wenn vorhanden). Unlesbare
  Unterordner werden als „teilweise“ gemeldet statt den Wert zu verfälschen.
- **Zwischenspeicher mit 10 Minuten Haltbarkeit:** Der Wert liegt in
  `data/install-size.json`; das Dashboard liest ihn in Bruchteilen einer
  Millisekunde. Der Knopf „↻ Neu messen“ (POST mit CSRF) erzwingt eine sofortige
  Messung, Uploads, Löschungen und Snapshots verwerfen den Zwischenspeicher
  automatisch.

## [1.13.0] – 2026-12-13

### Hinzugefügt

- **Audio-Vorschau im Dateimanager:** MP3, M4A/M4B, AAC, AIFF, CAF, WAV, FLAC,
  OGA, OPUS und WMA bekommen einen eigenen Typ („Audio“), ein Notenzeichen als
  Icon und einen Player im Vorschau-Dialog – statt des bisherigen Hinweises
  „keine Inline-Vorschau“. Damit sind auch die Formate abgedeckt, die iPhone,
  iPad und Mac produzieren (M4A, AAC, AIFF, CAF).
- **Audio im Editor-Upload und in der Medienbibliothek:** Der Editor nimmt die
  genannten Audio-Formate an (MIME-geprüft, wie alle Uploads), und die
  Medienbibliothek listet sie mit Notenzeichen; der Medien-Button bietet Video
  und Audio gemeinsam an.

## [1.12.0] – 2026-12-13

### Geändert

- **Auch der Editor-Upload folgt jetzt allein der `php.ini`:** Die festen Werte
  5 MB für Bilder/PDF und 50 MB für Videos sind entfallen. Es gilt der kleinere
  Wert aus `upload_max_filesize` und `post_max_size` – dieselbe Grenze wie im
  Dateimanager. Damit gibt es nur noch eine Stelle zum Einstellen.
- Die Fehlermeldung nennt die tatsächlich geltende Grenze („Datei zu groß
  (max 100 MB)“) statt eines festen Werts, auch wenn PHP die Datei schon vor dem
  CMS abweist (`UPLOAD_ERR_INI_SIZE`).

## [1.11.0] – 2026-12-13

### Geändert

- **Dateimanager ohne eigene Größenbremse:** `/admin/files` hat keine feste
  50-MB-Grenze mehr; es gelten allein `upload_max_filesize` und `post_max_size`
  aus der `php.ini`. Angezeigt und geprüft wird immer der kleinere der beiden
  Werte. Wer mehr erlauben will, ändert nur noch eine Stelle – den Filter
  `admin_files_config` mit `maxSize` bleibt für den umgekehrten Fall (kleiner
  begrenzen, Standard `0` = nur PHP-Limits).

### Behoben

- **Klare Meldung bei zu großen Anfragen:** Überschreitet ein Upload
  `post_max_size`, verwirft PHP Formular und Datei, bevor das CMS sie sieht –
  bisher erschien dann „CSRF token mismatch“. Jetzt antwortet der Server mit
  HTTP 413 und dem Hinweis, eine kleinere Datei zu wählen oder `post_max_size`
  zu erhöhen. Das gilt für alle Formulare, nicht nur den Dateimanager.

## [1.10.1] – 2026-12-13

### Dokumentation

- `README.md` nennt den Nach-oben-Knopf jetzt auch im Abschnitt *Frontend*.
- In `README_features.md` steht der Schalter in der Darstellungs-Tabelle an der
  Stelle, an der er im Formular erscheint (unter der Seitenleisten-Zeile).

## [1.10.0] – 2026-12-13

### Hinzugefügt

- **Fortschrittsring am „Nach oben“-Knopf:** Der Rand des runden Knopfes zeigt
  jetzt den Lesefortschritt. Die Füllung beginnt oben (12 Uhr) und läuft im
  Uhrzeigersinn; bei 50 % steht sie bis 6 Uhr, ganz unten ist der Ring
  geschlossen. Maßstab ist die tatsächlich scrollbare Strecke, damit der Ring
  auf jeder Seitenhöhe genau bei 100 % ankommt. Der Ring nutzt den Akzent der
  Farbwelt und funktioniert in Hell wie Dunkel; bei `prefers-reduced-motion`
  folgt er ohne Übergang.
- Der Erklärungstext am Schalter unter *Einstellungen → Darstellung* nennt den
  Ring (Deutsch und Englisch).

## [1.9.0] – 2026-12-13

### Hinzugefügt

- **„Nach oben“-Knopf im Frontend:** ein runder Pfeil unten rechts, der erst nach
  dem Scrollen erscheint und mit einem Klick an den Seitenanfang springt. Der
  Fokus wandert dabei auf die erste Überschrift, `prefers-reduced-motion` schaltet
  die Animation ab. Das Skript `assets/js/to-top.js` blendet ihn weich ein; ohne
  JavaScript und im Druck bleibt er unsichtbar. Markup in allen vier Themes.
- **Schalter „Nach-oben-Knopf anzeigen“** unter *Einstellungen → Darstellung*,
  direkt unter der Seitenleisten-Zeile. Neuer Einstellungsschlüssel
  `to_top_enabled` (Standard: an), Texte auf Deutsch und Englisch.

## [1.8.1] – 2026-12-13

### Geändert

- **Reihenfolge im unteren Sidebar-Block:** Farbwelt- und Hell/Dunkel-Umschalter
  stehen wieder oben, darunter der Sprachumschalter, ganz unten die
  Versionsnummer. Der Block bleibt weiterhin am unteren Rand der Sidebar.

## [1.8.0] – 2026-12-13

### Hinzugefügt

- **Sprachumschalter auf Installer und Login-Seite:** Die Oberfläche lässt sich
  schon vor der ersten Anmeldung zwischen Deutsch und Englisch umschalten. Der
  Wechsel bleibt erhalten (Session + Cookie) und lädt dieselbe Seite neu
  (`/lang/switch?…&redirect=admin/install` bzw. `admin/login`).

### Geändert

- **Unterer Sidebar-Block:** Sprachumschalter, Versionsnummer und der
  Farbwelt-/Hell-Dunkel-Block bilden eine Gruppe und sitzen immer am unteren
  Rand der Admin-Sidebar – auch auf Installation und Login, wo es keine
  Navigation gibt. Die Navigation scrollt bei Platzmangel dazwischen.

## [1.7.3] – 2026-12-12

### Behoben

- **Hintergrundbild-Zeilen** (Farben / Hintergrund) liegen auf einer Linie:
  Textfeld, Dateiauswahl und Deckkraft-Regler sind gleich hoch und richten
  sich an der Unterkante aus. Vorher saß das Dateifeld rund 10 px höher als
  das Textfeld, und der Regler schwebte leicht darunter.

### Geändert

- Die Ausrichtung der Feldzeilen ist jetzt eine gemeinsame Regel für alle
  `.bg-row`-Zeilen (Logo und Hintergrundbilder) statt einer Sonderregel für
  die Logo-Zeile.

## [1.7.2] – 2026-12-12

### Behoben

- **Logo-Zeile unter Einstellungen → Allgemein** liegt auf einer Linie:
  Textfeld, Dateiauswahl und Vorschau richten sich an der Unterkante aus
  (vorher saß das Dateifeld 11 px höher, weil nur das Textfeld eine
  Beschriftung darüber hat). Das Dateifeld ist so hoch wie ein Textfeld.

### Geändert

- Der Schalter **„Logo anzeigen“** sitzt auf einer Linie mit Auswahlfeld und
  Maximalhöhe.
- Der **Slogan in der Admin-Sidebar** ist leicht eingerückt.

## [1.7.1] – 2026-12-12

### Behoben

- **Slogan in der Admin-Sidebar** bleibt sichtbar: Er steht jetzt klein
  (`.66rem`) unter dem Titel und bricht bei Bedarf um, statt am Desktop
  ausgeblendet zu werden. Logo und Titel richten sich oben aus.

## [1.7.0] – 2026-12-12

### Geändert

- **Admin-Sidebar auf 180 px verschmälert** (vorher 260 px). Die Marke ist
  kompakt: Logo höchstens 26 × 30 px, Titel in einer Zeile (lange Titel werden
  mit „…“ gekürzt, der volle Titel steht als Tooltip), Slogan nur noch auf dem
  Phone. Der Inhalt gewinnt rund 80 px Breite.
- Die Navigationsliste füllt die Sidebar wieder (`--admin-nav-width: 100%`);
  die Variable bleibt für breitere Sidebars erhalten.

## [1.6.2] – 2026-12-12

### Geändert

- **Admin-Sidebar:** Die Navigationsliste ist schmaler als die Sidebar
  (`--admin-nav-width`, Standard 170 px). Die Marke mit Logo, Titel und Slogan
  behält weiterhin die vollen 260 px; die Hover-Flächen der Links laufen nicht
  mehr über die ganze Spalte. Auf dem Phone unverändert.

## [1.6.1] – 2026-12-12

### Geändert

- **Cookie-Banner-Schalter** ist von Einstellungen → Darstellung nach
  Einstellungen → **Extras** gewandert – zu den übrigen Zusatzfunktionen.
  Gespeichert wird er unverändert.
- Tabellenzellen im Admin (Seitenliste, Benutzer, Dateien) sind kompakter:
  Padding `.5rem .5rem 0` statt `.6rem .75rem`.

## [1.6.0] – 2026-12-12

### Hinzugefügt

- **Einstellungen → Extras** mit dem Schalter **Demo-Daten-Funktion** (Ein/Aus,
  Standard: an). Ausgeschaltet verschwinden die Demo-Karte im Dashboard und der
  Abschnitt „Demo-Daten“ unter Sicherung; übrig bleibt die normale Sicherung.
- Der Schalter wirkt auch serverseitig: Demo-Export und -Import (Dashboard wie
  Sicherungsseite) werden mit klarer Meldung abgelehnt, statt nur unsichtbar zu
  sein.

## [1.5.0] – 2026-12-12

### Hinzugefügt

- Die Demo-Auswahl steht jetzt auch auf der Sicherungsseite im Abschnitt
  „Demo-Daten importieren“ – damit ist sie an allen drei Stellen verfügbar
  (Installer, Dashboard, Sicherung).
- Einzahl in der Auswahl: „wikiwise-bilder (1 Seite)“ statt „(1 Seiten)“.

### Geändert

- Die Auswahlliste zeigt den **Dateinamen ohne `.zip`** (z. B.
  „wikiwise-handbuch“) statt des `title` aus der `demo.json` und sortiert
  danach. Der Titel bleibt für die Erfolgsmeldung erhalten.
- Erfolgsmeldungen nennen Uploads nur noch, wenn es welche gibt („– 2
  Uploads“), statt „0 Uploads“.
- Ein ZIP im Ordner `demos/` ohne gültige `demo.json` meldet klar, dass es
  kein Demo-Archiv ist, statt an einer fehlenden Pflichtdatei zu scheitern.

## [1.4.0] – 2026-12-12

### Hinzugefügt

- **Demo-Bibliothek**: Demo-Archive im Projektordner `demos/` erscheinen beim
  Installieren und in der Dashboard-Karte als Auswahlliste – mit Titel und
  Seitenzahl aus der `demo.json`, ohne das Archiv zu entpacken. Der Upload
  bleibt daneben bestehen und hat Vorrang.
- `demos/README.md` beschreibt Namensschema, Größen und die Regeln für den
  Ordner; die Archive sind bewusst per HTTP abrufbar (zum Weitergeben).

### Sicherheit

- Die Auswahl wird serverseitig auf flache `.zip`-Namen geprüft und über
  `realpath()` im Ordner `demos/` festgenagelt; `../`-Ausbrüche werden
  abgewiesen.
- Dateien im Ordner ohne gültige `demo.json` tauchen nicht in der Auswahl auf
  und werden mit klarer Meldung abgelehnt, statt an einer fehlenden
  Pflichtdatei zu scheitern.

## [1.3.0] – 2026-12-12

### Hinzugefügt

- Demo-Archive enthalten jetzt auch die Marke: **Seitentitel, Slogan und Logo**
  samt Ausrichtung, Höhe und An/Aus-Schalter. Beim Import ersetzt die Demo
  damit auch den Namen der Beispielseite; per Snapshot ist alles zurückholbar.
- **Installer**: „Mit Demo-Inhalten starten (optional)“ – eine Demo-Datei lässt
  sich schon beim ersten Start anhängen. Benutzerkonto und Passwort bleiben
  dabei unberührt.
- **Dashboard**: Karte „Demo-Inhalte“ mit Datei-Upload für später, plus Verweis
  auf den Export unter *Sicherung*.

### Behoben

- Titel und Slogan werden beim Demo-Import UTF-8-sicher gekürzt (`mb_substr`),
  damit Emoji wie `🐦‍🔥 WikiWise CMS` nicht an Byte-Grenzen zerschnitten werden.
- Fehlt das in der Demo referenzierte Logo im Archiv, wird der Logo-Schalter
  abgeschaltet statt ein kaputtes Bild anzuzeigen.
- Ältere Demo-Archive ohne Marken-Angaben überschreiben Titel, Slogan und Logo
  der Zielinstallation nicht.

## [1.2.1] – 2026-12-12

### Behoben

- Erster Start auf einer frischen Kopie scheiterte mit „Benutzer konnte nicht
  angelegt werden“, wenn `data/` für den Webserver nicht beschreibbar war –
  etwa nach dem Kopieren des Ordners, weil die Gruppe noch der eigene
  Benutzer statt `www-data` war. Der Installer prüft die Schreibrechte jetzt
  vorab und nennt die Ursache samt Befehl zum Beheben.

## [1.2.0] – 2026-12-12

### Hinzugefügt

- **Demo-Daten** unter *Sicherung* (nur Admins): Die eigene Installation lässt
  sich als Demo-Archiv exportieren und in eine andere Installation einspielen.
  Enthalten sind Seiten, Menüs, Uploads und die Aussehens-Einstellungen; nicht
  enthalten sind Benutzerkonten, Seitentitel, Slogan, Logo, Offline-Status und
  Cookie-Hinweis.
- Beim Import bleiben Benutzerkonten unangetastet, es wird automatisch ein
  Snapshot angelegt und bei Fehlern zurückgerollt. Sprachen werden nur
  aktiviert, wenn eine passende Sprachdatei existiert.
- Demo-Archive tragen eine `demo.json`; die vorhandene Wiederherstellung erkennt
  sie daran und wendet dieselben Regeln an.

## [1.1.1] – 2026-12-12

### Behoben

- Sprungmarken im Frontend verschwanden hinter dem sticky Header. Der Abstand
  richtet sich jetzt nach der gemessenen Header-Höhe (`scroll-padding-top`),
  folgt also auch Logo, Slogan oder umbrechenden Menüs. Auf dem Phone, wo der
  Header mitscrollt, bleibt der Abstand 0. Im Theme `docs` wandert die
  Markierung des Inhaltsverzeichnisses entsprechend mit.

## [1.1.0] – 2026-12-12

### Hinzugefügt

- Markdown-Import vergibt Überschriften automatisch Anker nach den
  GitHub-Regeln (`#19-markdown-import---export`). Inhaltsverzeichnisse in
  importierten Seiten springen damit auch im CMS, nicht nur auf GitHub.
  Gleichnamige Überschriften werden mit `-1`, `-2`, … eindeutig gehalten.

## [1.0.1] – 2026-12-12

### Behoben

- Inhaltsverzeichnis in `README_features.md`: Die Anker zu den Abschnitten 11
  („Hell/Dunkel“) und 19 („Markdown-Import & -Export“) zeigten ins Leere, weil
  GitHub Schrägstrich und Ampersand beim Ankerbau anders behandelt.

### Geändert

- `README_features.md` verwendet nur noch Standard-Markdown; die zwischenzeitlich
  gesetzten `<a id="…">`-Anker sind wieder entfernt.

## [1.0.0] – 2026-12-11

Erste offizielle Version nach Abschluss aller drei Entwicklungsphasen.

### Hinzugefügt

**Inhalte**
- Seiten anlegen, bearbeiten, duplizieren, als Entwurf speichern oder veröffentlichen
- WYSIWYG-Editor TinyMCE 6.8.5 (lokal gebündelt, ohne externe Aufrufe)
- Upload von Bildern, Videos und PDFs direkt im Editor inkl. Medienbibliothek und internem Link-Picker
- Schlagworte pro Seite, zentrale Verwaltung mit Umbenennen, Zusammenführen und Entfernen
- Seitenbaum per Drag & Drop oder Tastatur, Autosave und beliebige Verschachtelung
- Markdown-Import (mehrere Dateien) und Markdown-Export als ZIP
- Fluss-Ansicht aller veröffentlichten Seiten einer Sprache, filterbar und druckbar

**Darstellung**
- Vier Themes: `default`, `minimal`, `editorial`, `docs` (mit Fallback auf `default`)
- Acht Farbwelten plus eigene Farben, Hell/Dunkel-Umschalter, Hintergrundbilder und Texturen
- Menüs für Header, Sidebar und Footer, sprachabhängig und verschachtelbar
- Mehrsprachige Seiten mit Übersetzungsverweisen und Sprachumschalter
- Cookie-Hinweis mit notwendigen und optionalen Kategorien

**Verwaltung**
- Rollen **Admin** und **Editor** mit Kontosperre und Schutz des letzten Admins
- Benutzer- und Dateiverwaltung inklusive Suche, Vorschau und Duplikaterkennung
- Einstellungen für Titel, Slogan, Logo, Startseite, Layout, Theme, Farben und Sprachen
- Server-Snapshots, Daten- und Komplett-Backup als ZIP sowie Wiederherstellung per Upload
- Offline-Modus für Besucher bei weiter nutzbarem Adminbereich
- Admin-Dashboard mit Website-Status und Server-/PHP-Umgebung (nur Admins)

**Erweiterbarkeit & Sicherheit**
- Plugins mit Actions und Filtern, eigene Themes ohne Core-Änderungen
- Serverseitige HTML-Allowlist beim Schreiben und Lesen von Seiteninhalten
- CSRF-Token in allen Admin-Formularen, `password_hash()`, Login-Rate-Limit und gehärtete Sessions
- Upload-Validierung (MIME, Größe, Zufallsnamen), gesperrte aktive Dateitypen und schützende `.htaccess`

**Technik**
- Dateibasiertes CMS ohne Datenbank; alle Daten als JSON in `data/`
- Atomare Schreibvorgänge mit `flock` und `rename`
- Keine externen Abhängigkeiten oder Frameworks
