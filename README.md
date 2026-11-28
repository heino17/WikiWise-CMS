# WikiWise CMS

Leichtgewichtiges, dateibasiertes CMS in PHP (keine Datenbank).

## Anforderungen
- PHP 8.1+ (7.4+ möglich)
- Apache mit mod_rewrite (oder nginx mit angepasster Config)
- Schreibrechte auf `data/`

## Installation
1. Dateien in den Webroot kopieren.
2. Im Browser die URL öffnen – der Installer legt den ersten Admin an.
3. Anmelden unter `/admin/login`.

## Backup
Den Ordner `data/` kopieren (oder zippen). Das ist die gesamte Datenbank.

## Struktur
Siehe `app/`, `themes/`, `assets/`, `data/`.

## nginx (optional)
Falls nginx statt Apache: `data/` und `app/` blockieren und alles an `index.php` routen. Siehe Kirby/nginx-Beispiele.

## Lizenz
MIT
