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

Das Beispiel-Plugin `hello` haengt an diesen Filter die Zeile „Powered by OpenCode“ an.
