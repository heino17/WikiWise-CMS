<!DOCTYPE html>
<html lang="<?= e($page['lang'] ?? ($settings['default_lang'] ?? 'de')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($settings['site_title'] ?? 'WikiWise CMS') ?><?= isset($page['title']) ? ' – ' . e($page['title']) : '' ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
</head>
<body>
    <header class="site-header <?= !empty($settings['sticky_header']) ? 'sticky' : '' ?>">
        <div class="container">
            <a class="brand" href="<?= e(url('/')) ?>"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></a>
            <nav class="site-nav">
                <?php foreach (($menus['header'] ?? []) as $item): ?>
                    <?php $p = read_pages(); $pg = $p[$item['slug']] ?? null; ?>
                    <?php if (is_array($pg) && (($pg['status'] ?? '') === 'published' || is_logged_in())): ?>
                        <a href="<?= e(url($item['slug'])) ?>"><?= e($item['label']) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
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
                        if ($currentPage && ($currentPage['lang'] ?? '') === $l) {
                            $href = $currentUrl;
                            $selected = true;
                        } elseif ($currentPage && isset($currentPage['translations'][$l]) && $currentPage['translations'][$l] !== '') {
                            $href = url($currentPage['translations'][$l]);
                            $selected = false;
                        } else {
                            $href = '';
                            $selected = false;
                        }
                        ?>
                        <option value="<?= e($href) ?>" <?= $selected ? 'selected' : '' ?> <?= $href === '' ? 'disabled' : '' ?>><?= e($langLabels[$l] ?? $l) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <div class="site-layout">
        <?php if (!empty($menus['sidebar'])): ?>
        <aside class="site-sidebar">
            <button type="button" class="sidebar-toggle" aria-label="Sidebar umschalten">🚩</button>
            <div class="sidebar-content">
                <nav>
                    <?php foreach (($menus['sidebar'] ?? []) as $item): ?>
                        <?php $p = read_pages(); $pg = $p[$item['slug']] ?? null; ?>
                        <?php if (is_array($pg) && (($pg['status'] ?? '') === 'published' || is_logged_in())): ?>
                            <a href="<?= e(url($item['slug'])) ?>"><?= e($item['label']) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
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
                <?php foreach (($menus['footer'] ?? []) as $item): ?>
                    <a href="<?= e(url($item['slug'])) ?>"><?= e($item['label']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="footer-line footer-copy">
                <span><?= apply_filters('site_footer_text', '© ' . date('Y') . ' ' . (string)($settings['site_title'] ?? '')) ?></span>
            </div>
        </div>
    </footer>
<script>
(function () {
    var sidebar = document.querySelector('.site-sidebar');
    var btn = document.querySelector('.sidebar-toggle');
    if (!sidebar || !btn) return;
    var key = 'ww-sidebar-collapsed';
    if (localStorage.getItem(key) === '1') sidebar.classList.add('collapsed');
    btn.addEventListener('click', function () {
        sidebar.classList.toggle('collapsed');
        localStorage.setItem(key, sidebar.classList.contains('collapsed') ? '1' : '0');
    });
})();
</script>
</body>
</html>
