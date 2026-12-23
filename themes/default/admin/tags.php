<?php
$tagList = is_array($tags ?? null) ? $tags : [];
$tagCount = count($tagList);
$lower = static function (string $value): string {
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
};
?>
<h1><?= e(t('tags')) ?></h1>
<p class="hint"><?= e(t('tags_hint')) ?></p>

<p class="pages-actions">
    <a class="btn secondary" href="<?= e(url('admin/pages')) ?>"><?= e(t('back_to_pages')) ?></a>
</p>

<?php if ($tagCount === 0): ?>
    <p><?= e(t('tags_empty')) ?></p>
<?php else: ?>
    <div class="pages-tools">
        <label class="pages-search">
            <input type="search" data-tags-search placeholder="<?= e(t('tags_search')) ?>" aria-label="<?= e(t('tags_search')) ?>">
        </label>
        <span class="pages-count" data-tags-count data-label="<?= e(t('tags_count')) ?>" aria-live="polite"><?= $tagCount ?> <?= e(t('tags_count')) ?></span>
    </div>

    <table class="table tags-table" data-tags-table>
        <thead>
            <tr>
                <th><?= e(t('tag_name')) ?></th>
                <th><?= e(t('tag_pages')) ?></th>
                <th><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tagList as $item):
                $tagName = (string)($item['name'] ?? '');
                $variants = is_array($item['variants'] ?? null) ? $item['variants'] : [$tagName];
                $pageRefs = is_array($item['pages'] ?? null) ? $item['pages'] : [];
                $pageTitles = array_map(fn(array $r): string => (string)$r['title'], $pageRefs);
                $searchText = $lower(trim(implode(' ', array_merge($variants, $pageTitles))));
            ?>
            <tr data-tag-row data-search="<?= e($searchText) ?>">
                <td>
                    <form method="post" action="<?= e(url('admin/tags/rename')) ?>" class="tag-rename-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="old_tag" value="<?= e($tagName) ?>">
                        <input type="text" name="new_tag" value="<?= e($tagName) ?>" maxlength="120" required aria-label="<?= e(t('tag_name')) ?>">
                        <button type="submit" class="btn btn-sm"><?= e(t('tag_rename')) ?></button>
                    </form>
                    <?php if (count($variants) > 1): ?>
                        <div class="tag-variants-note"><?= e(sprintf(t('tag_variants'), implode(', ', $variants))) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="tag-pages-cell">
                        <span class="tag-count-badge"><?= count($pageRefs) ?></span>
                        <span class="tag-pages-list">
                            <?php foreach ($pageRefs as $ref): ?>
                                <a href="<?= e(url('admin/pages/edit?slug=' . urlencode((string)$ref['slug']))) ?>"><?= e((string)$ref['title']) ?></a>
                            <?php endforeach; ?>
                        </span>
                    </div>
                </td>
                <td class="actions">
                    <form method="post" action="<?= e(url('admin/tags/delete')) ?>" style="display:inline" data-confirm="<?= e(sprintf(t('tag_delete_confirm'), $tagName, count($pageRefs))) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tag" value="<?= e($tagName) ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?= e(t('tag_delete')) ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="pages-empty" data-tags-no-match hidden><?= e(t('tags_no_match')) ?></p>

    <script>
    (function () {
        var search = document.querySelector('[data-tags-search]');
        var table = document.querySelector('[data-tags-table]');
        if (!search || !table) return;
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-tag-row]'));
        var countEl = document.querySelector('[data-tags-count]');
        var emptyEl = document.querySelector('[data-tags-no-match]');
        var label = countEl ? (countEl.getAttribute('data-label') || '') : '';

        var applyFilter = function () {
            var q = (search.value || '').trim().toLowerCase();
            var visible = 0;
            rows.forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                var match = q === '' || hay.indexOf(q) !== -1;
                row.hidden = !match;
                if (match) visible++;
            });
            if (countEl) {
                countEl.textContent = visible + (label ? ' ' + label : '');
            }
            if (emptyEl) {
                emptyEl.hidden = visible !== 0;
            }
        };

        search.addEventListener('input', applyFilter);

        table.addEventListener('submit', function (ev) {
            var form = ev.target;
            if (!form || !form.getAttribute) return;
            var msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                ev.preventDefault();
            }
        });
    })();
    </script>
<?php endif; ?>
