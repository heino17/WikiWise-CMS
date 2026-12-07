<?php
$pageLangFlags = ['de' => '🇩🇪', 'en' => '🇺🇸'];
$pageLangNames = ['de' => 'Deutsch', 'en' => 'American'];
?>
<h1><?= e(t('pages')) ?></h1>
<p><a class="btn" href="<?= e(url('admin/pages/new')) ?>"><?= e(t('new_page')) ?></a></p>
<table class="table">
    <thead>
        <tr><th><?= e(t('title')) ?></th><th><?= e(t('slug')) ?></th><th><?= e(t('language')) ?></th><th><?= e(t('status')) ?></th><th><?= e(t('menu')) ?></th><th><?= e(t('actions')) ?></th></tr>
    </thead>
    <tbody>
        <?php foreach (($pages ?? []) as $slug => $p): ?>
        <?php
        $pageLang = (string)($p['lang'] ?? 'de');
        $pageLangName = $pageLangNames[$pageLang] ?? $pageLang;
        $pageTitle = (string)($p['title'] ?? $slug);
        ?>
        <tr>
            <td><?= e($p['title'] ?? '') ?></td>
            <td><?= e($slug) ?></td>
            <td class="page-lang"><span title="<?= e($pageLangName) ?>" aria-label="<?= e($pageLangName) ?>"><?= $pageLangFlags[$pageLang] ?? '' ?></span></td>
            <td><?= e(t((string)($p['status'] ?? ''))) ?></td>
            <td><?= !empty($p['in_menu']) ? 'ja' : 'nein' ?></td>
            <td>
                <div class="table-icon-actions">
                    <a class="icon-action" href="<?= e(url($slug)) ?>" target="_blank" rel="noopener" title="<?= e(t('view')) ?>" aria-label="<?= e(t('view')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">👁️</span></a>
                    <a class="icon-action" href="<?= e(url('admin/pages/edit?slug=' . urlencode($slug))) ?>" title="<?= e(t('edit')) ?>" aria-label="<?= e(t('edit')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">⚙️</span></a>
                    <form method="post" action="<?= e(url('admin/pages/delete')) ?>" onsubmit="return confirm('Seite löschen?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="slug" value="<?= e($slug) ?>">
                        <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">🗑️</span></button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($pages)): ?>
        <tr><td colspan="6"><?= e(t('no_pages')) ?></td></tr>
        <?php endif; ?>
    </tbody>
</table>

<details class="files-upload markdown-import" open>
    <summary><?= e(t('markdown_import')) ?></summary>
    <form method="post" action="<?= e(url('admin/pages/import')) ?>" enctype="multipart/form-data" class="files-upload-form">
        <?= csrf_field() ?>
        <div class="files-upload-row">
            <label class="files-file"><?= e(t('markdown_files')) ?>
                <input type="file" name="files[]" accept=".md,.markdown,text/markdown,text/plain" multiple required>
            </label>
            <button type="submit"><?= e(t('markdown_import_button')) ?></button>
        </div>
    </form>
    <p class="hint"><?= e(t('markdown_import_hint')) ?></p>
</details>