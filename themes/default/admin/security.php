<?php
/**
 * Anmeldeversuche: was zuletzt passiert ist und wer gerade gesperrt ist.
 * Die Ansicht ist bewusst schlicht – sie beantwortet drei Fragen:
 * Hat jemand probiert? Kommt jemand gerade nicht rein? Wer war zuletzt da?
 */
$entries = $entries ?? [];
$stats = is_array($stats ?? null) ? $stats : ['fails_24h' => 0, 'last_ok' => null, 'last_fail' => null];
$blocked = is_array($blocked ?? null) ? $blocked : [];
$maxFails = (int)($max_fails ?? 5);
$windowMinutes = (int)($window_minutes ?? 15);
$retentionDays = (int)($retention_days ?? 30);
$maxEntries = (int)($max_entries ?? 500);
$total = (int)($total ?? count($entries));
$lastOk = is_array($stats['last_ok'] ?? null) ? $stats['last_ok'] : null;
$lastFail = is_array($stats['last_fail'] ?? null) ? $stats['last_fail'] : null;
$resultLabels = [
    'ok' => t('security_result_ok'),
    'fail' => t('security_result_fail'),
    'locked' => t('security_result_locked'),
    'blocked' => t('security_result_blocked'),
];
$shortIp = static function (string $hash): string {
    return $hash === '' ? '—' : substr($hash, 0, 8);
};
$wait = static function (int $seconds): string {
    $minutes = (int)ceil($seconds / 60);
    return $minutes <= 1 ? t('security_minute') : sprintf(t('security_minutes'), $minutes);
};
?>
<h1><?= e(t('security')) ?></h1>
<p class="hint"><?= e(sprintf(t('security_hint'), $maxFails, $windowMinutes)) ?></p>

<div class="security-summary">
    <div class="security-stat<?= $stats['fails_24h'] > 0 ? ' has-fails' : '' ?>">
        <span class="security-stat-num"><?= (int)$stats['fails_24h'] ?></span>
        <span class="security-stat-label"><?= e(t('security_fails_24h')) ?></span>
        <span class="security-stat-meta">
            <?php if ($lastFail !== null): ?>
                <?= e(t('security_last_fail')) ?>: <?= e(login_log_age($lastFail)) ?>
                <?php if ((string)($lastFail['user'] ?? '') !== ''): ?> · <?= e((string)$lastFail['user']) ?><?php endif; ?>
            <?php else: ?>
                <?= e(t('security_no_fail')) ?>
            <?php endif; ?>
        </span>
    </div>
    <div class="security-stat">
        <span class="security-stat-num security-stat-num-small">
            <?php if ($lastOk !== null && (string)($lastOk['user'] ?? '') !== ''): ?>
                <?= e((string)$lastOk['user']) ?>
            <?php else: ?>
                —
            <?php endif; ?>
        </span>
        <span class="security-stat-label"><?= e(t('security_last_ok')) ?></span>
        <span class="security-stat-meta">
            <?= $lastOk !== null ? e(login_log_age($lastOk)) : e(t('security_no_login_yet')) ?>
        </span>
    </div>
    <div class="security-stat<?= $blocked !== [] ? ' has-fails' : '' ?>">
        <span class="security-stat-num"><?= count($blocked) ?></span>
        <span class="security-stat-label"><?= e(t('security_blocked')) ?></span>
        <span class="security-stat-meta">
            <?= $blocked === [] ? e(t('security_blocked_none')) : e(t('security_blocked_active')) ?>
        </span>
    </div>
</div>

<?php if ($blocked !== []): ?>
    <section class="security-blocked-box" aria-labelledby="security-blocked-heading">
        <h2 id="security-blocked-heading"><?= e(t('security_blocked')) ?></h2>
        <ul class="security-blocked">
            <?php foreach ($blocked as $item): ?>
                <li>
                    <code><?= e($shortIp((string)($item['ip'] ?? ''))) ?></code>
                    <span class="security-blocked-wait"><?= e(sprintf(t('security_blocked_until'), $wait((int)($item['retry_after'] ?? 0)))) ?></span>
                    <span class="security-blocked-count"><?= e(sprintf(t('security_blocked_count'), (int)($item['count'] ?? 0))) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="hint"><?= e(t('security_blocked_hint')) ?></p>
    </section>
<?php endif; ?>

<?php if ($entries === []): ?>
    <p class="messages-empty"><?= e(t('security_empty')) ?></p>
<?php else: ?>
    <table class="table files-table security-table">
        <thead>
            <tr>
                <th scope="col"><?= e(t('security_col_time')) ?></th>
                <th scope="col"><?= e(t('security_col_result')) ?></th>
                <th scope="col"><?= e(t('security_col_user')) ?></th>
                <th scope="col"><?= e(t('security_col_ip')) ?></th>
                <th scope="col"><?= e(t('security_col_agent')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($entries as $entry): ?>
                <?php
                $at = strtotime((string)($entry['at'] ?? '')) ?: 0;
                $result = (string)($entry['result'] ?? 'fail');
                $agent = (string)($entry['agent'] ?? '');
                ?>
                <tr class="security-row is-<?= e($result) ?>">
                    <td data-label="<?= e(t('security_col_time')) ?>">
                        <span class="messages-date"><?= e($at > 0 ? date('d.m.Y H:i', $at) : '') ?></span>
                        <span class="messages-age"><?= e(login_log_age($entry)) ?></span>
                    </td>
                    <td data-label="<?= e(t('security_col_result')) ?>">
                        <span class="security-result is-<?= e($result) ?>"><?= e($resultLabels[$result] ?? $result) ?></span>
                    </td>
                    <td data-label="<?= e(t('security_col_user')) ?>">
                        <?php if ((string)($entry['user'] ?? '') !== ''): ?>
                            <code><?= e((string)$entry['user']) ?></code>
                        <?php else: ?>
                            <span class="messages-age">—</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('security_col_ip')) ?>">
                        <code title="<?= e((string)($entry['ip'] ?? '')) ?>"><?= e($shortIp((string)($entry['ip'] ?? ''))) ?></code>
                    </td>
                    <td data-label="<?= e(t('security_col_agent')) ?>">
                        <span class="security-agent" title="<?= e($agent) ?>"><?= e($agent !== '' ? $agent : '—') ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($total > count($entries)): ?>
        <p class="hint"><?= e(sprintf(t('security_more_entries'), count($entries), $total)) ?></p>
    <?php endif; ?>
<?php endif; ?>

<div class="security-foot">
    <p class="hint"><?= e(sprintf(t('security_retention'), $retentionDays, $maxEntries)) ?></p>
    <?php if ($entries !== []): ?>
        <form method="post" action="<?= e(url('admin/security/clear')) ?>" onsubmit="return confirm(<?= e(json_encode(t('security_clear_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
            <?= csrf_field() ?>
            <button type="submit" class="button-danger"><?= e(t('security_clear')) ?></button>
        </form>
    <?php endif; ?>
</div>
