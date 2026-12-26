<?php
$currentVersion = (string)($currentVersion ?? WIKIWISE_VERSION);
$latest = is_array($latest ?? null) ? $latest : [];
$updateAvailable = !empty($updateAvailable);
$writable = !empty($writable);
$zipAvailable = !empty($zipAvailable);
$repo = (string)($repo ?? 'heino17/WikiWise-CMS');
$checkedAt = (int)($latest['checked'] ?? 0);
$latestVersion = (string)($latest['version'] ?? '');
$latestTag = (string)($latest['tag'] ?? '');
$checkOk = !empty($latest['ok']);
$checkError = (string)($latest['error'] ?? '');
$backups = is_array($backups ?? null) ? $backups : [];
$backupsBytes = 0;
foreach ($backups as $b) { $backupsBytes += (int)($b['size'] ?? 0); }
?>
<h1><?= e(t('update_title')) ?></h1>
<p class="hint"><?= e(sprintf(t('update_hint'), $repo)) ?></p>

<?php if (!$zipAvailable): ?>
    <div class="flash error"><?= e(t('update_zip_unavailable')) ?></div>
<?php endif; ?>
<?php if (!$writable): ?>
    <div class="flash error"><?= e(t('update_not_writable')) ?></div>
<?php endif; ?>

<div class="update-status">
    <p><strong><?= e(t('update_current')) ?>:</strong> <?= e($currentVersion) ?></p>
    <p>
        <strong><?= e(t('update_latest')) ?>:</strong>
        <?php if ($checkOk): ?>
            <?= e($latestVersion) ?><?php if ($latestTag !== '' && $latestTag !== $latestVersion): ?> <span class="hint">(<?= e($latestTag) ?>)</span><?php endif; ?>
        <?php else: ?>
            <span class="hint">–</span>
        <?php endif; ?>
    </p>
    <p class="hint">
        <?= e($checkedAt > 0 ? sprintf(t('update_checked'), date('d.m.Y H:i', $checkedAt)) : t('update_never_checked')) ?>
        · <a href="https://github.com/<?= e($repo) ?>/tags" target="_blank" rel="noopener noreferrer"><?= e(t('update_repo_link')) ?></a>
    </p>
</div>

<?php if (!$checkOk): ?>
    <div class="flash error"><?= e(sprintf(t('update_check_failed'), $checkError !== '' ? $checkError : '?')) ?></div>
<?php elseif ($updateAvailable): ?>
    <div class="flash success"><?= e(sprintf(t('update_available'), $latestVersion)) ?></div>
<?php else: ?>
    <p class="hint"><?= e(t('update_up_to_date')) ?></p>
<?php endif; ?>

<div class="backup-toolbar">
    <?php if ($updateAvailable && $zipAvailable && $writable): ?>
        <form method="post" action="<?= e(url('admin/update/run')) ?>">
            <?= csrf_field() ?>
            <button type="submit"><?= e(sprintf(t('update_now'), $latestVersion)) ?></button>
        </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/update/check')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn backup-secondary"><?= e(t('update_check')) ?></button>
    </form>
</div>

<?php if ($backups): ?>
    <h2><?= e(t('update_backups_title')) ?></h2>
    <p class="hint"><?= e(sprintf(t('update_backups_hint'), (int)count($backups), format_bytes($backupsBytes))) ?></p>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col"><?= e(t('update_backup_file')) ?></th><th scope="col"><?= e(t('update_backup_size')) ?></th><th scope="col"><?= e(t('update_backup_date')) ?></th><th scope="col"><span class="sr-only"><?= e(t('update_backup_action')) ?></span></th></tr></thead>
        <tbody>
        <?php foreach ($backups as $b): ?>
            <tr>
                <td><code>data/updates/<?= e((string)$b['name']) ?></code></td>
                <td><?= e(format_bytes((int)$b['size'])) ?></td>
                <td><?= e(!empty($b['mtime']) ? date('d.m.Y H:i', (int)$b['mtime']) : '–') ?></td>
                <td>
                    <form method="post" action="<?= e(url('admin/update/backup-delete')) ?>" onsubmit="return confirm(<?= e(json_encode(sprintf(t('update_backup_delete_confirm'), (string)$b['name']))) ?>);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="backup" value="<?= e((string)$b['name']) ?>">
                        <button type="submit" class="btn backup-secondary"><?= e(t('update_backup_delete')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
