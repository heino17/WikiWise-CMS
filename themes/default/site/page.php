<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));
?>
<article class="page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <?php if ($showPageTitle): ?>
        <h1><?= e($page['title'] ?? '') ?></h1>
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
        $pageContent = (string)($page['content'] ?? '');
        $pageContent = preg_replace('#src="(?:\.\./)+data/uploads/#', 'src="' . e(url('data/uploads/')), $pageContent) ?? $pageContent;
        $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
        echo $pageContent;
        ?>
    </div>
    <?php if (is_logged_in()): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit_page')) ?></a></p>
    <?php endif; ?>
</article>
