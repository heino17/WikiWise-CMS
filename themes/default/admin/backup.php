<?php
$snapshots = $snapshots ?? [];
$maxUpload = (int)($max_upload ?? 0);
$retention = (int)($retention ?? 0);
$zipAvailable = (bool)($zip_available ?? false);
$snapshotDirReady = (bool)($snapshot_dir_ready ?? false);
$integrity = is_array($integrity ?? null) ? $integrity : integrity_scan();
$integrityOk = !empty($integrity['ok']);
$demoPreview = is_array($demo_preview ?? null) ? $demo_preview : (demo_feature_enabled() ? demo_export_preview() : null);
$readmeSync = is_array($readme_sync ?? null) ? $readme_sync : (demo_feature_enabled() ? demo_readme_sync_status() : []);
?>
<h1><?= e(t('backups')) ?></h1>
<p class="hint"><?= e(t('backup_intro')) ?></p>

<div class="integrity-status-box<?= $integrityOk ? ' is-ok' : ' is-bad' ?>">
    <span class="integrity-pill<?= $integrityOk ? ' is-ok' : ' is-bad' ?>">
        <?= $integrityOk ? '✓' : '✗' ?>
        <?= e($integrityOk
            ? t('integrity_status_ok')
            : sprintf(t('integrity_status_bad'), (int)($integrity['broken'] ?? 0), (int)($integrity['total'] ?? 0))) ?>
    </span>
    <span class="integrity-meta"><?= e(sprintf(
        t('integrity_checked'),
        date('d.m.Y H:i:s', (int)($integrity['checked_at'] ?? time())),
        (int)($integrity['total'] ?? 0)
    )) ?></span>
    <?php if (!$integrityOk): ?>
        <a href="<?= e(url('admin/security#integrity')) ?>"><?= e(t('integrity_open_details')) ?></a>
    <?php endif; ?>
</div>

<?php if (!$zipAvailable): ?>
    <div class="flash error"><?= e(t('backup_err_zip_unavailable')) ?></div>
<?php endif; ?>

<div class="backup-toolbar">
    <form method="post" action="<?= e(url('admin/backups/snapshot')) ?>">
        <?= csrf_field() ?>
        <button type="submit" <?= $zipAvailable ? '' : 'disabled' ?>><?= e(t('backup_snapshot_create')) ?></button>
    </form>
    <a class="btn backup-secondary" href="<?= e(url('admin/backup')) ?>"><?= e(t('backup_download_data')) ?></a>
    <a class="btn backup-secondary" href="<?= e(url('admin/backup-full')) ?>"><?= e(t('backup_download_full')) ?></a>
</div>
<p class="hint"><?= e(t('backup_download_hint')) ?></p>

<h2><?= e(t('backup_snapshots')) ?></h2>
<p class="hint">
    <?= e(sprintf(t('backup_snapshots_hint'), $retention)) ?>
    <?php if (!$snapshotDirReady && $zipAvailable): ?>
        <br><?= e(t('backup_snapshot_dir_error')) ?>
    <?php endif; ?>
</p>

<?php if ($snapshots === []): ?>
    <p class="hint"><?= e(t('backup_no_snapshots')) ?></p>
<?php else: ?>
    <ul class="backup-list">
        <?php foreach ($snapshots as $snapshot): ?>
            <?php
            $name = (string)($snapshot['name'] ?? '');
            $valid = !empty($snapshot['valid']);
            $isPreRestore = !empty($snapshot['pre_restore']);
            ?>
            <li class="backup-item">
                <div class="backup-meta">
                    <div class="backup-name"><?= e($name) ?></div>
                    <div class="backup-sub">
                        <?= e(date('Y-m-d H:i', (int)($snapshot['mtime'] ?? 0))) ?>
                        · <?= e((string)($snapshot['sizeLabel'] ?? '')) ?>
                        <?php if (isset($snapshot['entries']) && $snapshot['entries'] !== null): ?>
                            · <?= e(sprintf(t('backup_entries'), (int)$snapshot['entries'])) ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($isPreRestore): ?>
                        <span class="backup-badge"><?= e(t('backup_pre_restore')) ?></span>
                    <?php endif; ?>
                    <?php if (!$valid): ?>
                        <span class="backup-badge backup-badge-error"><?= e(t('backup_invalid')) ?></span>
                    <?php endif; ?>
                </div>
                <div class="backup-actions">
                    <?php if ($valid): ?>
                        <a class="btn backup-secondary" href="<?= e(url('admin/backups/download?name=' . rawurlencode($name))) ?>"><?= e(t('backup_download')) ?></a>
                        <details class="backup-confirm">
                            <summary class="btn backup-secondary"><?= e(t('backup_restore')) ?></summary>
                            <div class="backup-confirm-body">
                                <p class="hint"><?= e(t('backup_restore_confirm')) ?></p>
                                <div class="backup-confirm-actions">
                                    <form method="post" action="<?= e(url('admin/backups/restore')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="name" value="<?= e($name) ?>">
                                        <button type="submit"><?= e(t('backup_restore_button')) ?></button>
                                    </form>
                                    <button type="button" class="btn-link" data-backup-confirm-cancel><?= e(t('cancel')) ?></button>
                                </div>
                            </div>
                        </details>
                    <?php endif; ?>
                    <details class="backup-confirm">
                        <summary class="link-btn"><?= e(t('backup_delete')) ?></summary>
                        <div class="backup-confirm-body">
                            <div class="backup-confirm-actions">
                                <form method="post" action="<?= e(url('admin/backups/delete')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($name) ?>">
                                    <button type="submit" class="link-btn"><?= e(t('backup_delete_button')) ?></button>
                                </form>
                                <button type="button" class="btn-link" data-backup-confirm-cancel><?= e(t('cancel')) ?></button>
                            </div>
                        </div>
                    </details>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<details class="backup-upload">
    <summary><?= e(t('backup_restore_upload')) ?></summary>
    <form method="post" action="<?= e(url('admin/backups/restore-upload')) ?>" enctype="multipart/form-data" class="backup-upload-form">
        <?= csrf_field() ?>
        <p class="hint"><?= e(sprintf(t('backup_upload_hint'), backup_format_size($maxUpload))) ?></p>
        <p class="hint"><?= e(t('backup_upload_note')) ?></p>
        <label class="backup-file">
            <span><?= e(t('backup_file')) ?></span>
            <input type="file" name="backup" accept=".zip,application/zip" required>
        </label>
        <label class="backup-check">
            <input type="checkbox" name="confirm" value="1" required>
            <span><?= e(t('backup_confirm_checkbox')) ?></span>
        </label>
        <button type="submit" <?= $zipAvailable ? '' : 'disabled' ?>><?= e(t('backup_restore_upload_button')) ?></button>
    </form>
</details>

<?php // Demo-Bereich nur, wenn die Demo-Funktion in den Einstellungen aktiv ist. ?>
<?php if (demo_feature_enabled()): ?>
    <h2><?= e(t('demo_title')) ?></h2>
    <p class="hint"><?= e(t('demo_intro')) ?></p>

    <div class="backup-toolbar backup-readme-sync">
        <form method="post" action="<?= e(url('admin/backups/readme-sync')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn backup-secondary"><?= e(t('readme_sync')) ?></button>
        </form>
        <span class="backup-readme-states">
            <?php foreach ($readmeSync as $item): ?>
                <?php
                $hasLocal = !empty($item['local_exists']);
                $hasSource = !empty($item['source_exists']);
                $hasPage = !empty($item['page_exists']);
                $isCurrent = $hasLocal && $hasSource && $hasPage && !empty($item['up_to_date']);
                $stateKey = !$hasSource
                    ? 'readme_sync_status_no_file'
                    : (!$hasLocal
                        ? 'readme_sync_status_no_local'
                        : (!$hasPage
                            ? 'readme_sync_status_no_page'
                            : ($isCurrent ? 'readme_sync_status_current' : 'readme_sync_status_stale')));
                ?>
                <span class="backup-readme-state<?= $isCurrent ? ' is-ok' : ' is-stale' ?>"><?= e((string)$item['file']) ?> → <?= e((string)$item['slug']) ?>: <?= e(t($stateKey)) ?></span>
            <?php endforeach; ?>
        </span>
    </div>
    <p class="hint"><?= e(t('readme_sync_hint')) ?></p>

    <?php if (is_array($demoPreview)): ?>
        <form method="post" action="<?= e(url('admin/backups/demo-export')) ?>" class="backup-upload-form backup-demo-form">
            <?= csrf_field() ?>
            <label class="backup-file">
                <span><?= e(t('demo_export_name')) ?></span>
                <input type="text" name="name" value="<?= e((string)$demoPreview['name']) ?>" maxlength="80" required>
            </label>
            <p class="hint"><?= e(t('demo_export_name_hint')) ?></p>
            <div class="backup-demo-facts">
                <span><strong><?= e(t('theme')) ?>:</strong> <?= e((string)$demoPreview['theme']) ?></span>
                <span><strong><?= e(t('pages')) ?>:</strong> <?= (int)$demoPreview['pages'] ?></span>
                <span><strong><?= e(t('files_count')) ?>:</strong> <?= (int)$demoPreview['used_files'] ?> / <?= (int)$demoPreview['all_files'] ?></span>
            </div>
            <?php if ((int)$demoPreview['system_pages'] > 0): ?>
                <p class="hint"><?= e(sprintf(t('demo_export_system_pages'), (int)$demoPreview['system_pages'])) ?></p>
            <?php endif; ?>
            <?php if (($demoPreview['top'] ?? []) !== []): ?>
                <div class="backup-demo-top">
                    <span class="backup-demo-top-title"><?= e(t('demo_export_largest')) ?></span>
                    <ul>
                        <?php foreach ($demoPreview['top'] as $topFile): ?>
                            <li>
                                <span class="backup-demo-top-name"><?= e((string)$topFile['name']) ?></span>
                                <?php if (empty($topFile['used'])): ?>
                                    <span class="backup-demo-top-unused"><?= e(t('demo_export_unused')) ?></span>
                                <?php endif; ?>
                                <span class="backup-demo-top-size"><?= e(format_bytes((int)$topFile['bytes'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <input type="hidden" name="used_only" value="0">
            <label class="backup-check">
                <input type="checkbox" name="used_only" value="1" checked>
                <span>
                    <?= e(t('demo_export_used_only')) ?>
                    <span class="hint"><?= e(sprintf(
                        t('demo_export_used_summary'),
                        (int)$demoPreview['used_files'],
                        (int)$demoPreview['all_files'],
                        format_bytes((int)$demoPreview['used_bytes']),
                        format_bytes((int)$demoPreview['all_bytes'])
                    )) ?></span>
                </span>
            </label>
            <button type="submit" <?= $zipAvailable ? '' : 'disabled' ?>><?= e(t('demo_export')) ?></button>
        </form>
    <?php endif; ?>
    <p class="hint"><?= e(t('demo_contents')) ?></p>
    <p class="hint"><?= e(t('demo_privacy')) ?></p>

    <details class="backup-upload">
        <summary><?= e(t('demo_import')) ?></summary>
        <form method="post" action="<?= e(url('admin/backups/restore-upload')) ?>" enctype="multipart/form-data" class="backup-upload-form">
            <?= csrf_field() ?>
            <input type="hidden" name="kind" value="demo">
            <p class="hint"><?= e(t('demo_import_hint')) ?></p>
            <?php $demoLib = demo_library_list(); ?>
            <?php if ($demoLib !== []): ?>
                <label class="backup-file">
                    <span><?= e(t('demo_choice_label')) ?></span>
                    <select name="demo_choice">
                        <option value=""><?= e(t('demo_choice_none')) ?></option>
                        <?php foreach ($demoLib as $demo): ?>
                            <option value="<?= e($demo['file']) ?>"><?= e(demo_choice_label($demo)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <p class="hint"><?= e(t('demo_choice_or')) ?></p>
            <?php endif; ?>
            <label class="backup-file">
                <span><?= e(t('demo_file')) ?></span>
                <input type="file" name="backup" accept=".zip,application/zip" <?= $demoLib === [] ? 'required' : '' ?>>
            </label>
            <label class="backup-check">
                <input type="checkbox" name="confirm" value="1" required>
                <span><?= e(t('demo_import_confirm')) ?></span>
            </label>
            <button type="submit" <?= $zipAvailable ? '' : 'disabled' ?>><?= e(t('demo_import_button')) ?></button>
        </form>
    </details>
<?php endif; ?>


<script>
(function () {
    var confirms = Array.prototype.slice.call(document.querySelectorAll('details.backup-confirm'));
    function syncOpenState(details) {
        var actions = details.closest('.backup-actions');
        if (!actions) {
            return;
        }
        actions.classList.toggle('has-open-confirm', !!actions.querySelector('details.backup-confirm[open]'));
    }
    confirms.forEach(function (details) {
        details.addEventListener('toggle', function () {
            if (details.open) {
                confirms.forEach(function (other) {
                    if (other !== details && other.open) {
                        other.open = false;
                    }
                });
            }
            syncOpenState(details);
        });
    });
    document.querySelectorAll('[data-backup-confirm-cancel]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var details = btn.closest('details.backup-confirm');
            if (details) {
                details.open = false;
            }
        });
    });
})();
</script>
