<?php
$message = is_array($message ?? null) ? $message : [];
$status = (string)($message['status'] ?? 'new');
$created = strtotime((string)($message['created'] ?? '')) ?: 0;
$lang = (string)($message['lang'] ?? '');
$spamReason = (string)($message['spam_reason'] ?? '');
$replies = contact_message_replies($message);
$mailReady = function_exists('mail_ready') ? mail_ready() : false;
$settings = is_array($settings ?? null) ? $settings : [];
$spamLabels = [
    'links' => t('messages_reason_links'),
    'words' => t('messages_reason_words'),
    'honeypot' => t('messages_reason_honeypot'),
    'fast' => t('messages_reason_fast'),
];
$backUrl = url('admin/messages' . ($status === 'spam' ? '?filter=spam' : ''));
$replySubject = trim((string)($message['subject'] ?? ''));
$defaultReplySubject = $replySubject !== ''
    ? (preg_match('/^re:/i', $replySubject) ? $replySubject : 'Re: ' . $replySubject)
    : t('messages_reply_subject');
$mailto = 'mailto:' . rawurlencode((string)($message['email'] ?? ''))
    . '?subject=' . rawurlencode($defaultReplySubject);
?>
<p class="messages-back"><a href="<?= e($backUrl) ?>">← <?= e(t('messages_back')) ?></a></p>
<h1><?= e(t('messages_title_one')) ?></h1>

<div class="messages-detail">
    <dl class="messages-meta">
        <dt><?= e(t('messages_col_from')) ?></dt>
        <dd>
            <strong><?= e((string)($message['name'] ?? '')) ?></strong>
            <a href="<?= e('mailto:' . rawurlencode((string)($message['email'] ?? ''))) ?>"><?= e((string)($message['email'] ?? '')) ?></a>
        </dd>
        <dt><?= e(t('messages_col_received')) ?></dt>
        <dd><?= e($created > 0 ? date('d.m.Y H:i', $created) : '') ?> <span class="messages-age">(<?= e(contact_message_age($message)) ?>)</span></dd>
        <?php if ($replySubject !== ''): ?>
            <dt><?= e(t('contact_subject')) ?></dt>
            <dd><?= e($replySubject) ?></dd>
        <?php endif; ?>
        <dt><?= e(t('status')) ?></dt>
        <dd>
            <span class="messages-status is-<?= e($status) ?>"><?= e(t('messages_status_' . $status)) ?></span>
            <?php if ($spamReason !== '' && isset($spamLabels[$spamReason])): ?>
                <span class="messages-age">· <?= e($spamLabels[$spamReason]) ?></span>
            <?php endif; ?>
        </dd>
        <?php if ($lang !== ''): ?>
            <dt><?= e(t('language')) ?></dt>
            <dd><?= e(function_exists('lang_label') ? lang_label($lang) : $lang) ?> · /<?= e((string)($message['page'] ?? '')) ?></dd>
        <?php endif; ?>
        <dt><?= e(t('messages_notify')) ?></dt>
        <dd>
            <?= e(!empty($message['notified']) ? t('messages_notified') : t('messages_not_notified')) ?>
            <?php if (!empty($message['autoreplied'])): ?>
                <span class="messages-age">· <?= e(t('messages_autoreplied')) ?></span>
            <?php endif; ?>
        </dd>
    </dl>

    <div class="messages-body"><?= nl2br(e((string)($message['message'] ?? ''))) ?></div>

    <div class="messages-actions">
        <a class="button-link" href="<?= e($mailto) ?>"><span aria-hidden="true">✉️</span> <?= e(t('messages_reply_mailclient')) ?></a>

        <?php if ($status === 'spam'): ?>
            <form method="post" action="<?= e(url('admin/messages/action')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string)($message['id'] ?? '')) ?>">
                <input type="hidden" name="action" value="ham">
                <button type="submit"><?= e(t('messages_mark_ham')) ?></button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/messages/action')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e((string)($message['id'] ?? '')) ?>">
                <input type="hidden" name="action" value="spam">
                <button type="submit"><?= e(t('messages_mark_spam')) ?></button>
            </form>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/messages/action')) ?>" onsubmit="return confirm(<?= e(json_encode(t('messages_confirm_delete'), JSON_UNESCAPED_UNICODE)) ?>);">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)($message['id'] ?? '')) ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="button-danger"><?= e(t('delete')) ?></button>
        </form>
    </div>
</div>

<?php if ($status !== 'spam'): ?>
    <section class="messages-reply" aria-labelledby="messages-reply-heading">
        <h2 id="messages-reply-heading"><?= e(t('messages_reply_from_cms')) ?></h2>
        <?php if (!$mailReady): ?>
            <p class="hint messages-reply-warn">
                <?= e(t('messages_reply_no_mail_hint')) ?>
                <a href="<?= e(url('admin/settings#contact')) ?>"><?= e(t('messages_reply_no_mail_link')) ?></a>
            </p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/messages/reply')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)($message['id'] ?? '')) ?>">
            <p class="messages-reply-field">
                <label for="messages-reply-subject"><?= e(t('contact_subject')) ?></label>
                <input type="text" id="messages-reply-subject" name="reply_subject" value="<?= e($defaultReplySubject) ?>" maxlength="160" required>
            </p>
            <p class="messages-reply-field">
                <label for="messages-reply-text"><?= e(t('messages_reply_text')) ?></label>
                <textarea id="messages-reply-text" name="reply_text" rows="7" required placeholder="<?= e(t('messages_reply_placeholder')) ?>"></textarea>
            </p>
            <p class="messages-reply-actions">
                <button type="submit" <?= $mailReady ? '' : 'disabled' ?>><?= e(t('messages_reply_send')) ?></button>
                <span class="hint"><?= e(t('messages_reply_quote_hint')) ?></span>
            </p>
        </form>
    </section>
<?php endif; ?>

<?php if ($replies !== []): ?>
    <section class="messages-replies" aria-labelledby="messages-replies-heading">
        <h2 id="messages-replies-heading"><?= e(sprintf(t('messages_replies_title'), count($replies))) ?></h2>
        <?php foreach (array_reverse($replies) as $reply): ?>
            <?php
            $replyAt = strtotime((string)($reply['at'] ?? '')) ?: 0;
            $replyOk = !empty($reply['ok']);
            ?>
            <article class="messages-reply-item <?= $replyOk ? 'is-sent' : 'is-failed' ?>">
                <p class="messages-reply-head">
                    <span class="messages-status <?= $replyOk ? 'is-replied' : 'is-spam' ?>"><?= e($replyOk ? t('messages_reply_state_sent') : t('messages_reply_state_failed')) ?></span>
                    <span class="messages-age"><?= e($replyAt > 0 ? date('d.m.Y H:i', $replyAt) : '') ?><?php if (!empty($reply['by'])): ?> · <?= e(t('messages_by')) ?> <?= e((string)$reply['by']) ?><?php endif; ?></span>
                </p>
                <?php if (!$replyOk && (string)($reply['error'] ?? '') !== ''): ?>
                    <p class="messages-reply-error"><?= e(sprintf(t('messages_reply_failed'), (string)$reply['error'])) ?></p>
                <?php endif; ?>
                <p class="messages-reply-subject"><strong><?= e((string)($reply['subject'] ?? '')) ?></strong></p>
                <div class="messages-reply-body"><?= nl2br(e((string)($reply['text'] ?? ''))) ?></div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
