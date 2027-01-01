<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));
?>
<article class="page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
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
    <div class="page-content">
        <?php
        $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
        $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
        echo $pageContent;
        ?>
    </div>
    <?php [$pagerPrev, $pagerNext] = page_pager_neighbors(read_pages(), $page); ?>
    <?= render_page_pager($pagerPrev, $pagerNext) ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit_page')) ?></a></p>
    <?php endif; ?>
</article>
