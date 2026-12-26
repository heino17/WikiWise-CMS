<?php
// Fluss: alle veroeffentlichten Seiten der aktuellen Sprache hintereinander.
// Die Reihenfolge kommt aus dem Seitenbaum (siehe show_river() im Router).
$riverItems = isset($riverPages) && is_array($riverPages) ? $riverPages : [];
$riverCount = count($riverItems);
$riverHome = home_slug_for_lang((string)($riverLang ?? ($GLOBALS['WW_CURRENT_LANG'] ?? 'de')));
$riverAllTags = isset($riverAllTags) && is_array($riverAllTags) ? $riverAllTags : [];
$riverTag = isset($riverTag) ? (string)$riverTag : '';
$riverFrom = isset($riverFrom) ? (string)$riverFrom : '';
$riverTagsVisible = frontend_tags_enabled(isset($settings) && is_array($settings) ? $settings : null);
// Ueberschrift im Fluss: Menue-Beschriftung statt Seitentitel, wie im
// Seitenbaum auf /admin/menus (z. B. \u201eWas es kann\u201c statt \u201eCMS README\u201c).
// Reihenfolge: gespeicherte Menue-Labels aus menus.json, sonst
// pages[].menu_label, erst dann der Titel.
$riverMenuLabels = [];
if (function_exists('read_menus')) {
    foreach (read_menus() as $riverAreaItems) {
        if (!is_array($riverAreaItems)) {
            continue;
        }
        foreach ($riverAreaItems as $riverItem) {
            if (!is_array($riverItem)) {
                continue;
            }
            $riverItemSlug = (string)($riverItem['slug'] ?? '');
            $riverItemLabel = trim((string)($riverItem['label'] ?? ''));
            if ($riverItemSlug !== '' && $riverItemLabel !== '' && !isset($riverMenuLabels[$riverItemSlug])) {
                $riverMenuLabels[$riverItemSlug] = $riverItemLabel;
            }
        }
    }
}
// „Fluss verlassen“ fuehrt zurueck auf die Seite, von der das Schlagwort
// angeklickt wurde; ohne from (z. B. direkt aufgerufen) zur Startseite.
if ($riverFrom !== '' && $riverFrom !== $riverHome) {
    $riverBackUrl = url($riverFrom);
} else {
    $riverBackUrl = url('/');
}
?>
<div class="river">
    <header class="river-head">
        <div>
            <h1 class="river-title">🌊 <?= e(t('river_title')) ?></h1>
            <p class="river-count">
                <?php if ($riverTag !== ''): ?>
                    <?= e($riverCount === 1 ? sprintf(t('river_tag_count_one'), $riverTag) : sprintf(t('river_tag_count'), $riverCount, $riverTag)) ?>
                <?php else: ?>
                    <?= e($riverCount === 1 ? t('river_count_one') : sprintf(t('river_count'), $riverCount)) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="river-actions">
            <a class="river-leave" href="<?= e($riverBackUrl) ?>" title="<?= e(t('river_leave_title')) ?>">← <?= e(t('river_leave')) ?></a>
            <?php if ($riverTagsVisible && $riverAllTags): ?>
                <form class="river-filter" method="get" action="<?= e(url('fluss')) ?>">
                    <?php if ($riverFrom !== ''): ?>
                        <input type="hidden" name="from" value="<?= e($riverFrom) ?>">
                    <?php endif; ?>
                    <select class="fluss-tag-filter" name="tag" title="<?= e(t('river_tag_filter')) ?>" aria-label="<?= e(t('river_tag_filter')) ?>" onchange="this.form.submit()">
                        <option value=""><?= e(t('river_tag_all')) ?></option>
                        <?php foreach ($riverAllTags as $tag): ?>
                            <option value="<?= e($tag) ?>"<?= $tag === $riverTag ? ' selected' : '' ?>><?= e($tag) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="river-filter-apply"><?= e(t('river_filter_apply')) ?></button></noscript>
                </form>
            <?php endif; ?>
            <?php if ($riverCount > 0): ?>
                <button type="button" class="river-print" onclick="window.print()">🖨 <?= e(t('river_print')) ?></button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($riverCount === 0): ?>
        <p class="river-empty"><?= e($riverTag !== '' ? t('river_tag_empty') : t('river_empty')) ?></p>
    <?php else: ?>
        <?php foreach ($riverItems as $riverPage): ?>
            <?php
            $riverSlug = (string)($riverPage['slug'] ?? '');
            if ($riverSlug === '') {
                continue;
            }
            $riverOwnLabel = trim((string)($riverPage['menu_label'] ?? ''));
            $riverTitle = $riverMenuLabels[$riverSlug] ?? ($riverOwnLabel !== '' ? $riverOwnLabel : (string)($riverPage['title'] ?? $riverSlug));
            $riverUrl = url($riverSlug === $riverHome ? '/' : $riverSlug);
            // Wie in page.php: Upload-Pfade auf die tatsaechliche Basis der
            // Installation umschreiben.
            $riverBody = content_upload_urls_absolute((string)($riverPage['content'] ?? ''));
            ?>
            <article class="river-entry" id="fluss-<?= e($riverSlug) ?>">
                <h2 class="river-entry-title">
                    <a href="<?= e($riverUrl) ?>"><?= e($riverTitle) ?></a>
                </h2>
                <div class="page-content"><?= $riverBody ?></div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
