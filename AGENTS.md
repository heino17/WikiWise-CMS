# AGENTS.md — WikiWise CMS

## Projekt
Leichtgewichtiges, dateibasiertes CMS in purem PHP (keine Datenbank).  
Alles liegt in einem Hauptordner; Kopieren des Ordners = Backup.

- **Name:** WikiWise CMS
- **Repo:** /home/r2d2/Documents/AI_Master/CMS-wikiwise (branch `main`)
- **Lokal (Standard-Deploy):** http://localhost/cms-wikiwise/ → `/var/www/html/cms-wikiwise`
- **Live (optional):** https://heino.publicvm.de/cms-wikiwise/ (`ssh -p 31259 heino.publicvm.de@192.168.1.47`, Zielpfad `/home/heino.publicvm.de/public_html/cms-wikiwise`)

## Tech-Stack
- PHP 8.1+ (7.4+ möglich)
- Apache mit mod_rewrite / FallbackResource
- JSON-Dateien in `data/` (keine DB)
- TinyMCE 6.8.5 (self-hosted, `assets/tinymce/`, lokale Security-Patches siehe `assets/tinymce/PATCHES.md`)
- Kein Composer/Framework

## Struktur
```
index.php              Front Controller
app/                   bootstrap, router, auth, storage, helpers, hooks, i18n, sanitize, markdown, mailer, contact
data/                  settings.json, users.json, pages.json, menus.json, messages.json, mail.json, uploads/, ratelimit.json, login-log.json
demos/                 mitgelieferte Demo-Archive (*.zip, erscheinen als Auswahlliste)
themes/<name>/site     öffentliche Templates (layout, page, 404)
themes/<name>/admin    Admin-Templates
assets/                CSS, TinyMCE
lang/                  de.php, en.php
plugins/               Unterordner mit plugin.php
```

## Routing
Alle Requests → `index.php` (via .htaccess). `request_path()` ermittelt Pfad relativ zum Installationsordner (unterstützt Unterordner). Admin unter `/admin/...`.

## Sicherheit
- `data/` (außer `uploads/`) per .htaccess gesperrt
- Passwörter via `password_hash()` (PASSWORD_DEFAULT)
- CSRF-Token in allen Admin-Formularen
- Ausgabe mit `htmlspecialchars()` (Helper `e()`)
- Atomare JSON-Schreibvorgänge mit `flock`
- Rate-Limiting für Login (dateibasiert)
- Upload-Validierung (MIME, Größe, zufälliger Dateiname)

## Rollen
- `admin`: alles
- `editor`: Seiten bearbeiten

## Phasen
- Phase 1: MVP (Install, Login, Seiten, Benutzer, Menüs, Einstellungen) ✅
- Phase 2: Bild-Upload im Editor, Rollen, Backup (ZIP), Vorschau, i18n-Vorbereitung ✅
- Phase 3: Theme-Switcher, Plugins/Hooks, vollständige Mehrsprachigkeit, Sprachumschalter ✅

## Konventionen
- Keine externen Abhängigkeiten hinzufügen (alles self-contained)
- Neue Templates über `theme_path('site'|'admin', 'name')` einbinden
- Hooks/Filter für Erweiterungen nutzen statt Core zu ändern
- Nach Änderungen: Syntax-Check (php-parser), committen, deployen
- `data/*.json` niemals committen (.gitignore)

## Versionierung
- Die Version steht zentral als `WIKIWISE_VERSION` in `app/bootstrap.php` und wird unten in der Admin-Sidebar angezeigt (`t('version')`).
- Schema: [SemVer](https://semver.org/lang/de/) `MAJOR.MINOR.PATCH`.
  - **MAJOR** bei inkompatiblen Änderungen (z. B. Datenformat, Templates, Hooks),
  - **MINOR** bei neuen Funktionen (abwärtskompatibel),
  - **PATCH** bei Fehlerbehebungen, UI-Politur und reiner Doku.
- **Bei jeder funktionalen Änderung ans Hochzählen denken!** Nach dem Bump zusätzlich `README.md` („Version“) und `README_features.md` („Version“) aktualisieren; die Version gehört mit ins Commit.
- Jede Version bekommt einen Eintrag in `CHANGELOG.md` (Keep-a-Changelog-Stil): neue Punkte unter `[Unreleased]` sammeln und beim Bump als `## [x.y.z] – YYYY-MM-DD` abschließen.
- Aktuell: **1.26.3** – Galerie in der Slideshow: das Foto steht dort in einem festen 16:10-Rahmen (`aspect-ratio`, `object-fit: contain`, transparenter Grund) – ein `box-shadow` zeichnete den leeren Rahmen und lag neben dem Bild, deshalb liegt der Schatten dort als **`filter: drop-shadow()`** an der echten Fotokante (`--ww-gallery-drop`/`--ww-gallery-drop-hover` neben `--ww-gallery-shadow` an `.ww-gallery` in `assets/css/site.css`, hell 0 2px 4px rgba(0,0,0,.14) + 0 10px 26px rgba(0,0,0,.22), dunkel 0 0 1px rgba(255,255,255,.22) als helle Haarlinie + 0 6px 20px rgba(0,0,0,.75), Hover nur bei `@media (hover: hover)` und `:focus-visible`, Übergang `filter` 180 ms, entfällt bei `prefers-reduced-motion`, im Druck `filter: none`); zweiter Fehler: `.ww-gallery-track` scrollt seitlich und schnitt den Schatten unter dem Foto ab – `padding: 14px 0 26px` an `.ww-gallery-track` und `.ww-gallery[data-mode="slider"]:not(.is-enhanced)` schafft Platz; Raster unverändert bei `box-shadow`; 1.26.2 – Galerie im Editor: die Galerie wird dort als kompaktes Raster gezeigt (`.ww-gallery`-Block in `assets/css/editor.css`, `--ww-editor-cols` aus `data-cols`, Bildhöhe 110 px, Slideshow als seitlich scrollende Reihe, unter 520 px zwei Spalten) – vorher stand jedes Bild in Originalgröße untereinander (3855 px Höhe bei 444 px Editorfenster); sie gilt als **ein Stück** (`markGalleries()` setzt `contenteditable="false"`), damit ein Klick hinein keinen Cursor zwischen die Bilder setzt und getippter Text nicht als loses Textstück im `div.ww-gallery` landet; `ensureSpaceAfter()` legt bei Galerie am Ende einen leeren `<p data-ww-filler="1"><br></p>` als Schreibziel dahinter, `cleanForSave()` (über `Preprocess`) entfernt ihn beim Speichern und nimmt `contenteditable` wieder weg; `attach()` in `assets/js/admin-editor.js` (`init.setup`) verbindet `init`/`SetContent`/`Preprocess`/`dblclick`, Doppelklick öffnet den Galerie-Dialog; nach dem Einfügen steht der Cursor hinter der Galerie; 1.26.1 – Galerie: die Vorschaubilder tragen einen weichen Schatten (`--ww-gallery-shadow`/`--ww-gallery-shadow-hover` an `.ww-gallery` in `assets/css/site.css`, zwei Lagen aus 0 1px 2px rgba(0,0,0,.08) und 0 4px 12px rgba(0,0,0,.10)), angehoben nur bei `@media (hover: hover)` (Maus/Stift, nicht nach Fingertipp) und bei `:focus-visible`; in `body.dark-mode` ersetzt eine helle Haarlinie (0 0 0 1px rgba(255,255,255,.07)) den sonst unsichtbaren schwarzen Schatten, Hover dort 0 6px 20px rgba(0,0,0,.55); Übergang 180 ms, entfällt bei `prefers-reduced-motion`; im Druck `box-shadow: none`; 1.26.0 – Galerie: die große Ansicht lässt sich **wischen** (Pointer Events in `assets/js/gallery.js`: `pointerdown/pointermove/pointerup` am Dialog, Bild folgt mit `followFactor()` dampfend, Schwelle 34 px bei kurzem Zug sonst 70 px, an Anfang und Ende nur Nachgeben ohne Wechsel, senkrechte Geste wird abgebrochen sobald |dy| > |dx|, `setPointerCapture` erst beim Ziehen, Nachbarbild über `preload()` vorgeladen, `settleImage()` blendet mit 180 ms zurück und entfällt bei `prefers-reduced-motion`; `dragEndedAt` schluckt den Klick 350 ms nach einem Wisch, weil der Zeigerfang das `click` auf den Dialog umlenkt und sonst schließt; CSS `touch-action: pan-y` am Figure, `cursor: grab`/`grabbing`, `user-select: none`, `dragstart` wird verworfen; 1.25.3 – Galerie: der Dialog prüft den WebP-Schreiber des Browsers einmal mit einer 16 × 16 großen grauen Fläche (als PNG hinein, zeichnen, als WebP kodieren, wieder einlesen, Farbe und Deckkraft vergleichen; `webpIsSafe()` in `assets/js/gallery-editor.js`), weil Firefox 153 WebP mit Magenta-Stich und halbdurchsichtigem Alphakanal schreibt – stimmt die Farbe nicht, kodiert `prepareFile()` als JPEG bzw. bei echten transparenten Stellen als PNG (`hasAlphaPixels()` prüft die Pixel statt der Dateiendung); `gallery_same_file_exists()` in `app/gallery.php` legt dieselbe Datei nicht zweimal ab (Größe + SHA-256, der neue Name wird verworfen und der vorhandene zurückgegeben); 1.25.2 – Galerie-Dialog: die Medienbibliothek füllt die linke Spalte (`.ww-gallery-library[open]` als Flex-Spalte mit `flex: 1 1 auto`, `::details-content` eigens als Flex-Spalte, weil Chrome den details-Inhalt kapselt, Raster `flex: 1 1 auto` mit `min-height: 0`, `max-height: none`, `align-content: start` und `grid-auto-rows: minmax(54px, auto)` gegen gequetschte Reihen); unter 760 px `.ww-gallery-body` als Flex-Spalte mit `align-content`-freiem Fluss, damit nichts unter die Kante läuft; 1.25.1 – Galerie-Dialog: die Bildliste füllt ihre Spalte (`.ww-gallery-chosen`/`.ww-gallery-list` als Flex-Spalte, `flex: 1 1 auto` statt `max-height: 34vh`), `.ww-gallery-body` mit `grid-template-rows: minmax(0, 1fr) auto`, `overflow: hidden` und `flex: 1 1 auto`, damit nur Liste und Bibliothek scrollen und Kopf/Fuß stehen; unter 760 px weiter eine Spalte mit scrollendem Dialog und 28 vh Liste; 1.25.0 – Bildergalerie: Bibliotheksbilder größer als 1920 × 1080 werden beim Einfügen im Browser verkleinert und als Kopie hochgeladen (`shrinkLibraryItem()`, `shrinkFromLibrary()`, Merker `shrunkCache` je Dialog), `data-bytes` je Bibliotheksknopf (vorher „0 B“), unbekannte Größen zeigen nur das Maß, Statuszeile nach `renderList()` nicht mehr geleert, neue Zeile per `revealRow()` im Blick; 1.24.1 – Auswahl aus der Medienbibliothek über einen Klick-Lauscher am Dialog (vorher hing er am ersten Knopf, nur das erste Bild ließ sich wählen); unveränderte Übernahme (`gallery_fits_limits()`, Byte für Byte bei Maßen ≤ 1920 × 1080, ≤ 900 KB und EXIF-Orientierung 1; `kept` in der JSON-Antwort), Upload-Grenze folgt den PHP-Limits statt 8 MB (`gallery_upload_max_bytes()`), neue Pixelgrenze `gallery_max_pixels()` (60 Mio., Filter) mit eigener Meldung, `gallery_exif_orientation()` als gemeinsamer Helfer für Upload und Verkleinerung, `a.ww-gallery-open` füllt die Zelle (CSS); Palette-Bilder (GIF/indizierte PNGs) werden vor dem Schreiben in Echttfarben gewandelt und 0-Byte-Ausgaben als Fehler behandelt; Toolbar-Knopf `wwgallery` hinter `image` (`assets/js/admin-editor.js`), eigener Dialog (`themes/default/admin/editor_gallery.php`, `assets/js/gallery-editor.js`, `editor_gallery.php` in `page_form.php` eingebunden, Konfiguration als `features.gallery`/`galleryUrl`/`galleryMaxWidth`/`galleryMaxHeight`/`galleryLabels`), Verkleinerung im Browser auf 1920 × 1080 und unter 900 KB (Filter `gallery_max_width`/`gallery_max_height`, `app/gallery.php`), Upload über `/admin/gallery/upload` (`gallery_handle_upload()`, Grenze = PHP-Upload-Limits, JPG/PNG/WebP/GIF, serverseitig GD optional, sonst Original mit `server_resize: false`), gespeichert als normales HTML `div.ww-gallery` mit `figure`/`img`/`figcaption` (Raster `data-mode="grid"` + `data-cols`, Slideshow `data-mode="slider"` + `data-interval`), Frontend `assets/js/gallery.js` mit Lightbox-`<dialog>`, Pfeilen, Punkten, Automatik und `prefers-reduced-motion`, Sprachtexte über `gallery_assets()` in allen vier Site-Layouts, Stile in `assets/css/site.css` (Galerie) und `assets/css/admin.css` (Dialog); 1.22.0 brachte die Suche im Frontend: `app/search.php` (`search_terms()`, `search_pages()`, `search_highlight()`, `search_excerpt()`), Routen `/suche` und `/search` in `app/router.php` (`show_search()`), Template `themes/default/site/search.php` als Fallback für alle Themes, Suchfeld im Kopfbereich aller vier Site-Layouts, Schalter `search_enabled` unter Einstellungen → Darstellung, Treffer nur aus veröffentlichten Seiten der aktuellen Sprache (`page_is_published()`), höchstens 50 Treffer, `X-Robots-Tag: noindex`, Sprachwechsel behält den Begriff (`view=suche`); 1.21.1 brachte die Zeitzone: `date_default_timezone_set` in `app/bootstrap.php` übernimmt die Systemzone (`/etc/localtime`, `TZ`, `/etc/timezone`), solange php.ini nicht selbst eine Zone vorgibt; neben den Zeitplan-Feldern steht die geltende Serverzeit samt Zone, Vorschau-Box sitzt jetzt unter dem Zeitplan; 1.21.0 brachte die Veröffentlichung nach Zeitplan: `publish_at`/`draft_at` in `pages.json` (Ortszeit `Y-m-d\TH:i`), `page_is_published()` ersetzt alle Statusvergleiche (Menüs, Baum, Fluss, Startseite, Demo-Export), Status „Geplant“ in Liste und Baum, Zukunftstermin setzt Status automatisch auf „Veröffentlicht“, kein Cronjob; 1.20.0 brachte den Vorschau-Link für Entwürfe (`/vorschau/<slug>?t=…`, Box im Editor, Schlüssel in `data/preview.json`, `noindex`/`no-store`, Formulare in der Vorschau stumm, Umbenennen nimmt den Schlüssel mit, Löschen entfernt ihn, Sicherungen lassen die Datei aus); 1.19.1 entschärfte die Seitenstruktur: ein Tab-Stopp pro Zeile (Link in der Seitenleiste, Zeile im Admin), Enter/Leertaste klappt auf/zu, Aufklapp-Pfeil `tabindex="-1"` mit `aria-expanded`, Fokusring um die ganze Zeile, `aria-current="page"`; 1.19.0 brachte den Sprunglink „Zum Inhalt springen“ in Admin (nur eingeloggt) und allen vier Site-Themes, `<main>` mit `id="main"` und `tabindex="-1"`, Kapitel „Barrierefreiheit“ in README_features (Kapitel 22, danach alles +1); 1.18.0 brachte die Dashboard-Karte „Sicherheit“ (Fehlversuche 24 Std., letzte Anmeldung, gesperrte Zugänge, rot bei Auffälligkeiten); 1.17.0 brachte die Seite „Sicherheit“ (`/admin/security`) mit Anmeldeprotokoll in `data/login-log.json` (Zeit, Name, Ergebnis, Browser, IP nur als Hash; 30 Tage/500 Einträge, nicht in Sicherungen), Login-Zähler zählt nur noch Fehlversuche und ein Erfolg setzt ihn zurück, Postfach-Tabelle mit Tabellen-Grundstil; 1.16.2 ließ den Datenschutz-Link der Kontaktseite den Installationsordner mitnehmen (Pfad `/datenschutz` → `/cms-wikiwise/datenschutz`); 1.16.1 brachte Einstellungen: dichterer Zeilenabstand in der Kontakt-Box und kein Leerraum mehr zwischen Feldern unter 670 px (flex-basis wirkte dort als Höhe); 1.16.0 brachte Antworten direkt aus dem Postfach (Mail an Besucher, Zitat, `Reply-To`, Status „Beantwortet“), optionale Eingangsbestätigung mit Platzhaltern, Löschfrist (`contact_retention_days`, wirkt beim Öffnen und nach dem Speichern), CSV-Export mit Formel-Schutz und Postfach-Karte im Dashboard. 1.15.0 brachte das Kontaktformular als echte Seite je Sprache (`/kontakt`, `/contact`) mit Pflichtfeldern und Datenschutz-Häkchen sowie das Postfach (`/admin/messages`, Filter, Spam, Mailversand über Hoster-SMTP); 1.14.0 war die Dashboard-Karte „Gesamtgröße“ (Summe aller Dateien ohne `.git`, 10-Minuten-Zwischenspeicher in `data/install-size.json`, Knopf „Neu messen“); 1.13.0 brachte die Audio-Vorschau im Dateimanager (MP3, M4A/AAC/AIFF/CAF, WAV, FLAC, OGA, OPUS, WMA) samt Audio im Editor-Upload und in der Medienbibliothek; 1.12.0 ließ den Editor-Upload allein den PHP-Grenzen folgen (5/50-MB-Werte entfernt); 1.11.0 ließ den Dateimanager den PHP-Upload-Grenzen folgen und meldet zu große Anfragen als HTTP 413 statt „CSRF mismatch“; 1.10.1 ergänzte die Doku zum „Nach oben“-Knopf; 1.10.0 brachte den Fortschrittsring am Knopf (erscheint nach dem Scrollen, Schalter unter Darstellung); 1.8.1 brachte den unteren Sidebar-Block mit Farbwelt oben, Sprache darunter und Version ganz unten; 1.8.0 brachte den Sprachumschalter schon auf Installer und Login-Seite, 1.7.3 richtete die Hintergrundbild-Zeilen aus, 1.7.2 die Logo-Zeile, 1.7.1 hielt den Slogan klein in der Admin-Sidebar sichtbar, 1.7.0 verschmälerte die Sidebar auf 180 px (kompakte Marke mit Ellipsis-Titel), 1.6.2 machte die Navigation schmaler als die Sidebar, 1.6.1 verschob den Cookie-Banner-Schalter nach Extras und straffte die Tabellenzellen, 1.6.0 brachte den Schalter „Demo-Daten-Funktion“ unter Extras, 1.5.0 die Demo-Auswahl an allen drei Stellen, 1.4.0 die Demo-Bibliothek im Ordner `demos/`, 1.3.0 Titel, Slogan und Logo in der Demo, 1.2.1 die Meldung fehlender Schreibrechte, 1.2.0 die Demo-Daten, 1.1.1 den Header-Abstand für Sprungziele, 1.1.0 die Überschriften-Anker beim Markdown-Import, 1.0.0 war die erste offizielle Version.

## Deploy
### Lokal (Standard: `/var/www/html/cms-wikiwise`)
1. Änderungen committen
2. Direkt per `rsync` synchronisieren (ohne `data/`-Nutzdaten oder bestehende Gruppenrechte zu überschreiben):
   ```bash
   rsync -a --no-o --no-g --omit-dir-times --exclude='.git/' --exclude='data/*.json' --exclude='data/uploads/' --exclude='data/snapshots/' --exclude='data/.backup.lock' ./ /var/www/html/cms-wikiwise/
   ```
3. Neue Dateien/Ordner bei Bedarf auf Gruppe `www-data` (`chmod 664` / `775`) setzen und `http://localhost/cms-wikiwise/` prüfen.

### Live-Server (optional, auf Anfrage)
1. Tarball erstellen: `tar --exclude='./.git' --exclude='./data/*.json' --exclude='./data/uploads/*' --exclude='./data/snapshots' --exclude='./data/.backup.lock' -czf /tmp/opencode/cms-wikiwise.tar.gz .`
2. `scp -P 31259 /tmp/opencode/cms-wikiwise.tar.gz heino.publicvm.de@192.168.1.47:/tmp/cms-wikiwise.tar.gz`
3. Auf Server entpacken: `tar --no-overwrite-dir -mxzf /tmp/cms-wikiwise.tar.gz -C /home/heino.publicvm.de/public_html/cms-wikiwise` und neue Dateien mit `chgrp www-data` sowie `chmod 664` (Dateien) / `775` (Verzeichnisse) versehen. `data/` vorher separat sichern.

## Hinweise
- PHP lokal vorhanden (`/usr/bin/php`, derzeit 8.5 ohne `dom`); Syntax-Check mit `php -l` oder `/tmp/opencode/check.php.js`
- Sanitizer-Tests mit DOM: `docker run --rm -v /tmp/opencode:/tmp/opencode php:8.3-cli php /tmp/opencode/test-sanitize.php`
- Hinter Reverse-Proxy: HTTPS-Erkennung über `X-Forwarded-Proto`
