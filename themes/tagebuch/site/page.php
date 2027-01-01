<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));

$allPages = read_pages();
$currentSlug = (string)($page['slug'] ?? '');
$currentLang = (string)($page['lang'] ?? ($GLOBALS['WW_CURRENT_LANG'] ?? current_lang()));

// Lesezeit aus Wortanzahl schaetzen (~200 Woerter pro Minute, mindestens 1 Min.).
$plainText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($page['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
$wordCount = $plainText === '' ? 0 : count(preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
$readingMinutes = max(1, (int)ceil($wordCount / 200));

// Tagebuch-Datum: primaer das Veroeffentlichungs-/Erstelldatum der Seite,
// sonst das Aenderungsdatum. Anzeige als "27. Dezember 2026".
$diaryRaw = (string)(($page['created'] ?? '') !== '' ? $page['created'] : ($page['updated'] ?? ''));
$diaryTs = $diaryRaw !== '' ? strtotime($diaryRaw) : false;
$diaryDate = ($diaryTs !== false && $diaryTs > 0) ? date('d. F Y', $diaryTs) : '';


// Uebergeordnete Seite (fuer dezente Rubrik/Breadcrumb-Zeile).
$parentCrumb = null;
$parentSlug = (string)($page['parent'] ?? '');
if ($parentSlug !== '' && isset($allPages[$parentSlug]) && page_is_published($allPages[$parentSlug])) {
    $parentCrumb = [
        'slug' => $parentSlug,
        'title' => page_display_title($allPages[$parentSlug], $parentSlug),
    ];
}
$diaryParent = $parentCrumb['title'] ?? '';

// Vorherige / Naechste Seite: nur Geschwister mit gleichem Theme
// (gleiche Elternseite UND gleiches Seitenthema), wie im Tagebuch ueblich.
// Die gemeinsame Logik (inkl. show_pager und globalem Schalter) liegt in
// app/helpers.php.
[$prevPage, $nextPage] = page_pager_neighbors($allPages, $page, true);
?>
<article class="page tagebuch-page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <div class="tagebuch-meta">
        <?php if ($parentCrumb !== null): ?>
            <a href="<?= e(url($parentCrumb['slug'])) ?>"><?= e($parentCrumb['title']) ?></a>
            <span class="tagebuch-meta-dot" aria-hidden="true">·</span>
        <?php endif; ?>
        <?php if ($diaryDate !== ''): ?>
            <time datetime="<?= e(date('Y-m-d', $diaryTs)) ?>"><?= e($diaryDate) ?></time>
            <span class="tagebuch-meta-dot" aria-hidden="true">·</span>
        <?php endif; ?>
        <span><?= e(sprintf(t('reading_time'), $readingMinutes)) ?></span>
    </div>

    <?php if ($showPageTitle): ?>
        <h1><?= e(page_display_title($page)) ?></h1>
    <?php endif; ?>

    <?php $pageTags = frontend_tags_enabled(isset($settings) && is_array($settings) ? $settings : null) ? normalize_tags($page['tags'] ?? []) : []; ?>
    <?php if ($pageTags): ?>
        <div class="page-tags">
            <?php foreach ($pageTags as $tag): ?>
                <a class="page-tag" href="<?= e(tag_river_url($tag, (string)($page['slug'] ?? ''))) ?>" title="<?= e(t('tag_open')) ?>"><?= e($tag) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="tagebuch-ornament" aria-hidden="true">✦ ✦ ✦</div>

    <div class="page-content">
        <?php
        $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
        $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
        echo $pageContent;
        ?>
    </div>

    <div class="tagebuch-ornament tagebuch-ornament-bottom" aria-hidden="true">✦</div>

    <?= render_page_pager($prevPage, $nextPage) ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
    <?php endif; ?>
</article>
