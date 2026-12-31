<?php
$files = $files ?? [];
$config = $config ?? admin_files_config();
$activeTab = ($activeTab ?? 'files') === 'gallery' ? 'gallery' : 'files';
$galleryFolders = $galleryFolders ?? gallery_list_folders();
$galleryTotal = (int)($galleryTotal ?? 0);
$activeGalleryFolder = (string)($activeGalleryFolder ?? '');
$galleryImages = $galleryImages ?? [];
$uploadUsage = is_array($uploadUsage ?? null) ? $uploadUsage : upload_usage_map();
$galleryFolderPrefix = 'gallery/' . ($activeGalleryFolder !== '' ? $activeGalleryFolder . '/' : '');
$fileFolders = is_array($fileFolders ?? null) ? $fileFolders : files_list_folders();
$fileTotal = (int)($fileTotal ?? array_sum(array_map(static fn($f): int => (int)($f['count'] ?? 0), $fileFolders)));
$activeFileFolder = (string)($activeFileFolder ?? '');
$fileFilter = (string)($fileFilter ?? 'root');
$fileFolderUsed = [];
if ($fileFilter === 'folder' && $activeFileFolder !== '') {
    foreach ($files as $ff) {
        $fk = (string)($ff['key'] ?? '');
        if ($fk !== '' && upload_is_used($fk, $uploadUsage)) { $fileFolderUsed[] = (string)($ff['name'] ?? ''); }
    }
}
$galleryFolderUsed = [];
foreach ($galleryImages as $gi) {
    $giName = (string)($gi['name'] ?? '');
    if ($giName !== '' && upload_is_used($galleryFolderPrefix . $giName, $uploadUsage)) {
        $galleryFolderUsed[] = $giName;
    }
}
$typeLabels = [
    'image' => t('editor_media_image'),
    'video' => t('editor_media_video'),
    'audio' => t('editor_media_audio'),
    'pdf' => t('files_type_pdf'),
    'file' => t('files_type_other'),
];
?>
<h1><?= e(t('files')) ?></h1>

<nav class="files-tabs" aria-label="<?= e(t('files')) ?>">
    <a class="files-tab<?= $activeTab === 'files' ? ' is-active' : '' ?>" href="<?= e(url('admin/files')) ?>"<?= $activeTab === 'files' ? ' aria-current="page"' : '' ?>>
        <span><?= e(t('files_tab_files')) ?></span>
        <span class="files-tab-badge">(<?= $fileTotal ?>)</span>
    </a>
    <a class="files-tab<?= $activeTab === 'gallery' ? ' is-active' : '' ?>" href="<?= e(url('admin/files') . '?tab=gallery') ?>"<?= $activeTab === 'gallery' ? ' aria-current="page"' : '' ?>>
        <span><?= e(t('files_tab_galleries')) ?></span>
        <span class="files-tab-badge">(<?= $galleryTotal ?>)</span>
    </a>
</nav>

<?php if ($activeTab === 'gallery'): ?>
<p class="files-tab-hint">
    <span class="files-tab-hint-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="14" height="11" rx="1.5"></rect><path d="M3 13l3.5-3 3 2.5"></path><rect x="8" y="9" width="13" height="10" rx="1.5"></rect></svg>
    </span>
    <span><?= e(t('gallery_tinymce_hint')) ?></span>
</p>
<?php else: ?>
<p class="files-tab-hint">
    <span class="files-tab-hint-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="8.7" cy="9.7" r="1.5" fill="currentColor" stroke="none"></circle><path d="M4.5 18l4.9-4.9 3.4 3.4 3-3 3.7 4.5"></path></svg>
    </span>
    <span><?= e(t('files_tinymce_hint')) ?></span>
</p>
<?php endif; ?>

<?php if ($activeTab === 'gallery'): ?>
<div class="gallery-manager-bar files-topbar" data-gallery-manager-upload>
    <form method="get" action="<?= e(url('admin/files')) ?>">
        <input type="hidden" name="tab" value="gallery">
        <label><?= e(t('gallery_folder')) ?>
            <select name="folder" onchange="this.form.submit()">
                <?php foreach ($galleryFolders as $gf): ?>
                    <?php $gfName = (string)$gf['name']; ?>
                    <option value="<?= e($gfName) ?>"<?= $gfName === $activeGalleryFolder ? ' selected' : '' ?>>
                        <?= e($gfName === '' ? t('gallery_folder_root') : $gfName) ?> (<?= (int)$gf['count'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>

    <form method="post" action="<?= e(url('admin/files/gallery/folder-create')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('gallery_folder_new')) ?>
            <input type="text" name="name" maxlength="64" required placeholder="<?= e(t('gallery_folder_placeholder')) ?>">
        </label>
        <button type="submit" class="btn secondary"><?= e(t('gallery_folder_create')) ?></button>
    </form>

    <?php if ($activeGalleryFolder !== ''): ?>
        <form method="post" action="<?= e(url('admin/files/gallery/folder-rename')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="folder" value="<?= e($activeGalleryFolder) ?>">
            <label><?= e(t('gallery_folder_rename')) ?>
                <input type="text" name="new_name" maxlength="64" required value="<?= e($activeGalleryFolder) ?>">
            </label>
            <button type="submit" class="btn secondary"><?= e(t('gallery_folder_rename_btn')) ?></button>
        </form>
        <span class="gallery-manager-spacer"></span>
        <?php if ($galleryFolderUsed !== []): ?>
            <?php $folderUsedHint = sprintf(t('upload_delete_folder_inuse'), implode(', ', $galleryFolderUsed)); ?>
            <span class="btn files-locked-btn" title="<?= e($folderUsedHint) ?>" aria-label="<?= e($folderUsedHint) ?>">
                <span aria-hidden="true">🔒</span> <?= e(t('gallery_folder_delete')) ?>
            </span>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/files/gallery/folder-delete')) ?>" data-files-delete data-confirm="<?= e(sprintf(t('gallery_folder_delete_confirm'), $activeGalleryFolder, count($galleryImages))) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="folder" value="<?= e($activeGalleryFolder) ?>">
                <button type="submit" class="btn danger"><?= e(t('gallery_folder_delete')) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <div class="files-top-upload">
        <label class="files-dropzone files-dropzone-compact" data-gallery-drop>
            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="files-dropzone-input" data-gallery-file>
            <span class="files-dropzone-icon" aria-hidden="true">⬆️</span>
            <span class="files-dropzone-text"><?= e(t('gallery_add_files')) ?></span>
            <span class="ww-gallery-drop-text"><?= e(t('gallery_drop')) ?></span>
        </label>
        <p class="ww-gallery-status" data-gallery-manager-status role="status" aria-live="polite"></p>
    </div>
</div>
<p class="hint files-top-hint"><?= e(sprintf(t('gallery_add_hint'), gallery_max_width(), gallery_max_height())) ?> <?= e(t('gallery_manager_hint')) ?></p>

<script>
window.WW_GALLERY_MANAGER_CONFIG = <?= json_encode([
    'galleryUrl' => url('admin/gallery/upload'),
    'galleryMaxWidth' => gallery_max_width(),
    'galleryMaxHeight' => gallery_max_height(),
    'activeFolder' => $activeGalleryFolder,
    'csrf' => csrf_token(),
    'galleryLabels' => [
        'type' => t('gallery_upload_type'),
        'uploading' => t('gallery_uploading'),
        'upload_failed' => t('gallery_upload_failed'),
        'upload_done' => t('gallery_upload_done'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="<?= e(url('assets/js/gallery-editor.js')) ?>"></script>

<div class="files-tools">
    <div class="files-search">
        <input type="search" data-files-search placeholder="<?= e(t('files_search')) ?>" aria-label="<?= e(t('files_search')) ?>">
    </div>
    <span class="files-count" data-files-count data-label="<?= e(t('files_count')) ?>"><?= count($galleryImages) ?> <?= e(t('files_count')) ?></span>
</div>

<?php if ($galleryImages !== []): ?>
<form method="post" action="<?= e(url('admin/files/gallery/copy')) ?>" class="gallery-copy-bar" data-gallery-copy-bar hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="from_folder" value="<?= e($activeGalleryFolder) ?>">
    <div class="gallery-copy-top">
        <span class="gallery-copy-title"><?= e(t('gallery_copy_to')) ?>:</span>
        <span class="gallery-copy-count" data-gallery-copy-count></span>
    </div>
    <div class="gallery-copy-controls">
        <label class="gallery-copy-target"><span class="sr-only"><?= e(t('gallery_copy_to')) ?></span>
            <select name="to_folder" required aria-label="<?= e(t('gallery_copy_to')) ?>">
                <?php foreach ($galleryFolders as $gf): ?>
                    <?php $gfName = (string)$gf['name']; if ($gfName === $activeGalleryFolder) { continue; } ?>
                    <option value="<?= e($gfName === '' ? '__root__' : $gfName) ?>"><?= e($gfName === '' ? t('gallery_folder_root') : $gfName) ?> (<?= (int)$gf['count'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <span data-gallery-copy-names hidden></span>
        <button type="submit" class="gallery-copy-icon" title="<?= e(t('gallery_copy_btn')) ?>" aria-label="<?= e(t('gallery_copy_btn')) ?>"><span aria-hidden="true">📋</span></button>
        <button type="submit" class="gallery-copy-icon" formaction="<?= e(url('admin/files/gallery/move')) ?>" data-gallery-move-btn data-gallery-move-confirm="<?= e(t('gallery_move_confirm')) ?>" title="<?= e(t('gallery_move_hint')) ?>" aria-label="<?= e(t('gallery_move_btn')) ?>"><span aria-hidden="true">✂️</span></button>
        <button type="button" class="gallery-copy-icon" data-gallery-clear-btn title="<?= e(t('gallery_copy_clear')) ?>" aria-label="<?= e(t('gallery_copy_clear')) ?>"><span aria-hidden="true">❌</span></button>
    </div>
</form>
<?php endif; ?>

<table class="table users-table files-table" data-files-table>
    <thead>
        <tr>
            <th class="files-select-col"><span class="files-select-head"><input type="checkbox" data-gallery-select-all aria-label="<?= e(t('gallery_copy_select_all')) ?>" title="<?= e(t('gallery_copy_select')) ?>"><span class="files-select-icon" aria-hidden="true" title="<?= e(t('gallery_copy_select')) ?>">☑</span></span></th>
            <th><?= e(t('files_name')) ?></th>
            <th><?= e(t('files_type')) ?></th>
            <th><?= e(t('files_size')) ?></th>
            <th><?= e(t('files_date')) ?></th>
            <th><?= e(t('files_actions')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if ($galleryImages === []): ?>
        <tr><td colspan="6"><?= e(t('gallery_folder_empty')) ?></td></tr>
    <?php else: ?>
        <?php $loopIndex = 0; foreach ($galleryImages as $file): $loopIndex++; ?>
            <?php
            $name = (string)$file['name'];
            $previewMeta = $typeLabels['image'] . ' · ' . $file['sizeLabel'];
            $used = upload_is_used($galleryFolderPrefix . $name, $uploadUsage);
            $usedDesc = $used ? upload_usage_describe($galleryFolderPrefix . $name, $uploadUsage) : '';
            ?>
            <tr data-file-row data-name="<?= e($name) ?>"<?= $used ? ' data-used="1"' : '' ?>>
                <td class="files-select-col" data-label="<?= e(t('gallery_copy_select')) ?>">
                    <input type="checkbox" data-gallery-select value="<?= e($name) ?>" aria-label="<?= e($name) ?>">
                </td>
                <td data-label="<?= e(t('files_name')) ?>">
                    <span class="files-name-cell">
                        <img class="files-thumb" src="<?= e($file['url']) ?>" alt="" loading="lazy">
                        <a href="<?= e($file['url']) ?>" target="_blank" rel="noopener"
                           data-preview-url="<?= e($file['url']) ?>"
                           data-preview-type="image"
                           data-preview-name="<?= e($name) ?>"
                           data-preview-meta="<?= e($previewMeta) ?>"><?= e($name) ?></a>
                        <?php if ($used): ?>
                            <span class="files-inuse" title="<?= e($usedDesc) ?>" aria-label="<?= e($usedDesc) ?>">🔒</span>
                        <?php endif; ?>
                    </span>
                </td>
                <td data-label="<?= e(t('files_type')) ?>"><?= e($typeLabels['image']) ?></td>
                <td data-label="<?= e(t('files_size')) ?>"><?= e($file['sizeLabel']) ?></td>
                <td data-label="<?= e(t('files_date')) ?>"><?= e(date('Y-m-d H:i', (int)$file['modified'])) ?></td>
                <td data-label="<?= e(t('files_actions')) ?>">
                    <div class="table-icon-actions">
                        <a class="icon-action" href="<?= e($file['url']) ?>" target="_blank" rel="noopener"
                           title="<?= e(t('view')) ?>" aria-label="<?= e(t('view')) ?>: <?= e($name) ?>"
                           data-preview-url="<?= e($file['url']) ?>"
                           data-preview-type="image"
                           data-preview-name="<?= e($name) ?>"
                           data-preview-meta="<?= e($previewMeta) ?>"><span aria-hidden="true">👁️</span></a>
                        <?php if ($used): ?>
                            <span class="icon-action icon-action-locked" title="<?= e($usedDesc) ?>" aria-label="<?= e($usedDesc) ?>"><span aria-hidden="true">🔒</span></span>
                        <?php else: ?>
                            <button type="button" class="icon-action" data-gallery-rename-toggle title="<?= e(t('gallery_rename_btn')) ?>" aria-expanded="false" aria-controls="gallery-rename-<?= (int)$loopIndex ?>" aria-label="<?= e(t('gallery_rename_btn')) ?>: <?= e($name) ?>"><span aria-hidden="true">✏️</span></button>
                            <form method="post" action="<?= e(url('admin/files/gallery/delete')) ?>" data-files-delete data-confirm="<?= e(t('files_delete_confirm')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="folder" value="<?= e($activeGalleryFolder) ?>">
                                <input type="hidden" name="name" value="<?= e($name) ?>">
                                <input type="hidden" name="folder" value="<?= e($fileFolder) ?>">
                                <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>: <?= e($fileKey) ?>"><span aria-hidden="true">🗑️</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php if (!$used): ?>
            <tr class="gallery-rename-row" data-gallery-rename="<?= (int)$loopIndex ?>" hidden>
                <td colspan="6">
                    <form method="post" action="<?= e(url('admin/files/gallery/rename')) ?>" class="gallery-rename-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="folder" value="<?= e($activeGalleryFolder) ?>">
                        <input type="hidden" name="name" value="<?= e($name) ?>">
                        <label><?= e(t('gallery_rename_btn')) ?>
                            <span class="gallery-rename-input">
                                <input type="text" name="new_name" maxlength="120" required value="<?= e(pathinfo($name, PATHINFO_FILENAME)) ?>" aria-label="<?= e(t('gallery_rename_btn')) ?>: <?= e($name) ?>"><span class="gallery-rename-ext">.<?= e(strtolower((string)pathinfo($name, PATHINFO_EXTENSION))) ?></span>
                            </span>
                        </label>
                        <button type="submit" class="btn secondary"><?= e(t('gallery_rename_btn')) ?></button>
                        <button type="button" class="btn secondary" data-gallery-rename-cancel><?= e(t('gallery_cancel')) ?></button>
                    </form>
                </td>
            </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<p class="ww-media-empty" data-files-no-results hidden><?= e(t('files_no_results')) ?></p>

<?php else: ?>
<div class="gallery-manager-bar files-folder-bar files-topbar">
    <form method="get" action="<?= e(url('admin/files')) ?>">
        <label><?= e(t('files_folder')) ?>
            <select name="folder" onchange="this.form.submit()">
                <option value="__all__"<?= $fileFilter === 'all' ? ' selected' : '' ?>><?= e(t('files_folder_all')) ?> (<?= $fileTotal ?>)</option>
                <?php foreach ($fileFolders as $ff): ?>
                    <?php $ffName = (string)$ff['name']; ?>
                    <option value="<?= e($ffName === '' ? '__root__' : $ffName) ?>"<?= ($fileFilter !== 'all' && $ffName === $activeFileFolder) ? ' selected' : '' ?>>
                        <?= e($ffName === '' ? t('files_folder_root') : $ffName) ?> (<?= (int)$ff['count'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>

    <form method="post" action="<?= e(url('admin/files/folder-create')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('files_folder_new')) ?>
            <input type="text" name="name" maxlength="64" required placeholder="<?= e(t('gallery_folder_placeholder')) ?>">
        </label>
        <button type="submit" class="btn secondary"><?= e(t('gallery_folder_create')) ?></button>
    </form>

    <?php if ($fileFilter === 'folder' && $activeFileFolder !== ''): ?>
        <form method="post" action="<?= e(url('admin/files/folder-rename')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="folder" value="<?= e($activeFileFolder) ?>">
            <label><?= e(t('files_folder_rename')) ?>
                <input type="text" name="new_name" maxlength="64" required value="<?= e($activeFileFolder) ?>">
            </label>
            <button type="submit" class="btn secondary"><?= e(t('gallery_folder_rename_btn')) ?></button>
        </form>
        <span class="gallery-manager-spacer"></span>
        <?php if ($fileFolderUsed !== []): ?>
            <?php $filesFolderUsedHint = sprintf(t('files_folder_inuse'), implode(', ', $fileFolderUsed)); ?>
            <span class="btn files-locked-btn" title="<?= e($filesFolderUsedHint) ?>" aria-label="<?= e($filesFolderUsedHint) ?>">
                <span aria-hidden="true">🔒</span> <?= e(t('files_folder_delete')) ?>
            </span>
        <?php else: ?>
            <?php $ffCount = 0; foreach ($fileFolders as $ff) { if ((string)$ff['name'] === $activeFileFolder) { $ffCount = (int)$ff['count']; } } ?>
            <form method="post" action="<?= e(url('admin/files/folder-delete')) ?>" data-files-delete data-confirm="<?= e(sprintf(t('files_folder_delete_confirm'), $activeFileFolder, $ffCount)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="folder" value="<?= e($activeFileFolder) ?>">
                <button type="submit" class="btn danger"><?= e(t('files_folder_delete')) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <div class="files-top-upload">
        <?php $filesMax = admin_files_effective_max_size($config); ?>
        <form method="post" action="<?= e(url('admin/files/upload')) ?>" enctype="multipart/form-data" class="files-upload-form files-top-form" data-files-upload-form>
            <?= csrf_field() ?>
            <input type="hidden" name="folder" value="<?= e($fileFilter === 'folder' ? $activeFileFolder : '') ?>">
            <div class="files-upload-target">
                <?= e(t('files_upload_to')) ?>: <strong><?= e($fileFilter === 'folder' && $activeFileFolder !== '' ? $activeFileFolder : t('files_folder_root')) ?></strong>
            </div>
            <label class="files-dropzone files-dropzone-compact" data-files-dropzone>
                <input type="file" name="files[]" multiple required class="files-dropzone-input" data-files-input>
                <span class="files-dropzone-icon" aria-hidden="true">⬆️</span>
                <span class="files-dropzone-text"><?= e(t('files_dropzone_label')) ?></span>
                <span class="files-dropzone-selected" data-files-selected hidden></span>
            </label>
        </form>
    </div>
</div>
<p class="hint files-top-hint"><?= e(t('files_hint')) ?> <?= e(t('files_max_size')) ?>: <?= $filesMax > 0 ? max(1, (int)floor($filesMax / 1048576)) . ' MB' : e(t('files_max_unlimited')) ?>.</p>

<div class="files-tools">
    <div class="files-search">
        <input type="search" data-files-search placeholder="<?= e(t('files_search')) ?>" aria-label="<?= e(t('files_search')) ?>">
    </div>
    <span class="files-count" data-files-count data-label="<?= e(t('files_count')) ?>"><?= count($files) ?> <?= e(t('files_count')) ?></span>
</div>

<?php if ($files !== []): ?>
<form method="post" action="<?= e(url('admin/files/copy')) ?>" class="gallery-copy-bar" data-files-copy-bar hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="view" value="<?= e($fileFilter) ?>">
    <input type="hidden" name="back_folder" value="<?= e($activeFileFolder) ?>">
    <div class="gallery-copy-top">
        <span class="gallery-copy-title"><?= e(t('files_copy_to')) ?>:</span>
        <span class="gallery-copy-count" data-files-copy-count></span>
    </div>
    <div class="gallery-copy-controls">
        <label class="gallery-copy-target"><span class="sr-only"><?= e(t('files_copy_to')) ?></span>
            <select name="to_folder" required aria-label="<?= e(t('files_copy_to')) ?>">
                <?php foreach ($fileFolders as $ff): ?>
                    <?php $ffName = (string)$ff['name']; ?>
                    <option value="<?= e($ffName === '' ? '__root__' : $ffName) ?>"><?= e($ffName === '' ? t('files_folder_root') : $ffName) ?> (<?= (int)$ff['count'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <span data-files-copy-names hidden></span>
        <button type="submit" class="gallery-copy-icon" title="<?= e(t('files_copy_btn')) ?>" aria-label="<?= e(t('files_copy_btn')) ?>"><span aria-hidden="true">📋</span></button>
        <button type="submit" class="gallery-copy-icon" formaction="<?= e(url('admin/files/move')) ?>" data-files-move-btn data-files-move-confirm="<?= e(t('files_move_confirm')) ?>" title="<?= e(t('files_move_hint')) ?>" aria-label="<?= e(t('files_move_btn')) ?>"><span aria-hidden="true">✂️</span></button>
        <button type="button" class="gallery-copy-icon" data-files-clear-btn title="<?= e(t('files_copy_clear')) ?>" aria-label="<?= e(t('files_copy_clear')) ?>"><span aria-hidden="true">❌</span></button>
    </div>
</form>
<?php endif; ?>

<table class="table users-table files-table" data-files-table>
    <thead>
        <tr>
            <th class="files-select-col"><span class="files-select-head"><input type="checkbox" data-files-select-all aria-label="<?= e(t('files_select_all_files')) ?>" title="<?= e(t('files_copy_select')) ?>"><span class="files-select-icon" aria-hidden="true" title="<?= e(t('files_copy_select')) ?>">☑</span></span></th>
            <th><?= e(t('files_name')) ?></th><?php if ($fileFilter === 'all'): ?><th><?= e(t('files_folder')) ?></th><?php endif; ?>
            <th><?= e(t('files_type')) ?></th>
            <th><?= e(t('files_size')) ?></th>
            <th><?= e(t('files_date')) ?></th>
            <th><?= e(t('files_actions')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if ($files === []): ?>
        <tr><td colspan="<?= $fileFilter === 'all' ? 7 : 6 ?>"><?= e(t('files_empty')) ?></td></tr>
    <?php else: ?>
        <?php $fileIndex = 0; foreach ($files as $file): $fileIndex++; ?>
            <?php
            $name = (string)$file['name'];
            $type = (string)$file['type'];
            $ext = (string)$file['ext'];
            $icon = $type === 'video' ? '▶'
                : ($type === 'audio' ? '♪'
                : ($type === 'pdf' ? 'PDF' : strtoupper(substr($ext, 0, 4))));
            $previewMeta = ($typeLabels[$type] ?? $typeLabels['file']) . ' · ' . $file['sizeLabel'];
            $fileFolder = (string)($file['folder'] ?? '');
            $fileKey = (string)($file['key'] ?? ($fileFolder !== '' ? $fileFolder . '/' : '') . $name);
            $used = upload_is_used($fileKey, $uploadUsage);
            $usedDesc = $used ? upload_usage_describe($fileKey, $uploadUsage) : '';
            ?>
            <tr data-file-row data-name="<?= e($name) ?>" data-folder="<?= e($fileFolder) ?>" data-display-name="<?= e($fileKey) ?>"<?= $used ? ' data-used="1"' : '' ?>>
                <td class="files-select-col" data-label="<?= e(t('files_copy_select')) ?>">
                    <input type="checkbox" data-files-select value="<?= e($fileKey) ?>" aria-label="<?= e($fileKey) ?>">
                </td>
                <td data-label="<?= e(t('files_name')) ?>">
                    <span class="files-name-cell">
                        <?php if ($type === 'image'): ?>
                            <img class="files-thumb" src="<?= e($file['url']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="files-icon" aria-hidden="true"><?= e($icon) ?></span>
                        <?php endif; ?>
                        <a href="<?= e($file['url']) ?>" target="_blank" rel="noopener"
                           data-preview-url="<?= e($file['url']) ?>"
                           data-preview-type="<?= e($type) ?>"
                           data-preview-name="<?= e($name) ?>"
                           data-preview-meta="<?= e($previewMeta) ?>"><?= e($name) ?></a>
                        <?php if ($used): ?>
                            <span class="files-inuse" title="<?= e($usedDesc) ?>" aria-label="<?= e($usedDesc) ?>">🔒</span>
                        <?php endif; ?>
                    </span>
                </td>
                <?php if ($fileFilter === 'all'): ?><td data-label="<?= e(t('files_folder')) ?>"><?= e($fileFolder === '' ? t('files_folder_root') : $fileFolder) ?></td><?php endif; ?>
                <td data-label="<?= e(t('files_type')) ?>"><?= e($typeLabels[$type] ?? $typeLabels['file']) ?></td>
                <td data-label="<?= e(t('files_size')) ?>"><?= e($file['sizeLabel']) ?></td>
                <td data-label="<?= e(t('files_date')) ?>"><?= e(date('Y-m-d H:i', (int)$file['modified'])) ?></td>
                <td data-label="<?= e(t('files_actions')) ?>">
                    <div class="table-icon-actions">
                        <a class="icon-action" href="<?= e($file['url']) ?>" target="_blank" rel="noopener"
                           title="<?= e(t('view')) ?>" aria-label="<?= e(t('view')) ?>: <?= e($name) ?>"
                           data-preview-url="<?= e($file['url']) ?>"
                           data-preview-type="<?= e($type) ?>"
                           data-preview-name="<?= e($name) ?>"
                           data-preview-meta="<?= e($previewMeta) ?>"><span aria-hidden="true">👁️</span></a>
                        <?php if ($used): ?>
                            <span class="icon-action icon-action-locked" title="<?= e($usedDesc) ?>" aria-label="<?= e($usedDesc) ?>"><span aria-hidden="true">🔒</span></span>
                        <?php else: ?>
<button type="button" class="icon-action" data-files-rename-toggle title="<?= e(t('files_rename_btn')) ?>" aria-expanded="false" aria-controls="files-rename-<?= (int)$fileIndex ?>" aria-label="<?= e(t('files_rename_btn')) ?>: <?= e($fileKey) ?>"><span aria-hidden="true">✏️</span></button>
                                                        <form method="post" action="<?= e(url('admin/files/delete')) ?>" data-files-delete data-confirm="<?= e(t('files_delete_confirm')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="name" value="<?= e($name) ?>">
                                <input type="hidden" name="folder" value="<?= e($fileFolder) ?>">
                                <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>: <?= e($name) ?>"><span aria-hidden="true">🗑️</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php if (!$used): ?>
            <tr class="gallery-rename-row" data-files-rename="<?= (int)$fileIndex ?>" hidden>
                <td colspan="<?= $fileFilter === 'all' ? 7 : 6 ?>">
                    <form method="post" action="<?= e(url('admin/files/rename')) ?>" class="gallery-rename-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="folder" value="<?= e($fileFolder) ?>">
                        <input type="hidden" name="name" value="<?= e($name) ?>">
                        <input type="hidden" name="view" value="<?= e($fileFilter) ?>">
                        <label><?= e(t('files_rename_btn')) ?>
                            <span class="gallery-rename-input">
                                <input type="text" name="new_name" maxlength="120" required value="<?= e(pathinfo($name, PATHINFO_FILENAME)) ?>" aria-label="<?= e(t('files_rename_btn')) ?>: <?= e($fileKey) ?>"><span class="gallery-rename-ext"><?= $ext !== '' ? '.' . e(strtolower($ext)) : '' ?></span>
                            </span>
                        </label>
                        <button type="submit" class="btn secondary"><?= e(t('files_rename_btn')) ?></button>
                        <button type="button" class="btn secondary" data-files-rename-cancel><?= e(t('gallery_cancel')) ?></button>
                    </form>
                </td>
            </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<p class="ww-media-empty" data-files-no-results hidden><?= e(t('files_no_results')) ?></p>
<?php endif; ?>

<dialog id="files-preview" class="ww-media-dialog files-preview" aria-labelledby="files-preview-title">
    <div class="ww-media-head">
        <h2 id="files-preview-title" data-preview-title><?= e(t('files_preview_title')) ?></h2>
        <button type="button" class="ww-media-close" data-preview-close aria-label="<?= e(t('editor_media_close')) ?>">×</button>
    </div>
    <div class="files-preview-stage">
        <button type="button" class="files-preview-nav files-preview-prev" data-preview-prev aria-label="<?= e(t('gallery_prev')) ?>" title="<?= e(t('gallery_prev')) ?>" hidden>‹</button>
        <div class="files-preview-body" data-preview-body></div>
        <button type="button" class="files-preview-nav files-preview-next" data-preview-next aria-label="<?= e(t('gallery_next')) ?>" title="<?= e(t('gallery_next')) ?>" hidden>›</button>
    </div>
    <div class="files-preview-foot">
        <span class="files-preview-meta" data-preview-meta></span>
        <span class="files-preview-count" data-preview-count hidden></span>
        <a class="files-preview-open" href="#" target="_blank" rel="noopener" data-preview-open><?= e(t('files_preview_new_tab')) ?></a>
    </div>
</dialog>

<script>
(function () {
    'use strict';
    const dropzone = document.querySelector('[data-files-dropzone]');
    const fileInput = document.querySelector('[data-files-input]');
    const fileSelected = document.querySelector('[data-files-selected]');
    const selectedTpl = <?= json_encode(t('files_dropzone_selected'), JSON_UNESCAPED_UNICODE) ?>;

    function updateSelectedLabel() {
        if (!fileInput || !fileSelected) return;
        const list = fileInput.files ? Array.from(fileInput.files) : [];
        if (list.length === 0) {
            fileSelected.textContent = '';
            fileSelected.hidden = true;
            return;
        }
        const names = list.slice(0, 4).map(function (f) { return f.name; }).join(', ');
        const suffix = list.length > 4 ? ', …' : '';
        fileSelected.textContent = selectedTpl.replace('%d', String(list.length)) + ': ' + names + suffix;
        fileSelected.hidden = false;
    }

    if (dropzone && fileInput) {
        let dragDepth = 0;
        const uploadForm = dropzone.closest('form');
        let autoSubmitting = false;

        function submitUpload() {
            if (!uploadForm || autoSubmitting || !fileInput.files || fileInput.files.length === 0) {
                return;
            }
            autoSubmitting = true;
            if (typeof uploadForm.requestSubmit === 'function') {
                uploadForm.requestSubmit();
            } else {
                uploadForm.submit();
            }
        }

        fileInput.addEventListener('change', function () {
            updateSelectedLabel();
            submitUpload();
        });
        dropzone.addEventListener('dragenter', function (e) {
            e.preventDefault();
            dragDepth++;
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (e.dataTransfer) {
                e.dataTransfer.dropEffect = 'copy';
            }
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', function (e) {
            e.preventDefault();
            dragDepth = Math.max(0, dragDepth - 1);
            if (dragDepth === 0) {
                dropzone.classList.remove('is-dragover');
            }
        });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dragDepth = 0;
            dropzone.classList.remove('is-dragover');
            if (!e.dataTransfer || !e.dataTransfer.files || e.dataTransfer.files.length === 0) {
                return;
            }
            let copied = false;
            if (typeof DataTransfer === 'function') {
                const dt = new DataTransfer();
                Array.from(e.dataTransfer.files).forEach(function (file) {
                    dt.items.add(file);
                });
                fileInput.files = dt.files;
                copied = true;
            }
            updateSelectedLabel();
            if (copied) {
                submitUpload();
            }
        });
    }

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

    // Galerie-Kopieren: Auswahl zaehlen, Kopier-Leiste ein-/ausblenden.
    const copyBar = document.querySelector('[data-gallery-copy-bar]');
    const copyCount = copyBar ? copyBar.querySelector('[data-gallery-copy-count]') : null;
    const copyNames = copyBar ? copyBar.querySelector('[data-gallery-copy-names]') : null;
    const selectAll = document.querySelector('[data-gallery-select-all]');
    const copyTpl = <?= json_encode(t('gallery_copy_selected_n'), JSON_UNESCAPED_UNICODE) ?>;
    const moveBtn = copyBar ? copyBar.querySelector('[data-gallery-move-btn]') : null;
    function visibleChecked() {
        return Array.from(document.querySelectorAll('[data-gallery-select]:checked')).filter(function (cb) {
            const row = cb.closest('[data-file-row]');
            return row && !row.hidden;
        });
    }
    function syncCopyBar() {
        if (!copyBar) return;
        const checked = visibleChecked();
        // Verschieben bleibt aktiv: verwendete Bilder werden nach Rueckfrage
        // stehen gelassen (serverseitig doppelt abgesichert).
        copyBar.hidden = checked.length === 0;
        if (copyCount) copyCount.textContent = copyTpl.replace('%d', String(checked.length));
        if (copyNames) {
            copyNames.innerHTML = '';
            checked.forEach(function (cb) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'names[]';
                input.value = cb.value;
                copyNames.appendChild(input);
            });
        }
        if (selectAll) {
            const visible = Array.from(document.querySelectorAll('[data-gallery-select]')).filter(function (cb) {
                const row = cb.closest('[data-file-row]');
                return row && !row.hidden;
            });
            selectAll.checked = visible.length > 0 && visible.every(function (cb) { return cb.checked; });
        }
    }
    document.querySelectorAll('[data-gallery-select]').forEach(function (cb) {
        cb.addEventListener('change', syncCopyBar);
    });
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('[data-gallery-select]').forEach(function (cb) {
                const row = cb.closest('[data-file-row]');
                if (row && !row.hidden) cb.checked = selectAll.checked;
            });
            syncCopyBar();
        });
    }
    if (search) search.addEventListener('input', syncCopyBar);
    syncCopyBar();

    // Verschieben mit verwendeten Bildern: erst Rueckfrage, sonst abbrechen.
    // Klick-basiert (nicht submit/submitter) -- zuverlaessig in allen Browsern.
    if (moveBtn) {
        moveBtn.addEventListener('click', function (event) {
            const hasUsed = visibleChecked().some(function (cb) {
                const row = cb.closest('[data-file-row]');
                return row && row.dataset.used === '1';
            });
            if (hasUsed && !window.confirm(moveBtn.dataset.galleryMoveConfirm || moveBtn.title || '')) {
                event.preventDefault();
            }
        });
    }

    // Auswahl aufheben (Icon-Karte): alle Haken loeschen, Leiste schliesst.
    const clearBtn = copyBar ? copyBar.querySelector('[data-gallery-clear-btn]') : null;
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-gallery-select]').forEach(function (cb) { cb.checked = false; });
            syncCopyBar();
        });
    }

    // Dateien-Kopieren: gleiche Idee wie oben, eigener Auswahl-Satz (Schluessel statt Namen).
    const filesBar = document.querySelector('[data-files-copy-bar]');
    const filesCount = filesBar ? filesBar.querySelector('[data-files-copy-count]') : null;
    const filesNames = filesBar ? filesBar.querySelector('[data-files-copy-names]') : null;
    const filesSelectAll = document.querySelector('[data-files-select-all]');
    const filesTpl = <?= json_encode(t('files_copy_selected_n'), JSON_UNESCAPED_UNICODE) ?>;
    const filesMoveBtn = filesBar ? filesBar.querySelector('[data-files-move-btn]') : null;
    function visibleCheckedFiles() {
        return Array.from(document.querySelectorAll('[data-files-select]:checked')).filter(function (cb) {
            const row = cb.closest('[data-file-row]');
            return row && !row.hidden;
        });
    }
    function syncFilesBar() {
        if (!filesBar) return;
        const checked = visibleCheckedFiles();
        filesBar.hidden = checked.length === 0;
        if (filesCount) filesCount.textContent = filesTpl.replace('%d', String(checked.length));
        if (filesNames) {
            filesNames.innerHTML = '';
            checked.forEach(function (cb) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'keys[]';
                input.value = cb.value;
                filesNames.appendChild(input);
            });
        }
        if (filesSelectAll) {
            const visible = Array.from(document.querySelectorAll('[data-files-select]')).filter(function (cb) {
                const row = cb.closest('[data-file-row]');
                return row && !row.hidden;
            });
            filesSelectAll.checked = visible.length > 0 && visible.every(function (cb) { return cb.checked; });
        }
    }
    document.querySelectorAll('[data-files-select]').forEach(function (cb) {
        cb.addEventListener('change', syncFilesBar);
    });
    if (filesSelectAll) {
        filesSelectAll.addEventListener('change', function () {
            document.querySelectorAll('[data-files-select]').forEach(function (cb) {
                const row = cb.closest('[data-file-row]');
                if (row && !row.hidden) cb.checked = filesSelectAll.checked;
            });
            syncFilesBar();
        });
    }
    if (search) search.addEventListener('input', syncFilesBar);
    syncFilesBar();
    if (filesMoveBtn) {
        filesMoveBtn.addEventListener('click', function (event) {
            const hasUsed = visibleCheckedFiles().some(function (cb) {
                const row = cb.closest('[data-file-row]');
                return row && row.dataset.used === '1';
            });
            if (hasUsed && !window.confirm(filesMoveBtn.dataset.filesMoveConfirm || filesMoveBtn.title || '')) {
                event.preventDefault();
            }
        });
    }
    const filesClearBtn = filesBar ? filesBar.querySelector('[data-files-clear-btn]') : null;
    if (filesClearBtn) {
        filesClearBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-files-select]').forEach(function (cb) { cb.checked = false; });
            syncFilesBar();
        });
    }

    // Galerie-Bild umbenennen: Inline-Formular unter der Zeile oeffnen/schliessen.
    document.querySelectorAll('[data-gallery-rename-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = (btn.getAttribute('aria-controls') || '').replace('gallery-rename-', '');
            const row = document.querySelector('[data-gallery-rename="' + id + '"]');
            if (!row) return;
            document.querySelectorAll('[data-gallery-rename]').forEach(function (r) { if (r !== row) r.hidden = true; });
            document.querySelectorAll('[data-gallery-rename-toggle]').forEach(function (b) { if (b !== btn) b.setAttribute('aria-expanded', 'false'); });
            row.hidden = !row.hidden;
            btn.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
            if (!row.hidden) {
                const input = row.querySelector('input[name="new_name"]');
                if (input) { input.focus(); input.select(); }
            }
        });
    });
    document.querySelectorAll('[data-gallery-rename-cancel]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('[data-gallery-rename]');
            if (row) row.hidden = true;
        });
    });

    // Datei umbenennen (Dateien-Tab): Inline-Formular unter der Zeile.
    document.querySelectorAll('[data-files-rename-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = (btn.getAttribute('aria-controls') || '').replace('files-rename-', '');
            const row = document.querySelector('[data-files-rename="' + id + '"]');
            if (!row) return;
            document.querySelectorAll('[data-files-rename]').forEach(function (r) { if (r !== row) r.hidden = true; });
            document.querySelectorAll('[data-files-rename-toggle]').forEach(function (b) { if (b !== btn) b.setAttribute('aria-expanded', 'false'); });
            row.hidden = !row.hidden;
            btn.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
            if (!row.hidden) {
                const input = row.querySelector('input[name="new_name"]');
                if (input) { input.focus(); input.select(); }
            }
        });
    });
    document.querySelectorAll('[data-files-rename-cancel]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('[data-files-rename]');
            if (row) row.hidden = true;
        });
    });

    document.querySelectorAll('[data-files-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm || '')) {
                event.preventDefault();
            }
        });
    });

    const preview = document.getElementById('files-preview');
    const previewTitle = preview ? preview.querySelector('[data-preview-title]') : null;
    const previewBody = preview ? preview.querySelector('[data-preview-body]') : null;
    const previewMeta = preview ? preview.querySelector('[data-preview-meta]') : null;
    const previewCount = preview ? preview.querySelector('[data-preview-count]') : null;
    const previewOpen = preview ? preview.querySelector('[data-preview-open]') : null;
    const previewClose = preview ? preview.querySelector('[data-preview-close]') : null;
    const previewPrev = preview ? preview.querySelector('[data-preview-prev]') : null;
    const previewNext = preview ? preview.querySelector('[data-preview-next]') : null;
    const inlineUnavailable = <?= json_encode(t('files_preview_inline_unavailable'), JSON_UNESCAPED_UNICODE) ?>;
    let previewItems = [];
    let previewIndex = -1;

    function collectPreviewItems() {
        const list = [];
        document.querySelectorAll('[data-file-row]').forEach(function (row) {
            if (row.hidden) return;
            const trigger = row.querySelector('[data-preview-url]');
            if (trigger) {
                list.push(trigger);
            }
        });
        return list;
    }

    function syncPreviewNav() {
        const hasNav = previewItems.length > 1 && previewIndex >= 0;
        if (preview) {
            preview.classList.toggle('has-nav', hasNav);
        }
        if (previewPrev) {
            previewPrev.hidden = !hasNav;
        }
        if (previewNext) {
            previewNext.hidden = !hasNav;
        }
        if (previewCount) {
            previewCount.hidden = !hasNav;
            previewCount.textContent = hasNav ? (previewIndex + 1) + ' / ' + previewItems.length : '';
        }
    }

    function clearPreview() {
        if (previewBody) {
            previewBody.replaceChildren();
        }
    }

    function closePreview() {
        if (preview && preview.open) {
            preview.close();
        }
    }

    function renderPreviewItem(trigger) {
        const url = trigger.dataset.previewUrl || '';
        const type = trigger.dataset.previewType || 'file';
        const name = trigger.dataset.previewName || '';

        clearPreview();
        if (previewTitle) {
            previewTitle.textContent = name;
        }
        if (previewMeta) {
            previewMeta.textContent = trigger.dataset.previewMeta || '';
        }
        if (previewOpen) {
            previewOpen.href = url;
        }

        let media;
        if (type === 'image') {
            media = document.createElement('img');
            media.src = url;
            media.alt = name;
        } else if (type === 'video') {
            media = document.createElement('video');
            media.src = url;
            media.controls = true;
            media.playsInline = true;
            media.preload = 'metadata';
        } else if (type === 'audio') {
            // Eigenes Audio-Element statt <video>: so zeigt der Browser eine
            // passende Leiste und keine schwarze Flaeche.
            media = document.createElement('div');
            media.className = 'files-preview-audio';
            const track = document.createElement('div');
            track.className = 'files-preview-audio-icon';
            track.setAttribute('aria-hidden', 'true');
            track.textContent = '♪';
            const player = document.createElement('audio');
            player.src = url;
            player.controls = true;
            player.preload = 'metadata';
            // Ein sprechender Name hilft Screenreadern; sichtbar steht er im Kopf.
            player.setAttribute('aria-label', name);
            media.append(track, player);
        } else if (type === 'pdf') {
            media = document.createElement('iframe');
            media.src = url;
            media.title = name;
        } else {
            media = document.createElement('div');
            media.className = 'files-preview-fallback';
            const icon = document.createElement('span');
            icon.className = 'files-preview-fallback-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = '📄';
            const text = document.createElement('p');
            text.textContent = inlineUnavailable;
            media.append(icon, text);
        }

        previewBody.append(media);
        syncPreviewNav();
    }

    function openPreview(trigger) {
        const url = trigger.dataset.previewUrl || '';
        if (!preview || typeof preview.showModal !== 'function' || !previewBody) {
            window.open(url, '_blank', 'noopener');
            return;
        }

        previewItems = collectPreviewItems();
        const row = trigger.closest('[data-file-row]');
        const rowTrigger = row ? row.querySelector('[data-preview-url]') : trigger;
        previewIndex = previewItems.indexOf(rowTrigger);
        if (previewIndex < 0 && url) {
            previewIndex = previewItems.findIndex(function (item) {
                return (item.dataset.previewUrl || '') === url;
            });
        }

        renderPreviewItem(trigger);
        if (!preview.open) {
            preview.showModal();
        }
    }

    function stepPreview(delta) {
        if (!preview || !preview.open || previewItems.length < 2 || previewIndex < 0) {
            return;
        }
        previewIndex = (previewIndex + delta + previewItems.length) % previewItems.length;
        renderPreviewItem(previewItems[previewIndex]);
    }

    document.querySelectorAll('[data-preview-url]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            openPreview(trigger);
        });
    });
    if (previewPrev) {
        previewPrev.addEventListener('click', function () { stepPreview(-1); });
    }
    if (previewNext) {
        previewNext.addEventListener('click', function () { stepPreview(1); });
    }
    if (previewClose) {
        previewClose.addEventListener('click', closePreview);
    }
    if (preview) {
        preview.addEventListener('click', function (event) {
            if (event.target === preview) {
                closePreview();
            }
        });
        preview.addEventListener('keydown', function (event) {
            if (!preview.open || previewItems.length < 2) return;
            if (event.altKey || event.ctrlKey || event.metaKey) return;
            const tag = event.target && event.target.tagName ? event.target.tagName.toUpperCase() : '';
            if (tag === 'AUDIO' || tag === 'VIDEO' || tag === 'INPUT' || tag === 'TEXTAREA') return;
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                stepPreview(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                stepPreview(1);
            }
        });
        preview.addEventListener('close', function () {
            previewItems = [];
            previewIndex = -1;
            syncPreviewNav();
            clearPreview();
        });
    }
})();
</script>
