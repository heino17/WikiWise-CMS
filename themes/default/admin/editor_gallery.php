<?php
/**
 * Galerie-Dialog im Seiten-Editor.
 *
 * Bewusst ein eigenes <dialog> neben dem Textfeld statt eines TinyMCE-Fensters:
 * So kann der Dialog Bilder annehmen, verkleinern und hochladen, bevor
 * ueberhaupt HTML in den Editor geht. Ohne JavaScript bleibt das Formular
 * unveraendert benutzbar – dann gibt es eben keine Galerie.
 */
$galleryImages = [];
foreach (($editorMediaItems ?? []) as $item) {
    if (($item['type'] ?? '') === 'image') {
        $galleryImages[] = $item;
    }
}
?>
<dialog id="ww-gallery-dialog" class="ww-gallery-dialog" aria-labelledby="ww-gallery-title">
    <div class="ww-gallery-head">
        <h2 id="ww-gallery-title"><?= e(t('gallery_title')) ?></h2>
        <button type="button" class="ww-gallery-close" data-gallery-close aria-label="<?= e(t('gallery_cancel')) ?>">×</button>
    </div>

    <div class="ww-gallery-body">
        <section class="ww-gallery-pick">
            <h3><?= e(t('gallery_add')) ?></h3>
            <p class="ww-gallery-hint"><?= e(sprintf(t('gallery_add_hint'), gallery_max_width(), gallery_max_height())) ?></p>
            <div class="ww-gallery-drop" data-gallery-drop>
                <label class="ww-gallery-file">
                    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-gallery-file>
                    <span><?= e(t('gallery_add_files')) ?></span>
                </label>
                <span class="ww-gallery-drop-text"><?= e(t('gallery_drop')) ?></span>
            </div>

            <?php if ($galleryImages): ?>
                <details class="ww-gallery-library">
                    <summary><?= e(t('gallery_from_library')) ?> (<?= count($galleryImages) ?>)</summary>
                    <div class="ww-gallery-library-grid">
                        <?php foreach ($galleryImages as $image): ?>
                            <button type="button" class="ww-gallery-library-item"
                                    data-gallery-library
                                    data-url="<?= e($image['url']) ?>"
                                    data-name="<?= e($image['name']) ?>"
                                    data-bytes="<?= (int)($image['size'] ?? 0) ?>"
                                    title="<?= e($image['name']) ?>">
                                <img src="<?= e($image['url']) ?>" alt="" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>
        </section>

        <section class="ww-gallery-chosen">
            <h3><?= e(t('gallery_chosen')) ?> <span class="ww-gallery-count" data-gallery-count>0</span></h3>
            <p class="ww-gallery-empty" data-gallery-empty><?= e(t('gallery_chosen_empty')) ?></p>
            <ol class="ww-gallery-list" data-gallery-list></ol>
        </section>

        <section class="ww-gallery-options">
            <h3><?= e(t('gallery_options')) ?></h3>
            <div class="ww-gallery-option-row">
                <label><?= e(t('gallery_mode')) ?>
                    <select data-gallery-mode>
                        <option value="slider"><?= e(t('gallery_mode_slider')) ?></option>
                        <option value="grid"><?= e(t('gallery_mode_grid')) ?></option>
                    </select>
                </label>
                <label data-gallery-cols-wrap><?= e(t('gallery_cols')) ?>
                    <select data-gallery-cols>
                        <option value="2">2</option>
                        <option value="3" selected>3</option>
                        <option value="4">4</option>
                    </select>
                </label>
                <label data-gallery-interval-wrap><?= e(t('gallery_interval')) ?>
                    <select data-gallery-interval>
                        <option value="0"><?= e(t('gallery_interval_off')) ?></option>
                        <option value="4">4 <?= e(t('gallery_seconds')) ?></option>
                        <option value="6" selected>6 <?= e(t('gallery_seconds')) ?></option>
                        <option value="9">9 <?= e(t('gallery_seconds')) ?></option>
                    </select>
                </label>
            </div>
        </section>
    </div>

    <div class="ww-gallery-foot">
        <p class="ww-gallery-status" data-gallery-status role="status" aria-live="polite"></p>
        <div class="ww-gallery-actions">
            <button type="button" class="btn secondary" data-gallery-close><?= e(t('gallery_cancel')) ?></button>
            <button type="button" class="btn" data-gallery-insert><?= e(t('gallery_insert')) ?></button>
        </div>
    </div>
</dialog>
