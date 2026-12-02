<?php
// Fluss: alle veroeffentlichten Seiten der aktuellen Sprache hintereinander.
// Die Reihenfolge kommt aus dem Seitenbaum (siehe show_river() im Router).
$riverItems = isset($riverPages) && is_array($riverPages) ? $riverPages : [];
$riverCount = count($riverItems);
$riverHome = home_slug_for_lang((string)($riverLang ?? ($GLOBALS['WW_CURRENT_LANG'] ?? 'de')));
?>
<div class="river">
    <header class="river-head">
        <div>
            <h1 class="river-title">🌊 <?= e(t('river_title')) ?></h1>
            <p class="river-count">
                <?= e($riverCount === 1 ? t('river_count_one') : sprintf(t('river_count'), $riverCount)) ?>
            </p>
        </div>
        <?php if ($riverCount > 0): ?>
            <div class="river-actions">
                <button type="button" class="river-print" onclick="window.print()">🖨 <?= e(t('river_print')) ?></button>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($riverCount === 0): ?>
        <p class="river-empty"><?= e(t('river_empty')) ?></p>
    <?php else: ?>
        <?php foreach ($riverItems as $riverPage): ?>
            <?php
            $riverSlug = (string)($riverPage['slug'] ?? '');
            if ($riverSlug === '') {
                continue;
            }
            $riverTitle = (string)($riverPage['title'] ?? $riverSlug);
            $riverUrl = url($riverSlug === $riverHome ? '/' : $riverSlug);
            // Wie in page.php: relative Upload-Pfade aus dem Editor auf die
            // tatsaechliche Basis der Installation umschreiben.
            $riverBody = (string)($riverPage['content'] ?? '');
            $riverBody = preg_replace('#src="(?:\.\./)+data/uploads/#', 'src="' . e(url('data/uploads/')), $riverBody) ?? $riverBody;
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
