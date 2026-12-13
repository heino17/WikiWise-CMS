<?php
$messages = $messages ?? [];
$filter = (string)($filter ?? 'all');
$counts = is_array($counts ?? null) ? $counts : ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0, 'spam' => 0];
$contactEnabled = !empty($contactEnabled);
$retentionDays = (int)($retentionDays ?? 0);
$statusLabels = [
    'new' => t('messages_status_new'),
    'read' => t('messages_status_read'),
    'replied' => t('messages_status_replied'),
    'spam' => t('messages_status_spam'),
];
$filters = [
    'all' => t('messages_filter_all'),
    'new' => t('messages_status_new'),
    'read' => t('messages_status_read'),
    'replied' => t('messages_status_replied'),
    'spam' => t('messages_status_spam'),
];
?>
<h1><?= e(t('messages')) ?></h1>
<p class="hint"><?= e(t('messages_hint')) ?></p>

<?php if (!$contactEnabled): ?>
    <div class="flash error">
        <?= e(t('messages_contact_off')) ?>
        <a href="<?= e(url('admin/settings#contact')) ?>"><?= e(t('messages_contact_off_link')) ?></a>
    </div>
<?php endif; ?>

<div class="messages-toolbar">
    <nav class="messages-filters" aria-label="<?= e(t('messages_filters')) ?>">
        <?php foreach ($filters as $key => $label): ?>
            <?php
            $count = $key === 'all' ? (int)$counts['all'] : (int)($counts[$key] ?? 0);
            $isActive = $filter === $key;
            ?>
            <a class="messages-filter<?= $isActive ? ' is-active' : '' ?>"
               href="<?= e(url('admin/messages' . ($key === 'all' ? '' : '?filter=' . $key))) ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= e($label) ?> <span class="messages-count"><?= (int)$count ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <p class="messages-export">
        <a class="button-link secondary" href="<?= e(url('admin/messages/export' . ($filter === 'all' ? '' : '?filter=' . $filter))) ?>">
            <span aria-hidden="true">⬇️</span> <?= e(t('messages_export')) ?>
        </a>
    </p>
</div>

<?php if ($retentionDays > 0): ?>
    <p class="hint"><?= e(sprintf(t('messages_retention_hint'), $retentionDays)) ?></p>
<?php endif; ?>

<?php if ($messages === []): ?>
    <p class="messages-empty"><?= e(t('messages_empty')) ?></p>
<?php else: ?>
    <table class="table files-table messages-table">
        <thead>
            <tr>
                <th scope="col"><?= e(t('messages_col_received')) ?></th>
                <th scope="col"><?= e(t('messages_col_from')) ?></th>
                <th scope="col"><?= e(t('messages_col_subject')) ?></th>
                <th scope="col"><?= e(t('status')) ?></th>
                <th scope="col" class="messages-col-actions"><?= e(t('actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($messages as $message): ?>
                <?php
                $id = (string)($message['id'] ?? '');
                $status = (string)($message['status'] ?? 'new');
                $created = strtotime((string)($message['created'] ?? '')) ?: 0;
                $replies = contact_message_replies($message);
                $subject = trim((string)($message['subject'] ?? ''));
                if ($subject === '') {
                    $excerpt = trim((string)($message['message'] ?? ''));
                    $subject = function_exists('mb_substr') ? mb_substr($excerpt, 0, 60, 'UTF-8') : substr($excerpt, 0, 60);
                    if (contact_len($excerpt) > 60) {
                        $subject .= '…';
                    }
                }
                ?>
                <tr class="messages-row is-<?= e($status) ?>">
                    <td data-label="<?= e(t('messages_col_received')) ?>">
                        <span class="messages-date" title="<?= e($created > 0 ? date('d.m.Y H:i', $created) : '') ?>">
                            <?= e($created > 0 ? date('d.m.Y', $created) : '') ?>
                        </span>
                        <span class="messages-age"><?= e(contact_message_age($message)) ?></span>
                    </td>
                    <td data-label="<?= e(t('messages_col_from')) ?>">
                        <a class="messages-open" href="<?= e(url('admin/messages/view?id=' . urlencode($id))) ?>"><?= e((string)($message['name'] ?? '')) ?></a>
                        <span class="messages-mail"><?= e((string)($message['email'] ?? '')) ?></span>
                    </td>
                    <td data-label="<?= e(t('messages_col_subject')) ?>">
                        <a class="messages-open messages-subject" href="<?= e(url('admin/messages/view?id=' . urlencode($id))) ?>"><?= e($subject) ?></a>
                        <?php if ($replies !== []): ?>
                            <span class="messages-mail"><?= e(sprintf(t('messages_reply_count'), count($replies))) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('status')) ?>">
                        <span class="messages-status is-<?= e($status) ?>"><?= e($statusLabels[$status] ?? $status) ?></span>
                    </td>
                    <td class="messages-col-actions" data-label="<?= e(t('actions')) ?>">
                        <div class="table-icon-actions">
                            <a class="icon-action" href="<?= e(url('admin/messages/view?id=' . urlencode($id))) ?>" title="<?= e(t('messages_open')) ?>" aria-label="<?= e(t('messages_open')) ?>: <?= e((string)($message['name'] ?? '')) ?>"><span aria-hidden="true">📖</span></a>
                            <?php if ($status === 'spam'): ?>
                                <form method="post" action="<?= e(url('admin/messages/action')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($id) ?>">
                                    <input type="hidden" name="action" value="ham">
                                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                    <button type="submit" class="icon-action" title="<?= e(t('messages_mark_ham')) ?>" aria-label="<?= e(t('messages_mark_ham')) ?>"><span aria-hidden="true">✉️</span></button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('admin/messages/action')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($id) ?>">
                                    <input type="hidden" name="action" value="spam">
                                    <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                    <button type="submit" class="icon-action" title="<?= e(t('messages_mark_spam')) ?>" aria-label="<?= e(t('messages_mark_spam')) ?>"><span aria-hidden="true">🚫</span></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/messages/action')) ?>" onsubmit="return confirm(<?= e(json_encode(t('messages_confirm_delete'), JSON_UNESCAPED_UNICODE)) ?>);">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($id) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>"><span aria-hidden="true">🗑️</span></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
