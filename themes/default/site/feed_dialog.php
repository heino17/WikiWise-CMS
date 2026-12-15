<?php
/**
 * „Feed abonnieren“-Fenster.
 *
 * Wird aus den Site-Layouts eingebunden, wenn der RSS-Knopf sichtbar ist.
 * Der Knopf bleibt ein normaler Link (ohne JavaScript öffnet er den Feed wie
 * bisher); mit JavaScript öffnet er dieses Fenster mit beiden Adressen zum
 * Kopieren und einem kurzen Hinweis, wo sie hingehören.
 */
$fdSettings = (isset($settings) && is_array($settings)) ? $settings : read_settings();
if (!function_exists('feed_enabled') || !feed_enabled($fdSettings)) {
    return;
}
$fdLang = '';
if (isset($page) && is_array($page) && (string)($page['lang'] ?? '') !== '') {
    $fdLang = (string)$page['lang'];
}
if ($fdLang === '' || !in_array($fdLang, available_langs(), true)) {
    $fdLang = (string)($GLOBALS['WW_CURRENT_LANG'] ?? current_lang());
}
$fdRss = feed_href('rss', $fdLang);
$fdAtom = feed_href('atom', $fdLang);
?>
<dialog class="feed-dialog" id="ww-feed-dialog" aria-labelledby="ww-feed-dialog-title" aria-describedby="ww-feed-dialog-intro">
    <div class="feed-dialog-inner">
        <div class="feed-dialog-head">
            <h2 class="feed-dialog-title" id="ww-feed-dialog-title"><span aria-hidden="true">📡</span> <?= e(t('feed_dialog_title')) ?></h2>
            <button type="button" class="feed-dialog-close" data-feed-close aria-label="<?= e(t('feed_dialog_close')) ?>" title="<?= e(t('feed_dialog_close')) ?>">&times;</button>
        </div>
        <p class="feed-dialog-intro" id="ww-feed-dialog-intro"><?= e(t('feed_dialog_intro')) ?></p>
        <div class="feed-dialog-row">
            <label class="feed-dialog-label" for="ww-feed-rss-url"><?= e(t('feed_dialog_rss')) ?></label>
            <div class="feed-dialog-field">
                <input type="text" class="feed-dialog-url" id="ww-feed-rss-url" value="<?= e($fdRss) ?>" readonly spellcheck="false" autocomplete="off" data-feed-url>
                <button type="button" class="feed-dialog-copy" data-feed-copy data-copy-label="<?= e(t('feed_dialog_copy')) ?>" data-copied-label="<?= e(t('feed_dialog_copied')) ?>" aria-label="<?= e(t('feed_dialog_copy_rss')) ?>"><?= e(t('feed_dialog_copy')) ?></button>
            </div>
        </div>
        <div class="feed-dialog-row">
            <label class="feed-dialog-label" for="ww-feed-atom-url"><?= e(t('feed_dialog_atom')) ?></label>
            <div class="feed-dialog-field">
                <input type="text" class="feed-dialog-url" id="ww-feed-atom-url" value="<?= e($fdAtom) ?>" readonly spellcheck="false" autocomplete="off" data-feed-url>
                <button type="button" class="feed-dialog-copy" data-feed-copy data-copy-label="<?= e(t('feed_dialog_copy')) ?>" data-copied-label="<?= e(t('feed_dialog_copied')) ?>" aria-label="<?= e(t('feed_dialog_copy_atom')) ?>"><?= e(t('feed_dialog_copy')) ?></button>
            </div>
        </div>
        <p class="feed-dialog-hint"><?= e(t('feed_dialog_hint')) ?></p>
        <div class="feed-dialog-actions">
            <button type="button" class="feed-dialog-close-btn" data-feed-close><?= e(t('feed_dialog_close')) ?></button>
        </div>
        <span class="feed-dialog-sr" role="status" aria-live="polite" data-feed-status></span>
    </div>
</dialog>
<script src="<?= e(url('assets/js/feed-dialog.js')) ?>"></script>
