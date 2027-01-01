<?php
/**
 * Kontaktseite: Einleitungstext aus der Seite (Inhalt im Editor) plus Formular.
 * Die Seite selbst ist eine normale Seite in pages.json – deshalb Titel,
 * Schlagworte und Sprachumschalter wie bei jeder anderen Seite.
 */
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));

$state = contact_form_state();
$errors = $state['errors'];
$old = $state['old'];
$privacyUrl = trim((string)($settings['contact_privacy_url'] ?? ''));
// Ein Pfad gilt fuer diese Installation: Der Link muss den Unterordner
// mitnehmen (/cms-wikiwise/datenschutz statt /datenschutz).
$privacyHref = $privacyUrl !== '' ? contact_privacy_href($privacyUrl) : '';
$formTs = contact_form_timestamp();

$value = static function (string $key) use ($old): string {
    return isset($old[$key]) ? (string)$old[$key] : '';
};
$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' is-invalid' : '';
};
$describedBy = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-describedby="ww-contact-' . $key . '-error"' : '';
};
?>
<article class="page ww-contact-page">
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
    <?php
    $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
    if (trim($pageContent) !== ''):
        ?>
        <div class="page-content ww-contact-intro"><?= $pageContent ?></div>
    <?php endif; ?>

    <?php if (isset($errors['form'])): ?>
        <p class="ww-contact-alert" role="alert"><?= e($errors['form']) ?></p>
    <?php endif; ?>

    <form class="ww-contact-form" method="post" action="<?= e(url((string)($page['slug'] ?? ''))) ?>">
        <input type="hidden" name="form_ts" value="<?= (int)$formTs ?>">
        <?php // Honeypot: nur Bots sehen und fuellen dieses Feld. ?>
        <p class="ww-contact-hp" aria-hidden="true">
            <label>Website<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
        </p>

        <div class="ww-contact-row">
            <p class="ww-contact-field<?= $invalid('name') ?>">
                <label for="ww-contact-name"><?= e(t('contact_name')) ?> <span class="ww-contact-req" aria-hidden="true">*</span></label>
                <input type="text" id="ww-contact-name" name="name" value="<?= e($value('name')) ?>"
                       required maxlength="120" autocomplete="name"<?= $describedBy('name') ?>
                       <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['name'])): ?>
                    <span class="ww-contact-error" id="ww-contact-name-error"><?= e($errors['name']) ?></span>
                <?php endif; ?>
            </p>
            <p class="ww-contact-field<?= $invalid('email') ?>">
                <label for="ww-contact-email"><?= e(t('contact_email')) ?> <span class="ww-contact-req" aria-hidden="true">*</span></label>
                <input type="email" id="ww-contact-email" name="email" value="<?= e($value('email')) ?>"
                       required maxlength="190" autocomplete="email"<?= $describedBy('email') ?>
                       <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                <?php if (isset($errors['email'])): ?>
                    <span class="ww-contact-error" id="ww-contact-email-error"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </p>
        </div>

        <p class="ww-contact-field<?= $invalid('subject') ?>">
            <label for="ww-contact-subject"><?= e(t('contact_subject')) ?> <span class="ww-contact-optional"><?= e(t('contact_optional')) ?></span></label>
            <input type="text" id="ww-contact-subject" name="subject" value="<?= e($value('subject')) ?>"
                   maxlength="160" autocomplete="off">
        </p>

        <p class="ww-contact-field<?= $invalid('message') ?>">
            <label for="ww-contact-message"><?= e(t('contact_message')) ?> <span class="ww-contact-req" aria-hidden="true">*</span></label>
            <textarea id="ww-contact-message" name="message" rows="8" required maxlength="<?= (int)WW_CONTACT_MAX_LEN ?>"<?= $describedBy('message') ?>
                      <?= isset($errors['message']) ? 'aria-invalid="true"' : '' ?>><?= e($value('message')) ?></textarea>
            <?php if (isset($errors['message'])): ?>
                <span class="ww-contact-error" id="ww-contact-message-error"><?= e($errors['message']) ?></span>
            <?php endif; ?>
        </p>

        <p class="ww-contact-field ww-contact-privacy<?= $invalid('privacy') ?>">
            <label class="ww-contact-check">
                <input type="checkbox" name="privacy" value="1" <?= $value('privacy') !== '' ? 'checked' : '' ?>
                       <?= isset($errors['privacy']) ? 'aria-invalid="true" aria-describedby="ww-contact-privacy-error"' : '' ?>>
                <span>
                    <?php if ($privacyUrl !== ''): ?>
                        <?= e(t('contact_privacy_before')) ?>
                        <a href="<?= e($privacyHref) ?>" target="_blank" rel="noopener"><?= e(t('contact_privacy_link')) ?></a><?= e(t('contact_privacy_after')) ?>
                    <?php else: ?>
                        <?= e(t('contact_privacy_plain')) ?>
                    <?php endif; ?>
                </span>
            </label>
            <?php if (isset($errors['privacy'])): ?>
                <span class="ww-contact-error" id="ww-contact-privacy-error"><?= e($errors['privacy']) ?></span>
            <?php endif; ?>
        </p>

        <?= puzzle_render('contact', $errors['puzzle'] ?? null) ?>

        <p class="ww-contact-hint"><?= e(t('contact_required_hint')) ?></p>

        <p class="ww-contact-actions">
            <button type="submit"><?= e(t('contact_send')) ?></button>
        </p>
    </form>

    <?php [$pagerPrev, $pagerNext] = page_pager_neighbors(read_pages(), $page); ?>
    <?= render_page_pager($pagerPrev, $pagerNext) ?>

    <?php if (is_logged_in()): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode((string)($page['slug'] ?? '')))) ?>"><?= e(t('edit_page')) ?></a></p>
    <?php endif; ?>
</article>
