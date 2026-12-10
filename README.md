# WikiWise CMS

Leichtgewichtiges, dateibasiertes CMS in PHP — **keine Datenbank**.  
Alles liegt in einem Hauptordner; Kopieren des Ordners = Backup.

## Features (Phase 1–3)
- Installer beim ersten Aufruf (erster Admin)
- Login/Logout, Session-Sicherheit, Rollen (Admin/Editor)
- Seiten erstellen/bearbeiten mit **TinyMCE 6** (WYSIWYG, lokal gebündelt)
- Bild-, Video- und PDF-Upload direkt im Editor
- Medienbibliothek aus `data/uploads/` und interner Seiten-Link-Picker im Editor
- Admin-Menü **Dateien** für allgemeine Uploads (mehrere Dateien, Suche, Löschen)
- **Markdown-Import** unter „Seiten“: mehrere `.md`-Dateien als Entwürfe, Dateiname = Titel und Slug
- Serverseitige HTML-Allowlist für Seiteninhalte (entfernt Skripte, Event-Handler und gefährliche URLs)
- Entwurf/Veröffentlicht, Vorschau
- Benutzerverwaltung (nur Admin)
- Menüs (Header/Footer/Sidebar, verschachtelbar)
- Einstellungen (Seitentitel, Slogan unter dem Titel, Startseite, Sprache, Theme)
- **Offline-Schalter**: Frontend für Besucher sperren (HTTP 503); Adminbereich und Login bleiben erreichbar, angemeldete Nutzer sehen die Seite als Vorschau
- Theme-Switcher (`themes/<name>/`)
- Plugins/Hooks (Actions & Filter)
- Mehrsprachigkeit (Seiten pro Sprache, Übersetzungs-Links, Sprachumschalter)
- Backup als ZIP-Download von `data/` oder als Komplett-Backup (gesamter Ordner)
- Admin-Menü **Sicherung**: Server-Snapshots erstellen/wiederherstellen/löschen und Daten-Backups per Upload zurückspielen
- Mehrsprachigkeit mit Sprachumschalter (Frontend + Backend)

## Anforderungen
Für den vollen Funktionsumfang:
- PHP 8.1+ (7.4+ möglich)
- `ext-dom` (HTML-Sanitizing, Markdown-Import)
- `ext-mbstring` (UTF-8, Zeichenkürzung)
- `ext-zip` (Backup-Funktion, Markdown-ZIP-Export)
- Apache mit `mod_rewrite` oder `FallbackResource`
- Schreibrechte auf `data/`

## Installation
1. Dateien in den Webroot kopieren (z. B. `/cms-wikiwise/`).
2. URL öffnen → Installer legt den ersten Admin an.
3. Anmelden unter `/admin/login`.

## Backup und Wiederherstellung
Den Ordner `data/` kopieren/zippen — das ist die gesamte Datenbank (Inhalte, Benutzer, Einstellungen, Uploads).

Unter **Admin → Sicherung** gibt es drei Wege:

- **Snapshot erstellen**: legt sofort eine ZIP-Datei in `data/snapshots/` an. Die letzten 20 Snapshots bleiben erhalten; alte werden automatisch entfernt.
- **Snapshot wiederherstellen**: ersetzt Seiten, Benutzer, Menüs, Einstellungen und Uploads. Vorher wird automatisch ein Sicherheits-Snapshot des aktuellen Stands angelegt. Schlägt das Schreiben fehl, wird daraus zurückgerollt.
- **Wiederherstellung (Daten)**: lädt ein vorhandenes `wikiwise-backup-*.zip` hoch und spielt es ein. Das Archiv darf mit `data/`-Präfix oder direkt mit den Dateien gepackt sein.

Beim Einspielen bleiben `ratelimit.json` (aktuelle Login-Sperren) und `uploads/.htaccess` immer erhalten. Enthält ein Archiv keinen `uploads/`-Ordner, bleiben die vorhandenen Uploads unangetastet. Aktive Dateitypen (PHP, HTML, JavaScript, SVG usw.) sowie unsichere Pfade, Symlinks und übergroße Archive werden abgelehnt. Nach einer Wiederherstellung wird die aktuelle Sitzung gegen die neue Benutzerliste geprüft; fehlt der Benutzer, ist eine erneute Anmeldung nötig.

Snapshots liegen auf derselben Festplatte und schützen nicht gegen Server- oder Plattenverlust. Die ZIP-Downloads bleiben die Absicherung für den Notfall.

## Offline-Modus
Unter **Admin → Einstellungen → Seite offline** lässt sich das Frontend für Besucher sperren. Alle öffentlichen Seiten antworten dann mit HTTP 503 und einer kurzen Offline-Seite; Assets wie CSS und Uploads bleiben erreichbar. Adminbereich, Login und Einstellungen funktionieren weiter, und angemeldete Nutzer sehen das Frontend als Vorschau. Zum Freischalten den Schalter einfach wieder ausschalten (grün = online, rot = offline).

## Sicherheit
Seiteninhalte werden vor dem Speichern und beim Lesen serverseitig durch eine
HTML-Allowlist bereinigt. Aktive Elemente (`script`, `style`, `object`, `embed`,
`svg`, Formulare), Event-Handler, `data-mce-*`-Attribute und gefährliche URLs
werden entfernt. Erlaubte Iframes sind auf bekannte Video-Anbieter beschränkt;
eigene Hosts lassen sich über den Filter `page_html_iframe_hosts` ergänzen.

TinyMCE ist lokal als 6.8.5 gebündelt. Die 6.x-Reihe erhält keine
Sicherheitsupdates mehr; die serverseitige Allowlist ist deshalb die
eigentliche Sicherheitsgrenze. Details und offene Punkte stehen in
[`SECURITY.md`](SECURITY.md).

Der Markdown-Import escaped rohes HTML, erlaubt bei Links/Bildern nur
`http(s)`, `mailto`, `tel` und relative Ziele und übergibt das erzeugte HTML
ebenfalls an die serverseitige Allowlist.

## Erweiterungen
- **Themes:** neuer Ordner unter `themes/<name>/` (z. B. `themes/minimal/`). Nur abweichende Templates (z. B. `site/layout.php`, `site/page.php`) müssen angelegt werden; fehlende Dateien fallen automatisch auf `themes/default/` zurück.
- **Plugins:** Unterordner in `plugins/` mit `plugin.php`. Hooks: `page_saved`, `page_deleted`, `user_saved`, `user_deleted`, `menus_saved`, `settings_saved`; Filter: `site_footer_text`.

## Lizenz
MIT
EOF