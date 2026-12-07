<?php
$isAdmin = ((current_user()['role'] ?? '') === 'admin');
$isOffline = !empty($site_offline);
$homeSlug = (string)($home_slug ?? 'home');
$homeTitle = (string)($home_title ?? $homeSlug);
$menuByLang = is_array($menu_by_lang ?? null) ? $menu_by_lang : [];
?>
<h1><?= e(t('dashboard')) ?></h1>
<p><?= e(t('welcome_admin')) ?></p>
<div class="cards">
    <div class="card card-status <?= $isOffline ? 'is-offline' : 'is-online' ?>">
        <div class="card-num card-status-text"><?= e($isOffline ? t('status_offline') : t('status_online')) ?></div>
        <div class="card-label"><?= e(t('site_status')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/settings')) ?>"><?= e(t('settings')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-num card-text" title="<?= e($homeTitle) ?>"><?= e($homeTitle) ?></div>
        <div class="card-label"><?= e(t('current_home')) ?></div>
        <div class="card-meta">/<?= e($homeSlug) ?></div>
        <a href="<?= e(url('/')) ?>"><?= e(t('view_site')) ?></a>
    </div>

    <div class="card">
        <div class="card-num"><?= (int)($page_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('page_count')) ?></div>
        <a href="<?= e(url('admin/pages')) ?>"><?= e(t('manage')) ?></a>
    </div>

    <div class="card">
        <div class="card-num"><?= (int)($menu_total ?? 0) ?></div>
        <div class="card-label"><?= e(t('menu_entries')) ?></div>
        <?php if ($menuByLang): ?>
            <div class="card-meta">
                <?php
                $parts = [];
                foreach ($menuByLang as $l => $cnt) {
                    $parts[] = strtoupper((string)$l) . ': ' . (int)$cnt;
                }
                echo e(implode(' · ', $parts));
                ?>
            </div>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/menus')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-num"><?= (int)($upload_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('upload_files_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/files')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-num"><?= (int)($snapshot_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('snapshots_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/backups')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-num"><?= (int)($user_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('user_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/users')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>
</div>
