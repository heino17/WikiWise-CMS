# WikiWise CMS

Ein leichtgewichtiges, dateibasiertes CMS in purem PHP — **ohne Datenbank**.
Alle Inhalte, Benutzer und Einstellungen liegen in einem einzigen Ordner. Kopieren
des Ordners ist damit ein vollständiges Backup, und ein Umzug auf einen anderen
Server ist ein Dateikopiervorgang.

> **Ausführliche Dokumentation:** Jede Funktion und ihre Bedienung im Detail steht in
> [`README_features.md`](README_features.md). Das Sicherheitsmodell beschreibt
> [`SECURITY.md`](SECURITY.md).

**Version:** 1.31.7 · **Stand:** Dezember 2026 · Änderungen: [`CHANGELOG.md`](CHANGELOG.md)

## Was WikiWise kann

**Inhalte pflegen**
- Seiten anlegen, bearbeiten, duplizieren, als Entwurf speichern oder veröffentlichen
- WYSIWYG-Editor (TinyMCE 6, lokal gebündelt – keine externen Aufrufe)
- Bilder, Videos, Audio und PDFs direkt im Editor hochladen, Medienbibliothek und interner Seiten-Link-Picker
- Schlagworte pro Seite, zentral umbenennen, zusammenführen und entfernen
- Seitenbaum per Drag & Drop oder Tastatur umsortieren (Autosave), beliebige Verschachtelung
- Markdown-Import (mehrere `.md`-Dateien) und Markdown-Export als ZIP

**Darstellen**
- Menüs für Header, Sidebar und Footer, sprachabhängig und verschachtelbar
- 4 mitgelieferte Themes: `default`, `minimal`, `editorial`, `docs`
- 8 Farbwelten plus eigene Farben, Hell/Dunkel-Umschalter, Hintergrundbilder, Texturen
- Fluss-Ansicht: alle veröffentlichten Seiten einer Sprache hintereinander, filterbar nach Schlagwort, druckbar
- Cookie-Hinweis mit notwendigen und optionalen Kategorien
- Optionaler Nach-oben-Knopf im Frontend mit Fortschrittsring (erscheint beim Scrollen, Einstellungen → Darstellung)
- Mehrsprachige Seiten mit Übersetzungsverweisen und Sprachumschalter
- Kontaktformular als echte Seite je Sprache (`/kontakt`, `/contact`), mit Pflichtfeldern und Datenschutz-Einwilligung
- Bildergalerie im Editor: Bilder werden beim Einfügen auf 1920 × 1080 Pixel verkleinert (was schon passt, bleibt unverändert), als Raster oder Slideshow; große Ansicht mit Pfeilen und Tastaturbedienung
- Postfach-Karte im Dashboard mit ungelesenen Nachrichten, Gesamtzahl und Spam-Anteil

**Verwalten**
- Rollen: **Admin** (alles) und **Editor** (Seiten, Schlagworte, Markdown)
- Benutzerverwaltung mit Kontosperre und Schutz des letzten Admins
- Dateiverwaltung für alle Uploads inklusive Vorschau und Suche
- Einstellungen für Titel, Slogan, Logo, Startseite, Layoutbreiten, Theme, Sprachen und Extras
- Sicherung: Server-Snapshots, Daten- und Komplett-Backup als ZIP, Wiederherstellung per Upload
- Offline-Schalter: Frontend für Besucher gesperrt, Adminbereich und Vorschau bleiben nutzbar
- Kontakt-Postfach mit Filtern (Neu/Gelesen/Beantwortet/Spam), Ungelesen-Zähler, Antworten direkt aus dem CMS, Eingangsbestätigung, Löschfrist und CSV-Export
- Mailversand über Hoster-SMTP (STARTTLS/SSL) oder PHP `mail()`, inklusive Testmail
- Erweiterbar über Plugins mit Actions und Filtern, eigene Themes ohne Core-Änderungen

## Installation

1. Projektordner in den Webroot kopieren (z. B. `/cms-wikiwise/`).
2. Die URL im Browser öffnen. Solange kein Benutzer existiert, erscheint automatisch der Installer.
3. Seitentitel, Benutzername und Passwort (mind. 8 Zeichen) eintragen.
   Optional gleich eine Demo wählen oder anhängen – dann startest du mit
   fertigen Seiten, Menüs und Marke statt mit einer einzelnen Startseite.
4. Nach dem Anlegen des ersten Admins unter `/admin/login` anmelden.

Der Installer erzeugt zusätzlich eine veröffentlichte Startseite `home` und ein
passendes Header-Menü. Danach ist er nicht mehr erreichbar.

**Wenn der erste Login scheitert:** Für den Webserver muss `data/` beschreibbar
sein. Nach dem Kopieren des Ordners gehört es oft noch dem eigenen Benutzer:

```bash
chgrp -R www-data data
chmod -R g+w data
```

Der Installer prüft das vorab und meldet fehlende Rechte ausdrücklich.

## Erste Schritte

- **Dashboard** (`/admin`): Status der Website, Anzahl Seiten, Menüpunkte, Dateien, Snapshots und Benutzer; für Admins zusätzlich PHP- und Serverinformationen.
- **Seiten** (`/admin/pages`): Liste mit Suche, Sprachfilter und Sortierung. Von hier aus neue Seiten anlegen, bearbeiten, löschen sowie Markdown importieren und exportieren.
- **Seitenstruktur & Menüs** (`/admin/menus`): Baum sortieren und festlegen, welche Seiten in Header, Sidebar und Footer erscheinen.
- **Schlagworte** (`/admin/tags`): Tags alphabetisch gruppiert verwalten; erscheint, sobald Tags vergeben sind.
- **Dateien** (`/admin/files`): Uploads per Drag & Drop, Suche, Vorschau und Löschen.
- **Einstellungen** (`/admin/settings`): fünf Tabs für Allgemein, Darstellung, Farben/Hintergrund, Sprachen und Extras.
- **Sicherung** (`/admin/backups`): Snapshots und ZIP-Backups.
- **Seite ansehen**: öffnet das Frontend; angemeldete Nutzer sehen auch Entwürfe und einen Bearbeiten-Link.

## Rollen

| Rolle | Rechte |
|---|---|
| **Admin** | Alle Bereiche: Seiten, Schlagworte, Menüs, Benutzer, Dateien, Einstellungen, Sicherung |
| **Editor** | Seiten anlegen/bearbeiten/löschen, Schlagworte, Markdown-Import/-Export; kein Zugriff auf Menüs, Benutzer, Dateien, Einstellungen oder Sicherung |

Admins können nicht gesperrt werden, der letzte Admin und das eigene Konto können
nicht gelöscht werden. Eine Sperre wirkt sofort, auch für laufende Sitzungen.

## Frontend

Der Header enthält Logo, Seitentitel, Slogan und das Header-Menü. Rechts sitzen die
Werkzeuge: Fluss-Ansicht, Hell/Dunkel, Farbwelt, Sprachumschalter (bei mehreren
aktiven Sprachen) und – angemeldet – der Admin-Link. Die Seitenleiste zeigt das
Sidebar-Menü; angemeldete Admins sehen dort den kompletten Seitenbaum und können ihn
direkt bearbeiten. Der Footer nimmt das flache Footer-Menü, den Copyright-Text und
optional den Cookie-Button auf.

Unten rechts erscheint beim Scrollen ein runder Nach-oben-Knopf; sein Rand zeigt den
Lesefortschritt der Seite. Abschaltbar unter **Einstellungen → Darstellung**.

Farbwelt und Hell/Dunkel werden pro Browser gemerkt; die Seitenleiste speichert ihren
Zustand getrennt für Desktop und Phone.

## Themes

Themes liegen unter `themes/<name>/` mit einem `site/`-Ordner und optional `admin/`.
Fehlt eine Template-Datei, wird automatisch die Variante aus `themes/default/`
verwendet – ein Theme muss also nur die Dateien mitbringen, die es wirklich ändert.

| Theme | Charakter |
|---|---|
| `default` | Klassisches Layout mit Artikel, Tags, Sidebar und Cookie-Banner |
| `minimal` | Breadcrumb und Karten-Grid der direkten Unterseiten |
| `editorial` | Magazin-Look mit Lesezeit und Vorherige/Nächste-Navigation |
| `docs` | Dokumentation mit automatischem Inhaltsverzeichnis und Scroll-Spy |

Die Auswahl erfolgt unter **Einstellungen → Darstellung**.

## Mehrsprachigkeit

Jede Seite gehört zu genau einer Sprache; im Seitenformular wird je weiterer Sprache
der Slug der Übersetzung hinterlegt. Der Sprachumschalter springt auf die
veröffentlichte Übersetzung, sonst auf die Startseite der Zielsprache. Menüs,
Sidebar, Fluss und Schlagworte werden nach der aktuellen Sprache gefiltert.

Aktuell sind Deutsch und Englisch enthalten. Eine weitere Sprache wird als
`lang/<code>.php` angelegt und anschließend in den Einstellungen aktiviert.

## Backup und Wiederherstellung

Den Ordner `data/` zu kopieren oder zu zippen sichert alle Inhalte, Benutzer,
Einstellungen und Uploads. Bequemer geht es unter **Admin → Sicherung**:

- **Snapshot erstellen**: ZIP in `data/snapshots/`; die letzten 20 bleiben erhalten.
- **Snapshot wiederherstellen**: ersetzt Inhalte und Uploads, vorher wird automatisch ein Sicherheits-Snapshot angelegt und bei Schreibfehlern zurückgerollt.
- **Daten-Backup**: ZIP von `data/` zum Herunterladen.
- **Komplett-Backup**: ZIP des gesamten Projektordners für Umzug oder Notfall.
- **Wiederherstellung per Upload**: spielt ein `wikiwise-backup-*.zip` ein (max. 256 MB).
- **Demo-Daten**: exportiert die eigene Installation als Demo-Archiv – mit Seiten, Menüs, Titel, Slogan, Logo, Uploads und Aussehen, aber ohne Benutzerkonten. Einspielbar beim ersten Start, im Dashboard oder unter Sicherung; Archive in `demos/` erscheinen dabei als Auswahlliste. Abschaltbar unter **Einstellungen → Extras**, wenn die Seite steht.

Beim Einspielen bleiben `ratelimit.json`, `login-log.json` und `uploads/.htaccess` immer erhalten.
Aktive Dateitypen (PHP, HTML, JavaScript, SVG usw.), unsichere Pfade, Symlinks und
übergroße Archive werden abgelehnt. Fehlt im Archiv ein `uploads/`-Ordner, bleiben
die vorhandenen Uploads unangetastet.

Snapshots liegen auf derselben Festplatte und schützen nicht vor Server- oder
Plattenverlust – die ZIP-Downloads sind die eigentliche Notfall-Absicherung.

## Offline-Modus

Unter **Einstellungen → Allgemein → Seite offline** lässt sich das Frontend für
Besucher sperren. Öffentliche Seiten antworten dann mit HTTP 503 und einer kurzen
Offline-Seite; Assets wie CSS und Uploads bleiben erreichbar. Adminbereich, Login und
Einstellungen funktionieren weiter, angemeldete Nutzer sehen das Frontend als
Vorschau. Zum Freischalten den Schalter wieder ausschalten (grün = online, rot = offline).

## Markdown

Unter **Seiten** lassen sich mehrere `.md`-Dateien gleichzeitig importieren
(max. 1 MB je Datei, 50 Dateien). Dateiname wird zu Titel und Slug, jede Datei wird
als Entwurf in der Standardsprache angelegt; YAML-Front-Matter wird entfernt. Der
Export liefert ein ZIP mit einer `.md`-Datei pro Seite inklusive Front-Matter.

## Anforderungen

- PHP 8.1+ (7.4+ möglich)
- `ext-dom` (HTML-Bereinigung, Markdown), `ext-mbstring` (UTF-8), `ext-zip` (Backups, Export), `ext-fileinfo` (MIME-Prüfung)
- Apache mit `mod_rewrite` oder `FallbackResource`
- Schreibrechte auf `data/` und `data/uploads/`

## Sicherheit

Seiteninhalte laufen vor dem Speichern und beim Lesen durch eine serverseitige
HTML-Allowlist. Aktive Elemente (`script`, `style`, `object`, `embed`, `svg`,
Formulare), Event-Handler und gefährliche URLs werden entfernt. Iframes sind auf
bekannte Video-Anbieter beschränkt; weitere Hosts lassen sich über den Filter
`page_html_iframe_hosts` ergänzen.

Hinzu kommen CSRF-Token in allen Admin-Formularen, `password_hash()` für Passwörter,
ein Login-Rate-Limit (5 Versuche pro IP in 15 Minuten), gehärtete Session-Cookies und
eine `.htaccess`, die `data/` sperrt und in `uploads/` die Ausführung aktiver Formate
verhindert. SMTP-Zugangsdaten liegen getrennt in `data/mail.json` (0600) und werden
weder in Sicherungen noch in Demo-Exporten aufgenommen.

TinyMCE ist lokal als 6.8.5 gebündelt und gepatcht; die 6.x-Reihe erhält keine
Sicherheitsupdates mehr. Die serverseitige Allowlist ist deshalb die eigentliche
Sicherheitsgrenze. Details und Restrisiko: [`SECURITY.md`](SECURITY.md).

## Grenzen

| Bereich | Limit |
|---|---|
| Editor-Upload | nur durch `upload_max_filesize` / `post_max_size` begrenzt |
| Dateimanager | nur durch `upload_max_filesize` / `post_max_size` begrenzt |
| Backup-Upload | 256 MB, 5.000 Dateien, 2 GB entpackt |
| Markdown-Import | 50 Dateien, 1 MB je Datei |
| Medienbibliothek im Editor | 200 Einträge |
| Schlagworte | 50 Zeichen, 30 je Seite |
| Snapshots | 20 Stück |

Weitere Eigenheiten (etwa verwaiste Unterseiten nach dem Umbenennen eines Slugs)
stehen in [`README_features.md`](README_features.md#23-voraussetzungen--grenzen).

## Erweiterungen

- **Themes:** neuer Ordner unter `themes/<name>/`; nur abweichende Templates anlegen, der Rest fällt auf `default` zurück.
- **Plugins:** Unterordner in `plugins/` mit `plugin.php`, wird beim Start automatisch geladen.
  - Actions: `page_saved`, `page_deleted`, `user_saved`, `user_deleted`, `menus_saved`, `settings_saved`, `pages_reordered`
  - Filter: `site_footer_text`, `admin_editor_config`, `admin_files_config`, `page_html_iframe_hosts`

Ein minimales Plugin:

```php
<?php
declare(strict_types=1);

add_filter('site_footer_text', function (string $text): string {
    return $text . ' · Mein Zusatz';
});
```

## Version

Die aktuelle Version steht zentral als `WIKIWISE_VERSION` in `app/bootstrap.php` und
wird unten in der Admin-Sidebar angezeigt. Sie folgt [SemVer](https://semver.org/lang/de/):
Major für inkompatible Änderungen, Minor für neue Funktionen, Patch für Fehlerbehebungen.
Die Versionsgeschichte steht in [`CHANGELOG.md`](CHANGELOG.md) (Keep a Changelog).

## Lizenz

MIT
