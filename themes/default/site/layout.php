<?php $GLOBALS['WW_CURRENT_LANG'] = (isset($page) && is_array($page)) ? (string)($page['lang'] ?? ($settings['default_lang'] ?? 'de')) : (string)($settings['default_lang'] ?? 'de'); ?>
<!DOCTYPE html>
<html lang="<?= e($GLOBALS['WW_CURRENT_LANG']) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($settings['site_title'] ?? 'WikiWise CMS') ?><?= isset($page['title']) ? ' – ' . e($page['title']) : '' ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
</head>
<?php
$palette = (string)($settings['palette'] ?? 'pergament');
$dark = current_dark_mode();
$bgImage = $dark ? (string)($settings['bg_dark'] ?? '') : (string)($settings['bg_light'] ?? '');
$bgOpacity = $dark ? (int)($settings['bg_dark_opacity'] ?? 100) : (int)($settings['bg_light_opacity'] ?? 100);
$hasBg = $bgImage !== '';
$customStyle = '';
if ($palette === 'eigene') {
    $group = $dark ? 'custom_dark' : 'custom_light';
    $vars = (array)($settings[$group] ?? []);
    $parts = [];
    foreach ($vars as $k => $v) {
        $cssVar = '--' . str_replace('_', '-', (string)$k);
        $parts[] = $cssVar . ': ' . (string)$v;
    }
    if (!empty($parts)) {
        $customStyle = implode('; ', $parts) . ';';
    }
}
$bodyClass = trim(($palette !== 'pergament' && $palette !== 'eigene' ? 'pal-' . $palette : '') . ' ' . ($dark ? 'dark-mode' : '') . ' ' . ($hasBg ? 'hat-hintergrund' : ''));
?>
<body class="<?= e($bodyClass) ?>" style="<?= e($customStyle) ?>">
<?php if ($hasBg): ?>
<div class="sw-bg-bild" style="background-image: url('<?= e(url('data/uploads/' . $bgImage)) ?>');"></div>
<div class="sw-bg-schleier" style="opacity: <?= e((string)((100 - $bgOpacity) / 100)) ?>;"></div>
<?php endif; ?>
    <header class="site-header <?= !empty($settings['sticky_header']) ? 'sticky' : '' ?>">
        <div class="container">
            <a class="brand" href="<?= e(url('/')) ?>"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></a>
            <nav class="site-nav header-nav">
                <?php $activeSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
                <?= render_menu_tree(menu_pages('header'), null, false, $activeSlug) ?>
                <div class="nav-right">
                    <?php $isDark = current_dark_mode(); $fromSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
                    <a class="theme-toggle" href="<?= e(url('theme/mode?to=' . ($isDark ? 'light' : 'dark') . '&from=' . urlencode($fromSlug))) ?>" title="Hell/Dunkel umschalten">
                        <?= $isDark ? '🌙' : '☀️' ?>
                    </a>
                    <?php if (is_logged_in()): ?>
                        <a href="<?= e(url('admin')) ?>" class="admin-link">Admin</a>
                    <?php endif; ?>
                    <?php
                    $langs = $settings['languages'] ?? ['de', 'en'];
                    $langLabels = ['de' => '🇩🇪 Deutsch', 'en' => '🇺🇸 American'];
                    $currentPage = (isset($page) && is_array($page)) ? $page : null;
                    $currentUrl = url(ltrim(request_path(), '/'));
                    ?>
                    <?php if (count($langs) > 1): ?>
                    <select class="lang-dropdown" onchange="if (this.value) { window.location.href = this.value; }">
                        <?php foreach ($langs as $l): ?>
                            <?php
                            $fromSlug = ($currentPage && isset($currentPage['slug'])) ? (string)$currentPage['slug'] : '';
                            $href = url('lang/switch?to=' . urlencode($l) . '&from=' . urlencode($fromSlug));
                            $selected = ($currentPage && ($currentPage['lang'] ?? '') === $l);
                            ?>
                            <option value="<?= e($href) ?>" <?= $selected ? 'selected' : '' ?> <?= $href === '' ? 'disabled' : '' ?>><?= e($langLabels[$l] ?? $l) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <div class="site-layout">
        <?php $sidebarPages = menu_pages('sidebar'); ?>
        <?php if (!empty($sidebarPages)): ?>
        <aside class="site-sidebar">
            <button type="button" class="sidebar-toggle" aria-label="Sidebar umschalten">🚩</button>
            <div class="sidebar-content">
                <nav class="sidebar-nav" data-admin="<?= (is_logged_in() && (current_user()['role'] ?? '') === 'admin') ? '1' : '0' ?>">
                    <?php $activeSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
                    <?= render_menu_tree($sidebarPages, null, is_logged_in() && (current_user()['role'] ?? '') === 'admin', $activeSlug) ?>
                </nav>
            </div>
        </aside>
        <?php endif; ?>
        <main class="site-content">
            <?php if ($msg = flash('success')): ?>
                <div class="flash success"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = flash('error')): ?>
                <div class="flash error"><?= e($msg) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-line footer-menu">
                <?php foreach (menu_pages('footer') as $pg): ?>
                    <a href="<?= e(url($pg['slug'])) ?>"><?= e($pg['title']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="footer-line footer-copy">
                <span><?= apply_filters('site_footer_text', '© ' . date('Y') . ' ' . (string)($settings['site_title'] ?? '')) ?></span>
            </div>
        </div>
    </footer>
<script>
window.WW_CSRF = <?= json_encode(csrf_token()) ?>;
window.WW_BASE = <?= json_encode(base_url()) ?>;
</script>
<script>
(function () {
    var sidebar = document.querySelector('.site-sidebar');
    var btn = document.querySelector('.sidebar-toggle');
    if (sidebar && btn) {
        var key = 'ww-sidebar-collapsed';
        if (localStorage.getItem(key) === '1') {
            sidebar.classList.add('collapsed');
            document.body.classList.add('sidebar-collapsed');
        }
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(key, sidebar.classList.contains('collapsed') ? '1' : '0');
        });
    }

    // Collapsible menu items
    document.querySelectorAll('.menu-toggle').forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var li = t.closest('.menu-item');
            if (li) li.classList.toggle('collapsed');
        });
    });

    var nav = document.querySelector('.sidebar-nav');
    if (nav && nav.dataset.admin === '1') {
        var list = nav.querySelector('ul.menu-list');
        if (!list) return;
        var dragged = null;
        function getAfter(y) {
            var items = [...list.querySelectorAll(':scope > li:not(.dragging)')];
            return items.reduce(function (closest, child) {
                var box = child.getBoundingClientRect();
                var offset = y - box.top - box.height / 2;
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                }
                return closest;
            }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
        }
        list.querySelectorAll(':scope > li').forEach(function (li) {
            li.setAttribute('draggable', 'true');
            li.addEventListener('dragstart', function () {
                dragged = li;
                li.classList.add('dragging');
            });
            li.addEventListener('dragend', function () {
                li.classList.remove('dragging');
                dragged = null;
            });
            li.addEventListener('dragover', function (e) {
                e.preventDefault();
                var after = getAfter(e.clientY);
                if (after === null) {
                    list.appendChild(dragged);
                } else {
                    list.insertBefore(dragged, after);
                }
            });
        });
        list.addEventListener('drop', function (e) {
            e.preventDefault();
            var slugs = [...list.querySelectorAll(':scope > li')].map(function (li) { return li.dataset.slug; });
            var formData = new FormData();
            formData.append('csrf', window.WW_CSRF || '');
            slugs.forEach(function (s) { formData.append('order[]', s); });
            fetch(window.WW_BASE + '/admin/menu-order', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).catch(function () {});
        });
    }
})();
</script>
</body>
</html>
