<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – <?= e($settings['site_title'] ?? 'WikiWise CMS') ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
</head>
<?php
$palette = (string)($settings['palette'] ?? 'pergament');
$dark = current_dark_mode();
$adminBodyClass = trim('admin-body ' . ($palette !== 'pergament' && $palette !== 'eigene' ? 'pal-' . $palette : '') . ' ' . ($dark ? 'dark-mode' : ''));
$adminCustomStyle = '';
if ($palette === 'eigene') {
    $group = $dark ? 'custom_dark' : 'custom_light';
    $vars = (array)($settings[$group] ?? []);
    $parts = [];
    foreach ($vars as $k => $v) {
        $parts[] = '--' . str_replace('_', '-', (string)$k) . ': ' . (string)$v;
    }
    if (!empty($parts)) {
        $adminCustomStyle = implode('; ', $parts) . ';';
    }
}
?>
<body class="<?= e($adminBodyClass) ?>" style="<?= e($adminCustomStyle) ?>">
    <?php if (is_logged_in()): ?>
    <aside class="admin-sidebar">
        <div class="brand"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></div>
        <nav>
            <a href="<?= e(url('admin')) ?>"><?= e(t('dashboard')) ?></a>
            <a href="<?= e(url('admin/pages')) ?>"><?= e(t('pages')) ?></a>
            <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('admin/users')) ?>"><?= e(t('users')) ?></a>
                <a href="<?= e(url('admin/settings')) ?>"><?= e(t('settings')) ?></a>
                <a href="<?= e(url('admin/backup')) ?>"><?= e(t('backup_data')) ?></a>
                <a href="<?= e(url('admin/backup-full')) ?>"><?= e(t('backup_full')) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>">Seite ansehen</a>
            <a href="<?= e(url('admin/logout')) ?>">Abmelden</a>
        </nav>
        <?php
        $langLabels = ['de' => '🇩🇪 Deutsch', 'en' => '🇺🇸 American'];
        ?>
        <?php $isDarkAdmin = current_dark_mode(); ?>
        <a class="theme-toggle admin-theme-toggle" href="<?= e(url('theme/mode?to=' . ($isDarkAdmin ? 'light' : 'dark') . '&redirect=admin')) ?>" title="Hell/Dunkel umschalten">
            <?= $isDarkAdmin ? '🌙' : '☀️' ?>
        </a>
        <form method="get" action="<?= e(url('lang/switch')) ?>" class="admin-lang">
            <input type="hidden" name="from" value="">
            <input type="hidden" name="redirect" value="admin">
            <select name="to" onchange="this.form.submit()">
                <?php foreach (available_langs() as $l): ?>
                    <option value="<?= e($l) ?>" <?= (current_lang() === $l) ? 'selected' : '' ?>><?= e($langLabels[$l] ?? $l) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </aside>
    <?php endif; ?>
    <main class="admin-main">
        <?php if ($msg = flash('success')): ?>
            <div class="flash success"><?= e($msg) ?></div>
        <?php endif; ?>
        <?php if ($msg = flash('error')): ?>
            <div class="flash error"><?= e($msg) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>
