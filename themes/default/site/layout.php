<?php $GLOBALS['WW_CURRENT_LANG'] = (isset($page) && is_array($page)) ? (string)($page['lang'] ?? ($settings['default_lang'] ?? 'de')) : (string)($settings['default_lang'] ?? 'de'); ?>
<!DOCTYPE html>
<html lang="<?= e($GLOBALS['WW_CURRENT_LANG']) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($settings['site_title'] ?? 'WikiWise CMS') ?><?= isset($page['title']) ? ' – ' . e($page['title']) : '' ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/background.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/tree.css')) ?>">
</head>
<?php
$palette = current_palette();
$dark = current_dark_mode();
$bgImage = $dark ? (string)($settings['bg_dark'] ?? '') : (string)($settings['bg_light'] ?? '');
$bgOpacity = $dark ? (int)($settings['bg_dark_opacity'] ?? 100) : (int)($settings['bg_light_opacity'] ?? 100);
$hasBg = $bgImage !== '';
$customStyle = palette_css_vars($settings, $dark, false, $palette);
$bodyClass = palette_body_class($palette, $dark, $hasBg ? 'hat-hintergrund' : '', $settings);
// Breite der Frontend-Seitenleiste; der Wert kommt aus den Einstellungen.
$sidebarWidth = (int)($settings['sidebar_width'] ?? 250);
if ($sidebarWidth < 160 || $sidebarWidth > 480) {
    $sidebarWidth = 250;
}
$bodyStyle = trim($customStyle, " ;");
$bodyStyle .= ($bodyStyle !== '' ? '; ' : '') . '--sidebar-width: ' . $sidebarWidth . 'px';
?>
<body class="<?= e($bodyClass) ?>" style="<?= e($bodyStyle) ?>">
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
                    <?php $paletteLabel = available_palettes()[$palette] ?? $palette; ?>
                    <a class="theme-toggle palette-toggle" href="<?= e(url('theme/palette?from=' . urlencode($fromSlug))) ?>" title="<?= e(t('switch_palette')) ?> (<?= e($paletteLabel) ?>)">
                        🎨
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
        <?php
        $sidebarPages = menu_pages('sidebar');
        $sidebarAdmin = is_logged_in() && (current_user()['role'] ?? '') === 'admin';
        $activeSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : '';
        ?>
        <?php if ($sidebarAdmin || !empty($sidebarPages)): ?>
        <aside class="site-sidebar">
            <button type="button" class="sidebar-toggle" aria-label="Seitenleiste einklappen" title="Seitenleiste einklappen" aria-expanded="true"><span aria-hidden="true">‹</span></button>
            <div class="sidebar-content">
                <nav class="sidebar-nav" data-admin="<?= $sidebarAdmin ? '1' : '0' ?>">
                    <?php if ($sidebarAdmin): ?>
                        <?= render_page_tree(page_tree_items(read_pages()), 'sidebar', $activeSlug, true) ?>
                        <div class="tree-status" data-tree-status></div>
                    <?php else: ?>
                        <?= render_menu_tree($sidebarPages, null, false, $activeSlug) ?>
                    <?php endif; ?>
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
        var hasTree = !!document.querySelector('[data-page-tree][data-admin="1"]');
        var baseLabel = hasTree ? 'Seitenstruktur' : 'Inhaltsverzeichnis';
        if (hasTree) {
            // Der Baum-Editor soll beim Oeffnen einer Admin-Seite sofort sichtbar sein.
            localStorage.setItem(key, '0');
        } else if (localStorage.getItem(key) === '1') {
            sidebar.classList.add('collapsed');
            document.body.classList.add('sidebar-collapsed');
        }
        function updateToggle() {
            var collapsed = sidebar.classList.contains('collapsed');
            var label = baseLabel + (collapsed ? ' ausklappen' : ' einklappen');
            btn.setAttribute('aria-label', label);
            btn.title = label;
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            var icon = btn.querySelector('[aria-hidden="true"]');
            if (icon) icon.textContent = collapsed ? '›' : '‹';
        }
        updateToggle();
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(key, sidebar.classList.contains('collapsed') ? '1' : '0');
            updateToggle();
        });
    }

    // Sidebar unter dem Header halten. Die Hoehe wird gemessen, weil der
    // Header je nach Menue umbrechen kann; ist er nicht sticky, wandert die
    // Sidebar beim Scrollen nach oben, sobald der Header aus dem Bild ist.
    var header = document.querySelector('.site-header');
    if (sidebar && header) {
        var rootStyle = document.documentElement.style;
        var syncSidebarTop = function () {
            var top = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
            rootStyle.setProperty('--sidebar-top', top + 'px');
        };
        syncSidebarTop();
        window.addEventListener('scroll', syncSidebarTop, { passive: true });
        window.addEventListener('resize', syncSidebarTop);
    }

    // Untermenues im Header so verschieben, dass sie im Fenster bleiben.
    // Auf schmalen Fenstern wuerden sie sonst links oder rechts herausragen.
    // Gemessen wird die sichtbare Breite (clientWidth) ohne Scrollleiste.
    var sichtbareBreite = function () { return document.documentElement.clientWidth; };
    var PAD = 8;
    document.querySelectorAll('.site-nav.header-nav .menu-item.has-children').forEach(function (item) {
        // Nur die oberste Ebene verschiebt sich; tiefere Ebenen bleiben an
        // der Kante ihres Elternmenues und erben die Verschiebung nicht.
        if (item.closest('.menu-children')) return;
        var dd = item.querySelector(':scope > .menu-children');
        if (!dd) return;
        var kinder = dd.querySelectorAll('.menu-children');
        kinder.forEach(function (k) { k.style.setProperty('--dd-shift', '0px'); });
        var place = function () {
            dd.style.setProperty('--dd-shift', '0px');
            var rect = dd.getBoundingClientRect();
            var shift = 0;
            if (rect.right > sichtbareBreite() - PAD) shift = sichtbareBreite() - PAD - rect.right;
            if (rect.left + shift < PAD) shift = PAD - rect.left;
            dd.style.setProperty('--dd-shift', Math.round(shift) + 'px');
        };
        item.addEventListener('mouseenter', place);
        item.addEventListener('focusin', place);
        window.addEventListener('resize', place);
    });

    // Ein Flyout, das rechts aus dem Fenster laufen wuerde, klappt nach
    // links auf. Sonst verdeckt eine Verschiebung den naechsten Menuepunkt.
    document.querySelectorAll('.site-nav.header-nav .menu-children .menu-item.has-children').forEach(function (item) {
        var dd = item.querySelector(':scope > .menu-children');
        if (!dd) return;
        var placeChild = function () {
            item.classList.remove('dd-flip');
            dd.style.setProperty('--dd-shift', '0px');
            var rect = dd.getBoundingClientRect();
            var platzLinks = item.getBoundingClientRect().left - PAD;
            if (rect.right > sichtbareBreite() - PAD && platzLinks >= rect.width) {
                item.classList.add('dd-flip');
            }
        };
        item.addEventListener('mouseenter', placeChild);
        item.addEventListener('focusin', placeChild);
        window.addEventListener('resize', placeChild);
    });

    // Einfaches Ein-/Ausklappen der klassischen (nicht bearbeitbaren) Menüseiten.
    document.querySelectorAll('.sidebar-nav ul.menu-list .menu-toggle').forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var li = t.closest('.menu-item');
            if (li) li.classList.toggle('collapsed');
        });
    });
})();
</script>
<script src="<?= e(url('assets/js/page-tree.js')) ?>"></script>
</body>
</html>
