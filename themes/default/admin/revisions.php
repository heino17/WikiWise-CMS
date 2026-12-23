<?php
/**
 * Fruehere Fassungen einer Seite: wann, von wem, mit welchem Titel/Status –
 * und ein Knopf, um genau diese Fassung wiederherzustellen.
 */
$revisions = is_array($revisions ?? null) ? $revisions : [];
$page = is_array($page ?? null) ? $page : [];
$slug = (string)($slug ?? ($page['slug'] ?? ''));
$pageTitle = (string)($page['title'] ?? $slug);
$back = url('admin/pages/edit') . '?slug=' . urlencode($slug);
$fmtTime = static function (string $iso): string {
    $ts = strtotime($iso);
    return $ts !== false ? date('d.m.Y H:i', $ts) : $iso;
};
?>
<h1><?= e(sprintf(t('revisions_heading'), $pageTitle)) ?></h1>
<p class="hint"><?= e(t('revisions_hint')) ?></p>
<p class="pages-actions">
    <a class="btn secondary" href="<?= e($back) ?>"><?= e(t('back_to_edit')) ?></a>
    <a class="btn secondary" href="<?= e(url($slug)) ?>" target="_blank" rel="noopener"><?= e(t('view')) ?></a>
</p>

<?php if ($revisions === []): ?>
    <p class="ww-media-empty revisions-empty"><?= e(t('revisions_empty')) ?></p>
<?php else: ?>
<table class="table revisions-table">
    <thead>
        <tr>
            <th scope="col"><?= e(t('revisions_col_date')) ?></th>
            <th scope="col"><?= e(t('revisions_col_user')) ?></th>
            <th scope="col"><?= e(t('title')) ?></th>
            <th scope="col"><?= e(t('language')) ?></th>
            <th scope="col"><?= e(t('status')) ?></th>
            <th scope="col"><?= e(t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($revisions as $rev): ?>
        <?php
        $revPage = is_array($rev['page'] ?? null) ? $rev['page'] : [];
        $revTitle = (string)($rev['title'] ?? ($revPage['title'] ?? $slug));
        $revUser = trim((string)($rev['user'] ?? ''));
        $revLang = (string)($rev['lang'] ?? ($revPage['lang'] ?? ''));
        $revId = (string)($rev['id'] ?? '');
        $revPreviewHref = url('admin/pages/revisions/preview') . '?slug=' . urlencode($slug) . '&revision=' . urlencode($revId);
        ?>
        <tr>
            <td data-label="<?= e(t('revisions_col_date')) ?>"><?= e($fmtTime((string)($rev['time'] ?? ''))) ?></td>
            <td data-label="<?= e(t('revisions_col_user')) ?>"><?= e($revUser !== '' ? $revUser : '—') ?></td>
            <td data-label="<?= e(t('title')) ?>"><?= e($revTitle !== '' ? $revTitle : $slug) ?></td>
            <td data-label="<?= e(t('language')) ?>" class="page-lang">
                <?php if ($revLang !== ''): ?>
                    <span title="<?= e(lang_name($revLang)) ?>" aria-label="<?= e(lang_name($revLang)) ?>"><?= e(lang_flag($revLang)) ?></span>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
            <td data-label="<?= e(t('status')) ?>"><span class="status-pill"><?= e(page_status_label($revPage)) ?></span></td>
            <td data-label="<?= e(t('actions')) ?>" class="page-col-actions">
                <div class="revisions-actions">
                    <a class="btn secondary revisions-preview" href="<?= e($revPreviewHref) ?>" target="_blank" rel="noopener"><?= e(t('revisions_preview')) ?></a>
                    <form method="post" action="<?= e(url('admin/pages/revisions/restore')) ?>" onsubmit="return confirm(<?= e(json_encode(t('revisions_restore_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="slug" value="<?= e($slug) ?>">
                        <input type="hidden" name="revision" value="<?= e($revId) ?>">
                        <button type="submit" class="btn secondary revisions-restore"><?= e(t('revisions_restore')) ?></button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
