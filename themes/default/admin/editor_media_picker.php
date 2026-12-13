<?php
$mediaItems = $editorMediaItems ?? [];
?>
<dialog id="ww-media-dialog" class="ww-media-dialog" aria-labelledby="ww-media-title">
    <div class="ww-media-head">
        <h2 id="ww-media-title"><?= e(t('editor_media_title')) ?></h2>
        <button type="button" class="ww-media-close" data-media-close aria-label="<?= e(t('editor_media_close')) ?>">×</button>
    </div>
    <div class="ww-media-filter">
        <input type="search" class="ww-media-search" data-media-search placeholder="<?= e(t('editor_media_search')) ?>" aria-label="<?= e(t('editor_media_search')) ?>">
        <span class="ww-media-hint"><?= e(t('editor_media_hint')) ?></span>
    </div>
    <div class="ww-media-grid" data-media-grid>
        <?php foreach ($mediaItems as $item): ?>
            <button type="button" class="ww-media-item" data-media-item
                    data-name="<?= e($item['name']) ?>"
                    data-type="<?= e($item['type']) ?>"
                    data-url="<?= e($item['url']) ?>">
                <span class="ww-media-thumb">
                    <?php if ($item['type'] === 'image'): ?>
                        <img src="<?= e($item['url']) ?>" alt="" loading="lazy">
                    <?php elseif ($item['type'] === 'video'): ?>
                        <span class="ww-media-icon" aria-hidden="true">▶</span>
                    <?php elseif ($item['type'] === 'audio'): ?>
                        <span class="ww-media-icon" aria-hidden="true">♪</span>
                    <?php else: ?>
                        <span class="ww-media-icon" aria-hidden="true">PDF</span>
                    <?php endif; ?>
                </span>
                <span class="ww-media-name"><?= e($item['name']) ?></span>
                <span class="ww-media-meta">
                    <?= e(t('editor_media_' . $item['type'])) ?> · <?= e($item['sizeLabel']) ?>
                </span>
            </button>
        <?php endforeach; ?>
    </div>
    <?php if ($mediaItems === []): ?>
        <p class="ww-media-empty"><?= e(t('editor_media_empty')) ?></p>
    <?php else: ?>
        <p class="ww-media-empty" data-media-no-results hidden><?= e(t('editor_media_no_results')) ?></p>
    <?php endif; ?>
</dialog>
