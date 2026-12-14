<?php
/**
 * Übersetzungs-Übersicht (/admin/translations).
 *
 * Zeigt pro Seitengruppe kompakte Sprach-Badges statt einer breiten
 * Spalten-Matrix, damit die Ansicht auch bei 8+ Sprachen ruhig und
 * ohne seitliches Scrollen bedienbar bleibt.
 */
$langs = is_array($langs ?? null) ? $langs : [];
$groups = is_array($groups ?? null) ? $groups : [];
$stats = is_array($stats ?? null) ? $stats : [];
$fallbackEnabled = !empty($fallback_enabled);

$incompleteCount = 0;
foreach ($groups as $g) {
    if (empty($g['complete'])) {
        $incompleteCount++;
    }
}
$lower = static function (string $value): string {
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
};
?>
<h1><?= e(t('translations_overview')) ?></h1>
<p class="hint"><?= e(t('translations_overview_hint')) ?></p>

<p class="pages-actions">
    <a class="btn secondary" href="<?= e(url('admin/pages')) ?>"><?= e(t('back_to_pages')) ?></a>
    <a class="btn secondary" href="<?= e(url('admin/settings#tab-languages')) ?>">
        <?= e($fallbackEnabled ? t('translations_fallback_on') : t('translations_fallback_off')) ?>
    </a>
</p>

<?php if (count($langs) < 2): ?>
    <p class="messages-empty"><?= e(t('translations_single_lang')) ?></p>
<?php elseif ($groups === []): ?>
    <p class="messages-empty"><?= e(t('translations_no_pages')) ?></p>
<?php else: ?>
    <div class="trans-lang-grid" role="group" aria-label="<?= e(t('translations_filter_by_lang')) ?>">
        <?php foreach ($langs as $code): ?>
            <?php $st = $stats[$code] ?? ['code' => $code, 'label' => strtoupper($code), 'is_default' => false, 'total' => 0, 'published' => 0, 'missing' => 0, 'draft' => 0, 'incomplete' => 0, 'percent' => 100]; ?>
            <button type="button" class="trans-lang-card" data-trans-lang="<?= e($code) ?>" aria-pressed="false">
                <span class="trans-lang-head">
                    <strong><?= e(strtoupper($code)) ?></strong>
                    <span><?= (int)$st['percent'] ?> %</span>
                </span>
                <span class="trans-lang-name"><?= e((string)$st['label']) ?></span>
                <span class="trans-lang-bar" aria-hidden="true"><i style="width: <?= (int)$st['percent'] ?>%"></i></span>
                <span class="trans-lang-sub">
                    <?php if (!empty($st['is_default'])): ?>
                        <?= e(t('language_default_badge')) ?> · <?= (int)$st['published'] ?>/<?= (int)$st['total'] ?>
                    <?php elseif ((int)$st['incomplete'] === 0): ?>
                        <?= e(t('translations_lang_complete')) ?>
                    <?php else: ?>
                        <?= e(sprintf(t('translations_lang_missing'), (int)$st['missing'], (int)$st['draft'])) ?>
                    <?php endif; ?>
                </span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="trans-toolbar">
        <div class="trans-toolbar-controls">
            <label class="trans-toggle">
                <input type="checkbox" data-trans-incomplete<?= $incompleteCount > 0 ? ' checked' : '' ?>>
                <span><?= e(sprintf(t('translations_only_incomplete'), $incompleteCount)) ?></span>
            </label>
            <input type="search" class="trans-search" data-trans-search placeholder="<?= e(t('pages_search')) ?>" aria-label="<?= e(t('pages_search')) ?>">
            <button type="button" class="btn secondary trans-reset" data-trans-reset hidden><?= e(t('translations_reset_filter')) ?></button>
        </div>
        <div class="trans-legend" aria-hidden="true">
            <span><i class="trans-dot is-ok"></i> <?= e(t('published')) ?></span>
            <span><i class="trans-dot is-draft"></i> <?= e(t('translations_status_draft')) ?></span>
            <span><i class="trans-dot is-miss"></i> <?= e(t('translations_status_missing')) ?></span>
        </div>
    </div>

    <div class="trans-list" data-trans-list>
        <?php foreach ($groups as $g): ?>
            <?php
            $primary = $g['primary'];
            $primarySlug = (string)($primary['slug'] ?? '');
            $primaryTitle = (string)($primary['title'] ?? $primarySlug);
            $byLang = is_array($g['by_lang'] ?? null) ? $g['by_lang'] : [];
            $incompleteLangs = array_values(array_unique(array_merge($g['missing_langs'] ?? [], $g['draft_langs'] ?? [])));
            $searchParts = [$primaryTitle, $primarySlug];
            foreach ($byLang as $lp) {
                $searchParts[] = (string)($lp['title'] ?? '');
                $searchParts[] = (string)($lp['slug'] ?? '');
            }
            $searchHaystack = $lower(implode(' ', $searchParts));
            ?>
            <div
                class="trans-row<?= !empty($g['complete']) ? ' is-complete' : '' ?>"
                data-trans-row
                data-complete="<?= !empty($g['complete']) ? '1' : '0' ?>"
                data-incomplete-langs="<?= e(implode(',', $incompleteLangs)) ?>"
                data-search="<?= e($searchHaystack) ?>"
            >
                <div class="trans-row-info">
                    <a class="trans-row-title" href="<?= e(url('admin/pages/edit?slug=' . urlencode($primarySlug))) ?>"><?= e($primaryTitle) ?></a>
                    <span class="trans-row-meta">
                        <code>/<?= e($primarySlug) ?></code> · <?= (int)$g['published_count'] ?> / <?= (int)$g['total_langs'] ?> <?= e(t('translations_published_short')) ?>
                    </span>
                </div>
                <div class="trans-badges">
                    <?php foreach ($langs as $code): ?>
                        <?php
                        $codeUpper = strtoupper($code);
                        $langName = function_exists('lang_label') ? lang_label($code) : $codeUpper;
                        if (isset($byLang[$code])) {
                            $lp = $byLang[$code];
                            $lpSlug = (string)($lp['slug'] ?? '');
                            $isPub = page_is_published($lp);
                            $cls = $isPub ? 'is-ok' : 'is-draft';
                            $mark = $isPub ? '✓' : '✎';
                            $titleAttr = sprintf(
                                $isPub ? t('translations_badge_published') : t('translations_badge_draft'),
                                $langName,
                                (string)($lp['title'] ?? $lpSlug)
                            );
                            $href = url('admin/pages/edit?slug=' . urlencode($lpSlug));
                        } else {
                            $cls = 'is-miss';
                            $mark = '+';
                            $titleAttr = sprintf(t('translations_badge_create'), $langName, $primaryTitle);
                            $href = url('admin/pages/new?lang=' . urlencode($code) . '&translate_from=' . urlencode($primarySlug));
                        }
                        ?>
                        <a class="trans-badge <?= $cls ?>" href="<?= e($href) ?>" title="<?= e($titleAttr) ?>" data-badge-lang="<?= e($code) ?>">
                            <?php if ($mark === '+'): ?>+ <?= e($codeUpper) ?><?php else: ?><?= e($codeUpper) ?> <?= $mark ?><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="messages-empty" data-trans-empty hidden><?= e(t('translations_filter_empty')) ?></p>

    <script>
    (function () {
        var list = document.querySelector('[data-trans-list]');
        if (!list) return;
        var rows = Array.prototype.slice.call(list.querySelectorAll('[data-trans-row]'));
        var langButtons = Array.prototype.slice.call(document.querySelectorAll('[data-trans-lang]'));
        var incompleteBox = document.querySelector('[data-trans-incomplete]');
        var searchInput = document.querySelector('[data-trans-search]');
        var resetBtn = document.querySelector('[data-trans-reset]');
        var emptyMsg = document.querySelector('[data-trans-empty]');
        var activeLang = '';

        function applyFilter() {
            var onlyIncomplete = incompleteBox ? incompleteBox.checked : false;
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var visible = 0;

            rows.forEach(function (row) {
                var isComplete = row.dataset.complete === '1';
                var missingList = (row.dataset.incompleteLangs || '').split(',').filter(Boolean);
                var show = true;
                if (activeLang !== '') {
                    show = missingList.indexOf(activeLang) !== -1;
                } else if (onlyIncomplete && isComplete) {
                    show = false;
                }
                if (show && query !== '') {
                    show = (row.dataset.search || '').indexOf(query) !== -1;
                }
                row.hidden = !show;
                if (show) visible++;
            });

            if (emptyMsg) emptyMsg.hidden = visible > 0;
            if (resetBtn) resetBtn.hidden = (activeLang === '' && query === '' && !onlyIncomplete);
            langButtons.forEach(function (btn) {
                var on = btn.dataset.transLang === activeLang;
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        langButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var code = btn.dataset.transLang || '';
                activeLang = (activeLang === code) ? '' : code;
                applyFilter();
            });
        });
        if (incompleteBox) incompleteBox.addEventListener('change', applyFilter);
        if (searchInput) searchInput.addEventListener('input', applyFilter);
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                activeLang = '';
                if (searchInput) searchInput.value = '';
                if (incompleteBox) incompleteBox.checked = false;
                applyFilter();
            });
        }
        applyFilter();
    })();
    </script>
<?php endif; ?>
