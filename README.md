# 🐦‍🔥 WikiWise CMS

Ein leichtgewichtiges, dateibasiertes CMS in purem PHP — **ohne Datenbank**.
Alle Inhalte, Benutzer und Einstellungen liegen in einem einzigen Ordner. Kopieren
des Ordners ist damit ein vollständiges Backup, und ein Umzug auf einen anderen
Server ist ein Dateikopiervorgang.

> 📖 **Ausführliche Dokumentation:** Jede Funktion und ihre Bedienung im Detail steht in
> [`README_features.md`](README_features.md).
> 🇬🇧 **English version:** [`README.en.md`](README.en.md) und
> [`README_features.en.md`](README_features.en.md).
> 🛡️ Das Sicherheitsmodell des CMS (inklusive der TinyMCE-Härtung) beschreibt [`SECURITY.md`](SECURITY.md).

**Version:** 1.109.15 · **Stand:** Januar 2027 · Änderungen: [`CHANGELOG.md`](CHANGELOG.md)

## 🖼️ Screenshots

| Hell (Deutsch) | Dunkel (Englisch) |
| --- | --- |
| ![Frontend hell (Deutsch)](docs/screenshots/Frontend_DE_light.jpg) | ![Frontend dunkel (Englisch)](docs/screenshots/Frontend_EN_dark.jpg) |
| ![Dashboard hell (Deutsch)](docs/screenshots/Dashboard_DE_light.jpg) | ![Dashboard dunkel (Englisch)](docs/screenshots/Dashboard_EN_dark.jpg) |

![Bildergalerie im Dunkel-Modus](docs/screenshots/A_Gallery_EN_dark.jpg)

## ✨ Was das WikiWise CMS kann

### ✍️ Inhalte pflegen
- 📄 **Seiten & Entwürfe:** Seiten anlegen, bearbeiten, duplizieren, als Entwurf speichern oder veröffentlichen – mit **fixierbarer Aktionsleiste** oben im Editor (Schalter „Oben anheften“; ebenso in Einstellungen und Menüs).
- 🖊️ **WYSIWYG-Editor:** TinyMCE 6 (lokal gebündelt – keine externen Aufrufe) inklusive Toolbar-Button für **Bildergalerie, Bild/Video, Hinweis- und Aufklapp-Blöcke** (Hinweis, Tipp, Warnung, `<details>`).
- 🖼️ **Bildergalerie:** Bilder werden beim Einfügen auf 1920 × 1080 Pixel verkleinert (passende bleiben unverändert), Darstellung als Raster oder Slideshow; große Ansicht mit **Wischen (Touch & Maus)**, Pfeilen und Tastaturbedienung.
- 📎 **Medien & interne Links:** Bilder, Videos, Audio und PDFs direkt im Editor hochladen, Medienbibliothek und interner Seiten-Link-Picker.
- ⏰ **Zeitplan & Entwurfs-Vorschau:** Seiten zeitgesteuert veröffentlichen oder zurückziehen (ganz ohne Cronjob) und unveröffentlichte Entwürfe über geheime Vorschau-Links (`/vorschau/<slug>?t=…`) teilen.
- 🗒️ **Redaktionsnotizen & Schlagworte:** Interne Notizen pro Seite (nur im Admin sichtbar) sowie zentrale Schlagwort-Verwaltung (umbenennen, zusammenführen, entfernen).
- 🌳 **Seitenbaum & Markdown:** Beliebig verschachtelbarer Baum per Drag & Drop oder Tastatur (Autosave), plus Markdown-Import (mehrere `.md`-Dateien) und Markdown-Export als ZIP. Wird eine Elternseite zum Entwurf, sind ihre Unterseiten öffentlich vorübergehend mit ausgeblendet (Menüs, Suche, Fluss, Feed und Sitemap), bis die Elternseite wieder veröffentlicht ist.
- 🕰️ **Versionen:** Bei jedem Speichern wird die vorherige Fassung automatisch abgelegt – je Seite die letzten 20 (unter **Seiten** einstellbar: global 0–500, 0 = aus), mit Datum, Benutzer und Titel; jede Fassung lässt sich mit einem Klick wiederherstellen.

### 🎨 Darstellen & Frontend
- 🧭 **Menüs & Themes:** Sprachabhängige, verschachtelbare Menüs für Header, Sidebar und Footer sowie 7 mitgelieferte Themes (`default, minimal, editorial, docs, handbuch, portfolio, tagebuch`).
- 🎨 **Farbwelten & Dark Mode:** 10 Farbwelten (inklusive eigener Farben), Hell/Dunkel-Umschalter, Hintergrundbilder und Texturen.
- 👋 **Willkommens-Karten:** Das mitgelieferte Plugin `welcome` zeigt Besuchern der Startseite eine Einladung zu WikiWise CMS (GitHub, ZIP-Download, Doku) und angemeldeten Admins die ersten Schritte.
- 🖼️ **Bildnachweis:** Das mitgelieferte Plugin `bildnachweis` setzt unten im Footer einen Link „Bildnachweise“, der ein Fenster mit Urheber, Quelle, Lizenz und Änderungshinweisen öffnet – die Angaben stehen direkt im Plugin.
- 🐦‍🔥 **Favicon:** Mitgelieferter Phönix als `favicon.ico` (16/32/48/64 px) samt Apple-Touch-Icon, zentral in allen sieben Site-Themes und im Admin eingebunden.
- 🔎 **Volltextsuche:** Eingebaute Suche im Frontend (`/suche` bzw. `/search`), optional direkt im Header; beim Sprachwechsel bleibt der Suchbegriff erhalten. Beim Tippen im Kopffeld erscheinen Live-Vorschläge. Treffer-Überschriften folgen der Menü-Beschriftung der Seite, und auf der Zielseite sind die Suchbegriffe im Artikeltext farbig markiert (erster Treffer wird angesprungen).
- 📜 **Fluss-Ansicht & Nach-oben-Knopf:** Alle veröffentlichten Seiten einer Sprache hintereinander mit Menü-Beschriftung als Überschrift (filterbar nach Schlagwort, druckbar) und optionaler Nach-oben-Knopf mit Lesefortschrittsring.
- ↔️ **Seiten-Pagination:** Vorherige/Nächste-Navigation zwischen Geschwistern in **allen** Themes (und auf Kontaktseiten), global in der Theme-Werkstatt schaltbar und pro Seite auf „Immer anzeigen“ oder „Ausblenden“ (nimmt die Seite aus der Seitenfolge) einstellbar; der Pager zeigt den Seitentitel.
- 🌍 **Mehrsprachigkeit & Sprach-Fallback:** Übersetzungsverweise, Sprachumschalter, zentrale **Übersetzungs-Übersicht** (`/admin/translations`) und optionaler Sprach-Fallback mit Hinweis-Balken.
- ✉️ **Kontaktformular:** Echte Seite je Sprache (`/kontakt`, `/contact`) mit Pflichtfeldern, Honeypot und Datenschutz-Einwilligung.
- ♿ **Barrierefreiheit & Cookie-Hinweis:** Sprunglink „Zum Inhalt springen“, Tastatur-Navigation im Seitenbaum, `prefers-reduced-motion` und Cookie-Banner mit notwendigen und optionalen Kategorien.

### 🔍 Suchmaschinen & Technik
- 🏷️ **Meta-Daten & Social Previews:** Meta-Beschreibung pro Seite (mit Zeichenzähler und automatischem Fallback), `canonical`, `hreflang`, Open Graph und Twitter Cards.
- 🔎 **SERP-Vorschau & JSON-LD:** Vorschau in der Google-Suche direkt im Seiten-Editor (Titel, Adresse und Beschreibung ziehen live nach) und strukturierte Daten (JSON-LD) für jede veröffentlichte Seite.
- 🗺️ **Sitemap & robots.txt:** Automatische `/sitemap.xml` (inklusive Sprachfassungen und Cache-Headern) sowie `/robots.txt` ohne manuelle Pflege.
- 📡 **RSS- & Atom-Feed:** Veröffentlichte Seiten je Sprache als `/feed.xml` (RSS 2.0) und `/atom.xml` (Atom 1.0), automatisch im Seitenkopf verlinkt, mit RSS-Knopf in der Werkzeugleiste (öffnet ein Fenster „Feed abonnieren“ mit Adressen zum Kopieren; unter Einstellungen → Darstellung ein-/ausblendbar) und unter Einstellungen → Extras abschaltbar.
- ↪️ **301-Weiterleitungen:** Bei Slug-Änderungen merkt sich das WikiWise CMS die alte Adresse und leitet automatisch per 301 auf die neue Seite weiter (übersichtlich verwaltbar unter `/admin/pages`).

### ⚙️ Verwalten & Sicherheit
- 👥 **Rollen & Kontosperre:** **Admin** (alles) und **Editor** (Seiten, Schlagworte, Markdown), sofort wirkende Kontosperre und Schutz des letzten Admins.
- 🛡️ **Sicherheits-Bereich & Geräteverwaltung:** Anmeldeprotokoll (`/admin/security`), Dashboard-Karte „Sicherheit“, optionales **„Angemeldet bleiben“** (einstellbare Dauer) und **„Alle Geräte abmelden“** für das sofortige Beenden aller Sitzungen.
- 📈 **Besucherstatistik (datensparsam):** Seitenaufrufe ohne Statistik-Cookies, IP-Adressen oder externe Dienste zählen – pro Browser-Sitzung höchstens einmal, mit 30-Tage-Verlauf, beliebtesten Seiten, Dashboard-Karte und Schalter unter Einstellungen → Extras.
- 📬 **Kontakt-Postfach & SMTP:** Filter (Neu/Gelesen/Beantwortet/Spam), Ungelesen-Zähler, direktes Antworten aus dem CMS, Eingangsbestätigung, Löschfrist, CSV-Export und Postfach-Karte im Dashboard; Mailversand über Hoster-SMTP (STARTTLS/SSL) oder PHP `mail()` inkl. Testmail. Per „Nur Postfach“ kann das Kontaktformular die Nachricht direkt im CMS-Postfach speichern, ohne eine Mail zu versenden.
- 🗂️ **Dateiverwaltung & Gesamtgröße:** Upload-Manager für alle Dateien mit Suche und Vorschau (inkl. Audio) sowie Dashboard-Karte zur Gesamtgröße der Installation.
- 💾 **Sicherung & Demo-Daten:** Server-Snapshots, Daten- und Komplett-Backup als ZIP, Wiederherstellung per Upload und exportierbare Demo-Archive.
- 🧩 **Integritätsprüfung der JSON-Dateien:** Alle `data/*.json` werden auf Lesbarkeit und gültiges JSON geprüft; beschädigte Dateien werden als `.kaputt`-Kopie unter `data/corrupt/` gesichert, bevor sie überschrieben werden können. Warnung im Admin, Prüfstatus unter Sicherheit und Sicherung.
- 🚧 **Offline-Modus & Erweiterungen:** Frontend für Besucher sperren bei vollem Admin-Zugriff; erweiterbar über Plugins (Actions & Filter, einzeln ein-/ausschaltbar unter Einstellungen → Plugins) und eigene Themes ohne Core-Änderungen.

## 🚀 Installation

1. Projektordner in den Webroot kopieren (z. B. `/cms-wikiwise/`).
2. Die URL im Browser öffnen. Solange kein Benutzer existiert, erscheint automatisch der Installer.
3. Seitentitel, Benutzername und Passwort (mind. 8 Zeichen) eintragen.
   Optional gleich eine Demo wählen oder anhängen – dann startest du mit
   fertigen Seiten, Menüs und Marke statt mit einer einzelnen Startseite.
   Im Ordner `demos/` liegen zwei fertige Demo-Archive:
   `wikiwise-demo-default` (ruhiger Einstieg) und `wikiwise-demo-marjan`
   mit eigenem Inhalt (“Normal ist langweilig...”). Das gewünschte Theme
   stellt man nach dem Import in der Theme-Werkstatt um – pro Theme eigene
   Archive sind nicht mehr nötig.
4. Nach dem Anlegen des ersten Admins unter `/admin/login` anmelden.

Der Installer erzeugt zusätzlich eine veröffentlichte Startseite `home` und ein
passendes Header-Menü. Danach ist er nicht mehr erreichbar.

> ⚠️ **Wenn der erste Login scheitert:** Für den Webserver muss `data/` beschreibbar
> sein. Nach dem Kopieren des Ordners gehört es oft noch dem eigenen Benutzer:
>
> ```bash
> chgrp -R www-data data
> chmod -R g+w data
> ```
>
> Der Installer prüft das vorab und meldet fehlende Rechte ausdrücklich.

## 🧭 Erste Schritte

- 📊 **Dashboard** (`/admin`): Status der Website, Seiten, Menüpunkte, Dateien, Snapshots, Benutzer, Postfach, Sicherheit und Gesamtgröße; für Admins zusätzlich PHP- und Serverinformationen.
- 📄 **Seiten** (`/admin/pages`): Liste mit Suche, Sprachfilter und Sortierung. Von hier aus neue Seiten anlegen, bearbeiten, löschen sowie Markdown importieren/exportieren, Sitemap prüfen und 301-Weiterleitungen verwalten.
- 🌍 **Übersetzungen** (`/admin/translations`): Fortschritt je Sprache, Filter für unvollständige Seiten und Direkt-Anlegen fehlender Sprachfassungen.
- 🌳 **Seitenstruktur & Menüs** (`/admin/menus`): Baum sortieren und festlegen, welche Seiten in Header, Sidebar und Footer erscheinen.
- 🏷️ **Schlagworte** (`/admin/tags`): Tags alphabetisch gruppiert verwalten; erscheint, sobald Tags vergeben sind.
- 🗂️ **Dateien** (`/admin/files`): Uploads per Drag & Drop, Suche, Vorschau (inkl. Audio) und Löschen.
- 📬 **Postfach** (`/admin/messages`): Eingehende Kontaktanfragen filtern, direkt beantworten oder als CSV exportieren.
- 🛡️ **Sicherheit** (`/admin/security`): Anmeldeprotokoll, gesperrte Zugänge, „Angemeldet bleiben“-Dauer und „Alle Geräte abmelden“.
- ⚙️ **Einstellungen** (`/admin/settings`): acht Tabs für Allgemein, Darstellung, Farben/Hintergrund, Sprachen, Kontakt, Extras, Plugins und die **Theme-Werkstatt** (Theme-Umstellung, Kopieren und Bearbeiten eigener Themes).
- 💾 **Sicherung** (`/admin/backups`): Snapshots, ZIP-Backups und Demo-Daten.
- 👁️ **Seite ansehen**: öffnet das Frontend; angemeldete Nutzer sehen auch Entwürfe und einen Bearbeiten-Link.

## 👥 Rollen

| Rolle | Rechte |
|---|---|
| **Admin** | Alle Bereiche: Seiten, Übersetzungen, Schlagworte, Menüs, Benutzer, Dateien, Postfach, Sicherheit, Einstellungen, Sicherung |
| **Editor** | Seiten anlegen/bearbeiten/löschen, Übersetzungen, Schlagworte, Markdown-Import/-Export; kein Zugriff auf Menüs, Benutzer, Dateien, Postfach, Sicherheit, Einstellungen oder Sicherung |

Admins können nicht gesperrt werden, der letzte Admin und das eigene Konto können
nicht gelöscht werden. Eine Sperre wirkt sofort, auch für laufende Sitzungen.

## 🎨 Frontend

Der Header enthält Logo, Seitentitel, Slogan und das Header-Menü. Rechts sitzen die
Werkzeuge: Suchfeld, Fluss-Ansicht, Hell/Dunkel, Farbwelt, RSS-Feed, Sprachumschalter
(bei mehreren aktiven Sprachen) und – angemeldet – der Admin-Link, jedes Werkzeug kann separat deaktiviert werden. Die Seitenleiste
zeigt das Sidebar-Menü; angemeldete Admins sehen dort den kompletten Seitenbaum und
können ihn direkt bearbeiten. Der Footer nimmt das flache Footer-Menü, den
Copyright-Text und optional den Cookie-Button auf. Header, Inhalt und Footer stehen
in einem Rahmen mit einstellbarer Gesamtbreite (Standard 1500 px), damit das Layout
auf breiten Fenstern nicht zu weit auseinanderläuft.

Unten rechts erscheint beim Scrollen ein runder Nach-oben-Knopf; sein Rand zeigt den
Lesefortschritt der Seite. Abschaltbar unter **Einstellungen → Darstellung**.

Farbwelt und Hell/Dunkel werden pro Browser gemerkt; die Seitenleiste speichert ihren
Zustand getrennt für Desktop und Phone.

## 🖼️ Themes

Themes liegen unter `themes/<name>/` mit einem `site/`-Ordner und optional `admin/`.
Fehlt eine Template-Datei, wird automatisch die Variante aus `themes/default/`
verwendet – ein Theme muss also nur die Dateien mitbringen, die es wirklich ändert.

| Theme | Charakter |
|---|---|
| `default` | Klassisches Layout mit Artikel, Tags, Sidebar, Cookie-Banner und Vorherige/Nächste-Navigation |
| `minimal` | Breadcrumb, Karten-Grid der direkten Unterseiten und Vorherige/Nächste-Navigation zwischen Geschwistern |
| `editorial` | Magazin-Look mit Lesezeit und Vorherige/Nächste-Navigation |
| `docs` | Dokumentation mit automatischem Inhaltsverzeichnis, Scroll-Spy und Vorherige/Nächste-Navigation |
| `handbuch` | Ruhiger Handbuch-Look: Kopfzeile mit Lesezeit und Stand, Inhaltsverzeichnis mit Scroll-Spy und Vorherige/Nächste-Navigation |
| `portfolio` | Bilder zuerst: großes Kopfbild, Galerie, Unterseiten-Karten mit Vorschaubild und Vorherige/Nächste-Navigation |
| `tagebuch` | Tagebuch-Look: Serif-Lesekarte, Datum und Lesezeit in der Kopfzeile, Weiterreisen zwischen Geschwistern gleichen Themes |

Die Vorherige/Nächste-Navigation (Pagination) ist in allen sieben Themes sowie auf Kontaktseiten verfügbar: Der globale Schalter „Vorherige/Nächste Seite anzeigen“ steht in der **Theme-Werkstatt** (`Einstellungen → Theme-Werkstatt`, direkt unter den Theme-Karten), pro Seite überschreibt das Feld „Pagination“ neben „Theme für diese Seite“ im Seitenformular die Einstellung.

Die Auswahl erfolgt in der **Theme-Werkstatt** (Einstellungen). Eine Demo startet im `default`-Theme; das gewünschte Theme stellt man danach dort um.
Nach Bedarf können einzelne Seiten gezielt auf ein bestimmtes Theme eingestellt werden.

## 🌍 Mehrsprachigkeit

Jede Seite gehört zu genau einer Sprache; im Seitenformular wird je weiterer Sprache
der Slug der Übersetzung hinterlegt. Die **Übersetzungs-Übersicht** (`/admin/translations`)
zeigt auf einen Blick, welche Seiten in welcher Sprache noch fehlen, und legt fehlende
Fassungen mit einem Klick verknüpft an.

Der Sprachumschalter springt auf die veröffentlichte Übersetzung, sonst auf die
Startseite der Zielsprache. Optional lässt sich unter **Einstellungen → Sprachen** ein
**Sprach-Fallback** aktivieren: Dann bleiben unübersetzte Seiten über Menüs und Links
mit einem Hinweis-Balken in der Originalsprache lesbar.

Enthalten sind acht Sprachen: Deutsch, Englisch, Russisch, Spanisch, Französisch,
Japanisch, Koreanisch und vereinfachtes Chinesisch. Eine weitere Sprache wird als
`lang/<code>.php` angelegt und anschließend in den Einstellungen aktiviert.

## 🔍 Suchmaschinen & Weiterleitungen

Die Punkte zu Meta-Daten, SERP-Vorschau & JSON-LD, Sitemap/robots.txt, Feed und 301-Weiterleitungen stehen zusammengefasst oben unter **„Was das WikiWise CMS kann“ → „Suchmaschinen & Technik“**.

## 💾 Backup & Wiederherstellung

Den Ordner `data/` zu kopieren oder zu zippen sichert alle Inhalte, Benutzer,
Einstellungen und Uploads. Bequemer geht es unter **Admin → Sicherung**:

- 📸 **Snapshot erstellen**: ZIP in `data/snapshots/`; die letzten 20 bleiben erhalten.
- ♻️ **Snapshot wiederherstellen**: ersetzt Inhalte und Uploads, vorher wird automatisch ein Sicherheits-Snapshot angelegt und bei Schreibfehlern zurückgerollt.
- 📦 **Daten-Backup**: ZIP von `data/` zum Herunterladen.
- 🧳 **Komplett-Backup**: ZIP des gesamten Projektordners für Umzug oder Notfall.
- ⬆️ **Wiederherstellung per Upload**: spielt ein `wikiwise-backup-*.zip` ein (max. 256 MB).
- 🎁 **Demo-Daten**: exportiert die eigene Installation als Demo-Archiv – mit frei wählbarem Namen (Vorschlag `wikiwise-demo-<theme>.zip`), Seiten, Menüs, Titel, Slogan, Logo, Aussehen und standardmäßig nur den verwendeten Uploads, aber ohne Benutzerkonten. Vor dem Export zeigt die Seite Theme, Seitenzahl, Dateigröße und die größten Dateien; der Knopf **README-Seiten aktualisieren** holt `README.md` und `README_features.md` (Deutsch) sowie `README.en.md` und `README_features.en.md` (Englisch) zuerst aus dem Installationsordner (sonst aus dem öffentlichen GitHub-Repo; die Kopie landet unter `data/readme-cache/`), aktualisiert die Seiten `cms-readme`, `readme-features`, `cms-readme-en` und `readme-features-en` und legt fehlende Seiten an; relative `.md`-Links zeigen danach auf passende CMS-Seiten oder das GitHub-Repo. Einspielbar beim ersten Start, im Dashboard oder unter Sicherung; die zwei mitgelieferten Archive in `demos/` (`wikiwise-demo-default`, `wikiwise-demo-marjan`) erscheinen dabei als Auswahlliste. Abschaltbar unter **Einstellungen → Extras**, wenn die Seite steht.

Beim Einspielen bleiben Laufzeit- und Zugangsdaten (`ratelimit.json`, `login-log.json`,
`remember.json`, `preview.json`, `stats.json`, `mail.json` und `uploads/.htaccess`) immer unangetastet.
Aktive Dateitypen (PHP, HTML, JavaScript, SVG usw.), unsichere Pfade, Symlinks und
übergroße Archive werden abgelehnt. Fehlt im Archiv ein `uploads/`-Ordner, bleiben
die vorhandenen Uploads erhalten.

Snapshots liegen auf derselben Festplatte und schützen nicht vor Server- oder
Plattenverlust – die ZIP-Downloads sind die eigentliche Notfall-Absicherung.

## 🚧 Offline-Modus

Unter **Einstellungen → Allgemein → Seite offline** lässt sich das Frontend für
Besucher sperren. Öffentliche Seiten antworten dann mit HTTP 503 und einer kurzen
Offline-Seite; Assets wie CSS und Uploads bleiben erreichbar. Adminbereich, Login und
Einstellungen funktionieren weiter, angemeldete Nutzer sehen das Frontend als
Vorschau. Zum Freischalten den Schalter wieder ausschalten (grün = online, rot = offline).

## 📝 Markdown

Unter **Seiten** lassen sich mehrere `.md`-Dateien gleichzeitig importieren
(max. 1 MB je Datei, 50 Dateien). Dateiname wird zu Titel und Slug, jede Datei wird
als Entwurf in der Standardsprache angelegt; YAML-Front-Matter wird entfernt. Der
Export liefert ein ZIP mit einer `.md`-Datei pro Seite inklusive Front-Matter.

## ⚙️ Anforderungen

- PHP 8.1+ (7.4+ möglich)
- `ext-dom` (HTML-Bereinigung, Markdown), `ext-mbstring` (UTF-8), `ext-zip` (Backups, Export), `ext-fileinfo` (MIME-Prüfung)
- Apache mit `mod_rewrite` oder `FallbackResource`
- Schreibrechte auf `data/` und `data/uploads/`

## 🛡️ Sicherheit

Seiteninhalte laufen vor dem Speichern und beim Lesen durch eine serverseitige
HTML-Allowlist. Aktive Elemente (`script`, `style`, `object`, `embed`, `svg`,
Formulare), Event-Handler und gefährliche URLs werden entfernt. Iframes sind auf
bekannte Video-Anbieter beschränkt; weitere Hosts lassen sich über den Filter
`page_html_iframe_hosts` ergänzen.

Hinzu kommen CSRF-Token in allen Admin-Formularen, `password_hash()` für Passwörter,
ein Login-Rate-Limit (5 Fehlversuche pro IP in 15 Minuten), ein Anmeldeprotokoll mit
gehashten IPs, Split-Token-Cookies für „Angemeldet bleiben“, sofortiges Abmelden aller
Geräte und eine `.htaccess`, die `data/` sperrt und in `uploads/` die Ausführung
aktiver Formate verhindert. SMTP-Zugangsdaten liegen getrennt in `data/mail.json`
(0600) und werden weder in Sicherungen noch in Demo-Exporten aufgenommen.

TinyMCE ist lokal als 6.8.5 gebündelt und gepatcht; die 6.x-Reihe erhält keine
Sicherheitsupdates mehr. Die serverseitige Allowlist ist deshalb die eigentliche
Sicherheitsgrenze. Details und Restrisiko: [`SECURITY.md`](SECURITY.md).

## 📏 Grenzen

| Bereich | Limit |
|---|---|
| Editor-Upload | nur durch `upload_max_filesize` / `post_max_size` begrenzt |
| Dateimanager | nur durch `upload_max_filesize` / `post_max_size` begrenzt |
| Backup-Upload | 256 MB, 5.000 Dateien, 2 GB entpackt |
| Markdown-Import | 50 Dateien, 1 MB je Datei |
| Medienbibliothek im Editor | 200 Einträge |
| Schlagworte | 50 Zeichen, 30 je Seite |
| Seiten-Versionen | 20 je Seite (einstellbar 0–500) |
| Snapshots | 20 Stück |

Weitere Eigenheiten (etwa verwaiste Unterseiten nach dem Umbenennen eines Slugs)
stehen in [`README_features.md`](README_features.md#25-voraussetzungen--grenzen).

## 🧩 Erweiterungen

- **Themes:** neuer Ordner unter `themes/<name>/`; nur abweichende Templates anlegen, der Rest fällt auf `default` zurück.
- **Plugins:** Unterordner in `plugins/` mit `plugin.php`, standardmäßig beim Start geladen und unter **Einstellungen → Plugins** einzeln ein-/ausschaltbar (aus = wird nicht geladen, Dateien und Schalter bleiben erhalten). Optional beschreibt `plugins/<name>/plugin.json` Name und Beschreibung (auch mehrsprachig).
  - Actions: `page_saved`, `page_deleted`, `user_saved`, `user_deleted`, `menus_saved`, `settings_saved`, `pages_reordered`, `site_footer_after`
  - Filter: `site_footer_text`, `page_content`, `admin_editor_config`, `admin_files_config`, `page_html_iframe_hosts`, `gallery_max_width`, `gallery_max_height`, `gallery_max_pixels`, `page_revisions_limit`, `feed_limit`, `update_repo`, `demo_readme_github_base`, `demo_readme_github_blob_base`

Ein minimales Plugin:

```php
<?php
declare(strict_types=1);

add_filter('site_footer_text', function (string $text): string {
    return $text . ' · Mein Zusatz';
});
```

## 🏷️ Version

Die aktuelle Version steht zentral als `WIKIWISE_VERSION` in `app/bootstrap.php` und
wird unten in der Admin-Sidebar angezeigt. Sie folgt [SemVer](https://semver.org/lang/de/):
Major für inkompatible Änderungen, Minor für neue Funktionen, Patch für Fehlerbehebungen.
Die Versionsgeschichte steht in [`CHANGELOG.md`](CHANGELOG.md) (Keep a Changelog).

## 📄 Lizenz

Dieses Projekt steht unter der [MIT-Lizenz](LICENSE.md).
Eingebundene Drittkomponente: TinyMCE 6.8.5 (ebenfalls MIT, siehe [`assets/tinymce/license.txt`](assets/tinymce/license.txt)).
