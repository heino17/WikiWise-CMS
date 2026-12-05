# Plugins

Jeder Unterordner mit einer `plugin.php` wird automatisch geladen.

Verfügbare Hooks (Actions):
- page_saved($slug, $page)
- page_deleted($slug)
- user_saved($username)
- user_deleted($username)
- menus_saved($menus)
- settings_saved($settings)

Verfügbare Filter:
- site_footer_text($text)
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

Das Beispiel-Plugin `hello` haengt an `site_footer_text` die Zeile „Powered by OpenCode“ an.
