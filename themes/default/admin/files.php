<?php
$files = $files ?? [];
$config = $config ?? admin_files_config();
$typeLabels = [
    'image' => t('editor_media_image'),
    'video' => t('editor_media_video'),
    'pdf' => t('files_type_pdf'),
    'file' => t('files_type_other'),
];
?>
<h1><?= e(t('files')) ?></h1>

<details class="files-upload" open>
    <summary><?= e(t('files_upload')) ?></summary>
    <form method="post" action="<?= e(url('admin/files/upload')) ?>" enctype="multipart/form-data" class="files-upload-form">
        <?= csrf_field() ?>
        <div class="files-upload-row">
            <label class="files-file"><?= e(t('files_upload_selected')) ?>
                <input type="file" name="files[]" multiple required>
            </label>
            <button type="submit"><?= e(t('files_upload')) ?></button>
        </div>
    </form>
    <p class="hint"><?= e(t('files_hint')) ?> <?= e(t('files_max_size')) ?>: <?= (int)($config['maxSize'] / 1048576) ?> MB.</p>
</details>

<div class="files-tools">
    <label class="files-search"><?= e(t('files_search')) ?>
        <input type="search" data-files-search placeholder="<?= e(t('files_search')) ?>">
    </label>
    <span class="files-count" data-files-count data-label="<?= e(t('files_count')) ?>"><?= count($files) ?> <?= e(t('files_count')) ?></span>
</div>

<table class="table users-table files-table" data-files-table>
    <thead>
        <tr>
            <th><?= e(t('files_name')) ?></th>
            <th><?= e(t('files_type')) ?></th>
            <th><?= e(t('files_size')) ?></th>
            <th><?= e(t('files_date')) ?></th>
            <th><?= e(t('files_actions')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if ($files === []): ?>
        <tr><td colspan="5"><?= e(t('files_empty')) ?></td></tr>
    <?php else: ?>
        <?php foreach ($files as $file): ?>
            <?php
            $name = (string)$file['name'];
            $type = (string)$file['type'];
            $ext = (string)$file['ext'];
            $icon = $type === 'video' ? '▶' : ($type === 'pdf' ? 'PDF' : strtoupper(substr($ext, 0, 4)));
            ?>
            <tr data-file-row data-name="<?= e($name) ?>">
                <td data-label="<?= e(t('files_name')) ?>">
                    <span class="files-name-cell">
                        <?php if ($type === 'image'): ?>
                            <img class="files-thumb" src="<?= e($file['url']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="files-icon" aria-hidden="true"><?= e($icon) ?></span>
                        <?php endif; ?>
                        <a href="<?= e($file['url']) ?>" target="_blank" rel="noopener"><?= e($name) ?></a>
                    </span>
                </td>
                <td data-label="<?= e(t('files_type')) ?>"><?= e($typeLabels[$type] ?? $typeLabels['file']) ?></td>
                <td data-label="<?= e(t('files_size')) ?>"><?= e($file['sizeLabel']) ?></td>
                <td data-label="<?= e(t('files_date')) ?>"><?= e(date('Y-m-d H:i', (int)$file['modified'])) ?></td>
                <td data-label="<?= e(t('files_actions')) ?>">
                    <a class="link-btn" href="<?= e($file['url']) ?>" target="_blank" rel="noopener"><?= e(t('view')) ?></a>
                    <form method="post" action="<?= e(url('admin/files/delete')) ?>" data-files-delete data-confirm="<?= e(t('files_delete_confirm')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="name" value="<?= e($name) ?>">
                        <button type="submit" class="link-btn"><?= e(t('delete')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<p class="ww-media-empty" data-files-no-results hidden><?= e(t('files_no_results')) ?></p>

<script>
(function () {
    'use strict';
    const search = document.querySelector('[data-files-search]');
    const rows = Array.from(document.querySelectorAll('[data-file-row]'));
    const noResults = document.querySelector('[data-files-no-results]');
    const count = document.querySelector('[data-files-count]');

    if (search) {
        search.addEventListener('input', function () {
            const query = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                const show = (row.dataset.name || '').toLocaleLowerCase().indexOf(query) !== -1;
                row.hidden = !show;
                if (show) {
                    visible++;
                }
            });
            if (noResults) {
                noResults.hidden = rows.length === 0 || visible !== 0;
            }
            if (count) {
                count.textContent = visible + ' / ' + rows.length + ' ' + (count.dataset.label || '');
            }
        });
    }

    document.querySelectorAll('[data-files-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm || '')) {
                event.preventDefault();
            }
        });
    });
})();
</script>
