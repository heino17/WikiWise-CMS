<?php
$message = is_array($message ?? null) ? $message : [];
$status = (string)($message['status'] ?? 'new');
$created = strtotime((string)($message['created'] ?? '')) ?: 0;
$lang = (string)($message['lang'] ?? '');
$spamReason = (string)($message['spam_reason'] ?? '');
$spamLabels = [
    'links' => t('messages_reason_links'),
    'words' => t('messages_reason_words'),
    'honeypot' => t('messages_reason_honeypot'),
    'fast' => t('messages_reason_fast'),
];
$backUrl = url('admin/messages' . ($status === 'spam' ? '?filter=spam' : ''));
$replySubject = trim((string)($message['subject'] ?? ''));
$mailto = 'mailto:' . rawurlencode((string)($message['email'] ?? ''))
    . '?subject=' . rawurlencode($replySubject !== '' ? 'Re: ' . $replySubject : t('messages_reply_subject'));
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
        <dd><?= e(!empty($message['notified']) ? t('messages_notified') : t('messages_not_notified')) ?></dd>
    </dl>

    <div class="messages-body"><?= nl2br(e((string)($message['message'] ?? ''))) ?></div>

    <div class="messages-actions">
        <a class="button-link" href="<?= e($mailto) ?>"><span aria-hidden="true">✉️</span> <?= e(t('messages_reply')) ?></a>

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
