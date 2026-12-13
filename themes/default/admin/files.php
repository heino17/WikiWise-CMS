<?php
$files = $files ?? [];
$config = $config ?? admin_files_config();
$typeLabels = [
    'image' => t('editor_media_image'),
    'video' => t('editor_media_video'),
    'audio' => t('editor_media_audio'),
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
            <label class="files-dropzone" data-files-dropzone>
                <input type="file" name="files[]" multiple required class="files-dropzone-input" data-files-input>
                <span class="files-dropzone-icon" aria-hidden="true">⬆️</span>
                <span class="files-dropzone-text"><?= e(t('files_dropzone_label')) ?></span>
                <span class="files-dropzone-selected" data-files-selected hidden></span>
            </label>
            <button type="submit"><?= e(t('files_upload')) ?></button>
        </div>
    </form>
    <?php $filesMax = admin_files_effective_max_size($config); ?>
    <p class="hint"><?= e(t('files_hint')) ?> <?= e(t('files_max_size')) ?>: <?= $filesMax > 0 ? max(1, (int)floor($filesMax / 1048576)) . ' MB' : e(t('files_max_unlimited')) ?>.</p>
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
            $icon = $type === 'video' ? '▶'
                : ($type === 'audio' ? '♪'
                : ($type === 'pdf' ? 'PDF' : strtoupper(substr($ext, 0, 4))));
            $previewMeta = ($typeLabels[$type] ?? $typeLabels['file']) . ' · ' . $file['sizeLabel'];
            ?>
            <tr data-file-row data-name="<?= e($name) ?>">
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
                    </span>
                </td>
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
                        <form method="post" action="<?= e(url('admin/files/delete')) ?>" data-files-delete data-confirm="<?= e(t('files_delete_confirm')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="name" value="<?= e($name) ?>">
                            <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>: <?= e($name) ?>"><span aria-hidden="true">🗑️</span></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<p class="ww-media-empty" data-files-no-results hidden><?= e(t('files_no_results')) ?></p>

<dialog id="files-preview" class="ww-media-dialog files-preview" aria-labelledby="files-preview-title">
    <div class="ww-media-head">
        <h2 id="files-preview-title" data-preview-title><?= e(t('files_preview_title')) ?></h2>
        <button type="button" class="ww-media-close" data-preview-close aria-label="<?= e(t('editor_media_close')) ?>">×</button>
    </div>
    <div class="files-preview-body" data-preview-body></div>
    <div class="files-preview-foot">
        <span class="files-preview-meta" data-preview-meta></span>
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
        fileInput.addEventListener('change', updateSelectedLabel);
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
            if (typeof DataTransfer === 'function') {
                const dt = new DataTransfer();
                Array.from(e.dataTransfer.files).forEach(function (file) {
                    dt.items.add(file);
                });
                fileInput.files = dt.files;
            }
            updateSelectedLabel();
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
    const previewOpen = preview ? preview.querySelector('[data-preview-open]') : null;
    const previewClose = preview ? preview.querySelector('[data-preview-close]') : null;
    const inlineUnavailable = <?= json_encode(t('files_preview_inline_unavailable'), JSON_UNESCAPED_UNICODE) ?>;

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

    function openPreview(trigger) {
        const url = trigger.dataset.previewUrl || '';
        const type = trigger.dataset.previewType || 'file';
        const name = trigger.dataset.previewName || '';
        if (!preview || typeof preview.showModal !== 'function' || !previewBody) {
            window.open(url, '_blank', 'noopener');
            return;
        }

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
            media.loading = 'lazy';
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
        preview.showModal();
    }

    document.querySelectorAll('[data-preview-url]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            openPreview(trigger);
        });
    });
    if (previewClose) {
        previewClose.addEventListener('click', closePreview);
    }
    if (preview) {
        preview.addEventListener('click', function (event) {
            if (event.target === preview) {
                closePreview();
            }
        });
        preview.addEventListener('close', clearPreview);
    }
})();
</script>
