# Plugins

Jeder Unterordner mit einer `plugin.php` ist ein Plugin. Unter Einstellungen → Plugins
lässt sich jedes Plugin einzeln ein- und ausschalten (Standard: an). Ausgeschaltete
Plugins werden beim Start nicht geladen; ihre Dateien und Schalter bleiben erhalten.

Optional kann `plugin.json` im Plugin-Ordner Name und Beschreibung für die Liste liefern,
als einfacher Text oder je Sprache:

```json
{
    "name": "Powered by",
    "description": {
        "de": "Beschreibung auf Deutsch",
        "en": "Description in English"
    }
}
```

Verfügbare Hooks (Actions):
- page_saved($slug, $page)
- page_deleted($slug)
- user_saved($username)
- user_deleted($username)
- menus_saved($menus)
- settings_saved($settings)
- site_footer_after() — nach der Copyright-/Hello-Zeile im Footer; für eigene Footer-Zusätze (z. B. Bildnachweis)

Verfügbare Filter:
- site_footer_text($text)
- page_content($content, $page, $context) — Seiteninhalt vor der Ausgabe; `$context['preview']` ist true in der Entwurfsvorschau, `$context['settings']` enthält die Einstellungen
- admin_editor_config($config, $page)
- admin_files_config($config)
- page_html_iframe_hosts($hosts) — erlaubte Hosts für Iframes in Seiteninhalten

`admin_editor_config` bekommt die komplette TinyMCE-Konfiguration des Seitenformulars
(Plugins, Toolbar, Medienbibliothek, interne Links, Feature-Schalter) und kann sie
anpassen oder einzelne Features abschalten.

`admin_files_config` steuert den Adminbereich „Dateien“: `maxSize` sowie
`blockedExtensions`, `blockedMimes` und `blockedMimePrefixes`. Aktive Formate
(PHP, HTML, JavaScript, SVG und ähnliches) bleiben standardmässig gesperrt, damit
aus dem öffentlichen Upload-Ordner kein Code ausgefuehrt werden kann.

Das Beispiel-Plugin im Ordner `hello` (in der Plugin-Liste „Powered by“) hängt an `site_footer_text` die Zeile „Powered by OpenCode & Freecode“ an.

Das mitgelieferte Plugin `welcome` nutzt `page_content` und zeigt auf der Startseite Besuchern eine Download-Einladung, angemeldeten Admins die ersten Schritte und Redakteuren ihre Aufgaben.

Das mitgelieferte Plugin `bildnachweis` hängt sich an `site_footer_after` und zeigt unten im Footer den Link „Bildnachweise“, der ein Fenster mit Urheber, Quelle, Lizenz und Änderungshinweisen öffnet. Die Angaben stehen in `plugins/bildnachweis/plugin.php`; alternativ lässt sich dort ein einfacher externer Link eintragen.
