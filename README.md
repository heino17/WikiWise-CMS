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
- Einstellungen (Seitentitel, Startseite, Sprache, Theme)
- Theme-Switcher (`themes/<name>/`)
- Plugins/Hooks (Actions & Filter)
- Mehrsprachigkeit (Seiten pro Sprache, Übersetzungs-Links, Sprachumschalter)
- Backup als ZIP-Download von `data/` oder als Komplett-Backup (gesamter Ordner)
- Mehrsprachigkeit mit Sprachumschalter (Frontend + Backend)

## Anforderungen
- PHP 8.1+ (7.4+ möglich)
- Apache mit mod_rewrite oder FallbackResource
- Schreibrechte auf `data/`

## Installation
1. Dateien in den Webroot kopieren (z. B. `/cms-wikiwise/`).
2. URL öffnen → Installer legt den ersten Admin an.
3. Anmelden unter `/admin/login`.

## Backup
Den Ordner `data/` kopieren/zippen — das ist die gesamte Datenbank (Inhalte, Benutzer, Einstellungen, Uploads).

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
- **Themes:** neuer Ordner unter `themes/<name>/site` und `themes/<name>/admin`.
- **Plugins:** Unterordner in `plugins/` mit `plugin.php`. Hooks: `page_saved`, `page_deleted`, `user_saved`, `user_deleted`, `menus_saved`, `settings_saved`; Filter: `site_footer_text`.

## Lizenz
MIT
EOF