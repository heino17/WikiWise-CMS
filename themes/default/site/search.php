<?php
// Suche im Frontend: Formular und Trefferliste.
// Die Logik steht in app/search.php, die Daten kommen aus show_search() im
// Router. Aufbereitet wird hier nur die Ausgabe – Treffer sind bereits
// sortiert, der Ausschnitt ist mit <mark> versehen und escaped.
$searchQuery = isset($searchQuery) ? (string)$searchQuery : '';
$searchTerms = isset($searchTerms) && is_array($searchTerms) ? $searchTerms : [];
$searchResults = isset($searchResults) && is_array($searchResults) ? $searchResults : [];
$searchTotal = (int)($searchTotal ?? 0);
$searchOtherHits = isset($searchOtherHits) && is_array($searchOtherHits) ? $searchOtherHits : [];
$searchCount = count($searchResults);
$searchTagsVisible = frontend_tags_enabled(isset($settings) && is_array($settings) ? $settings : null);
?>
<article class="page search-page">
    <h1 class="search-title">🔍 <?= e(t('search_title')) ?></h1>

    <form class="search-form" method="get" action="<?= e(search_url()) ?>" role="search">
        <label class="search-field">
            <span class="search-label"><?= e(t('search_label')) ?></span>
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="<?= e(t('search_placeholder')) ?>" autocomplete="off">
        </label>
        <button type="submit" class="search-submit"><?= e(t('search_submit')) ?></button>
    </form>

    <?php if ($searchQuery === ''): ?>
        <p class="search-hint"><?= e(sprintf(t('search_intro'), $searchTotal)) ?></p>
    <?php elseif ($searchTerms === []): ?>
        <p class="search-hint"><?= e(t('search_too_short')) ?></p>
    <?php elseif ($searchCount === 0): ?>
        <p class="search-empty"><?= e(sprintf(t('search_no_hits'), $searchQuery)) ?></p>
        <?php if ($searchOtherHits): ?>
            <p class="search-other">
                <span><?= e(t('search_other_langs')) ?></span>
                <?php foreach ($searchOtherHits as $otherLang => $otherCount): ?>
                    <?php
                    // Der Sprachwechsel laeuft ueber die vorhandene Route, damit
                    // Sprache und Cookie gesetzt werden; den Suchbegriff nimmt
                    // sie mit.
                    $switchHref = url('lang/switch?' . http_build_query([
                        'to' => (string)$otherLang,
                        'view' => 'suche',
                        'q' => $searchQuery,
                    ], '', '&', PHP_QUERY_RFC3986));
                    ?>
                    <a href="<?= e($switchHref) ?>"><?= e(sprintf(t('search_other_lang_hits'), lang_label((string)$otherLang), (int)$otherCount)) ?></a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <p class="search-count"><?= e($searchCount === 1 ? t('search_count_one') : sprintf(t('search_count'), $searchCount)) ?></p>
        <?php if (count($searchTerms) > 1): ?>
            <p class="search-hint"><?= e(t('search_multiple_hint')) ?></p>
        <?php endif; ?>
        <ol class="search-results">
            <?php foreach ($searchResults as $result): ?>
                <?php
                $resultTitle = (string)($result['title'] ?? '');
                // Ueberschrift wie in Menus/Fluss: Menue-Beschriftung statt
                // Seitentitel (z. B. „Was es kann“ statt „CMS README“); ohne
                // Eintrag in den Menues bleibt es beim Seitentitel.
                $resultDisplayTitle = trim((string)($result['display_title'] ?? $result['menu_label'] ?? $resultTitle));
                if ($resultDisplayTitle === '') {
                    $resultDisplayTitle = $resultTitle;
                }
                $resultUrl = (string)($result['url'] ?? '');
                $resultExcerpt = (string)($result['excerpt'] ?? '');
                $resultTags = $searchTagsVisible && isset($result['tags']) && is_array($result['tags']) ? $result['tags'] : [];
                ?>
                <li class="search-result">
                    <h2 class="search-result-title">
                        <a href="<?= e($resultUrl) ?>"><?= search_highlight($resultDisplayTitle, $searchTerms) ?></a>
                    </h2>
                    <?php if ($resultExcerpt !== ''): ?>
                        <p class="search-result-excerpt"><?= $resultExcerpt ?></p>
                    <?php endif; ?>
                    <?php if ($resultTags): ?>
                        <p class="search-result-tags">
                            <?php foreach ($resultTags as $resultTag): ?>
                                <?php $tagValue = (string)$resultTag; ?>
                                <?php if ($tagValue !== ''): ?>
                                    <a class="page-tag" href="<?= e(tag_river_url($tagValue, (string)($result['slug'] ?? ''))) ?>"><?= e($tagValue) ?></a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</article>
