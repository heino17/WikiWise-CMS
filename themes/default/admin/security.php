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
$rememberDays = (int)($remember_days ?? WW_REMEMBER_DEFAULT_DAYS);
$rememberMinDays = (int)($remember_min_days ?? WW_REMEMBER_MIN_DAYS);
$rememberMaxDays = (int)($remember_max_days ?? WW_REMEMBER_MAX_DAYS);
$rememberCount = (int)($remember_count ?? 0);
$loginPuzzle = !empty($login_puzzle);
$contactPuzzle = !empty($contact_puzzle);
$integrity = is_array($integrity ?? null) ? $integrity : integrity_scan(true);
$integrityCopies = is_array($integrity_copies ?? null) ? $integrity_copies : integrity_copies();
$integrityOk = !empty($integrity['ok']);
$integrityBroken = array_values(array_filter(
    is_array($integrity['files'] ?? null) ? $integrity['files'] : [],
    static fn(array $f): bool => empty($f['ok'])
));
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

<section class="integrity-box<?= $integrityOk ? ' is-ok' : ' is-bad' ?>" id="integrity" aria-labelledby="integrity-heading">
    <div class="integrity-box-head">
        <h2 id="integrity-heading"><?= e(t('integrity_title')) ?></h2>
        <?php // Eindeutiger Parameter: erzwingt beim Klick einen echten Seiten-Reload,
              // damit die geprüfte Uhrzeit sichtbar neu geladen wird. ?>
        <a class="btn integrity-recheck" href="<?= e(url('admin/security') . '?recheck=' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '#integrity') ?>"><?= e(t('integrity_recheck')) ?></a>
    </div>
    <p class="hint"><?= e(t('integrity_hint')) ?></p>
    <p class="integrity-status-line">
        <span class="integrity-pill<?= $integrityOk ? ' is-ok' : ' is-bad' ?>">
            <?= $integrityOk ? '✓' : '✗' ?>
            <?= e($integrityOk
                ? t('integrity_status_ok')
                : sprintf(t('integrity_status_bad'), (int)($integrity['broken'] ?? 0), (int)($integrity['total'] ?? 0))) ?>
        </span>
        <span class="integrity-meta"><?= e(sprintf(
            t('integrity_checked'),
            date('d.m.Y H:i:s', (int)($integrity['checked_at'] ?? time())),
            (int)($integrity['total'] ?? 0)
        )) ?></span>
    </p>

    <?php if (!$integrityOk): ?>
        <table class="table files-table integrity-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('integrity_col_file')) ?></th>
                    <th scope="col"><?= e(t('integrity_col_size')) ?></th>
                    <th scope="col"><?= e(t('integrity_col_time')) ?></th>
                    <th scope="col"><?= e(t('integrity_col_error')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($integrityBroken as $file): ?>
                    <tr class="integrity-row is-bad">
                        <td data-label="<?= e(t('integrity_col_file')) ?>"><code><?= e((string)$file['name']) ?></code></td>
                        <td data-label="<?= e(t('integrity_col_size')) ?>"><?= e(format_bytes((int)$file['bytes'])) ?></td>
                        <td data-label="<?= e(t('integrity_col_time')) ?>"><?= e((int)$file['mtime'] > 0 ? date('d.m.Y H:i', (int)$file['mtime']) : '—') ?></td>
                        <td data-label="<?= e(t('integrity_col_error')) ?>">
                            <?= e(integrity_reason_label($file)) ?>
                            <?php if (!empty($file['copy'])): ?>
                                <span class="integrity-copy-name">data/corrupt/<?= e((string)$file['copy']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="hint"><?= e(t('integrity_banner_hint')) ?></p>
        <p class="integrity-actions"><a class="btn" href="<?= e(url('admin/backups')) ?>"><?= e(t('integrity_open_backups')) ?></a></p>
    <?php endif; ?>

    <?php if (!empty($integrity['files'])): ?>
        <details class="integrity-all-files">
            <summary><?= e(sprintf(t('integrity_all_files'), count($integrity['files']))) ?></summary>
            <ul>
                <?php foreach ($integrity['files'] as $file): ?>
                    <li class="<?= empty($file['ok']) ? 'is-bad' : 'is-ok' ?>">
                        <span aria-hidden="true"><?= empty($file['ok']) ? '✗' : '✓' ?></span>
                        <code><?= e((string)$file['name']) ?></code>
                        <span class="integrity-file-meta"><?= e(format_bytes((int)$file['bytes'])) ?> · <?= e((int)$file['mtime'] > 0 ? date('d.m.Y H:i', (int)$file['mtime']) : '—') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>

    <details class="integrity-copies">
        <summary><?= e(t('integrity_copies_title')) ?> (<?= count($integrityCopies) ?>)</summary>
        <p class="hint"><?= e(t('integrity_copies_hint')) ?></p>
        <?php if ($integrityCopies !== []): ?>
            <ul>
                <?php foreach ($integrityCopies as $copy): ?>
                    <li>
                        <code><?= e((string)$copy['file']) ?></code>
                        <span class="integrity-file-meta"><?= e(format_bytes((int)$copy['bytes'])) ?> · <?= e((int)$copy['mtime'] > 0 ? date('d.m.Y H:i', (int)$copy['mtime']) : '—') ?> · data/corrupt/<?= e((string)$copy['name']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </details>
</section>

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

<section class="security-remember-box" aria-labelledby="security-2fa-heading">
    <h2 id="security-2fa-heading"><?= e(t('twofa_manage_title')) ?></h2>
    <p class="hint"><?= e(t('twofa_manage_intro')) ?></p>
    <p><a class="btn" href="<?= e(url('admin/2fa')) ?>"><?= e(t('twofa_nav')) ?></a></p>
    <p class="hint"><?= e(t('twofa_security_note')) ?></p>
</section>

<section class="security-remember-box" aria-labelledby="security-remember-heading">
    <h2 id="security-remember-heading"><?= e(t('security_remember_title')) ?></h2>
    <p class="hint"><?= e(t('security_remember_hint')) ?></p>
    <div class="security-remember-row">
        <form method="post" action="<?= e(url('admin/security/remember')) ?>" class="security-remember-form">
            <?= csrf_field() ?>
            <label for="remember-days"><?= e(t('security_remember_days')) ?></label>
            <input
                type="number"
                id="remember-days"
                name="remember_days"
                min="<?= $rememberMinDays ?>"
                max="<?= $rememberMaxDays ?>"
                step="1"
                value="<?= $rememberDays ?>"
                required
            >
            <button type="submit"><?= e(t('save')) ?></button>
        </form>
        <form
            method="post"
            action="<?= e(url('admin/security/revoke-remember')) ?>"
            class="security-remember-revoke"
            onsubmit="return confirm(<?= e(json_encode(t('security_remember_revoke_confirm'), JSON_UNESCAPED_UNICODE)) ?>);"
        >
            <?= csrf_field() ?>
            <span class="security-remember-count">
                <?= e($rememberCount === 1 ? t('security_remember_active_one') : sprintf(t('security_remember_active_many'), $rememberCount)) ?>
            </span>
            <button type="submit" class="button-danger">
                <?= e(t('security_remember_revoke_all')) ?>
            </button>
        </form>
    </div>
</section>

<section class="security-remember-box security-puzzle-box" aria-labelledby="security-puzzle-heading">
    <h2 id="security-puzzle-heading"><?= e(t('security_puzzle_title')) ?></h2>
    <p class="hint"><?= e(t('security_puzzle_hint')) ?></p>
    <form method="post" action="<?= e(url('admin/security/puzzle')) ?>" class="security-puzzle-form">
        <?= csrf_field() ?>
        <label class="security-puzzle-check">
            <input type="checkbox" name="login_puzzle" value="1" <?= $loginPuzzle ? 'checked' : '' ?>>
            <span><?= e(t('security_puzzle_login')) ?></span>
        </label>
        <label class="security-puzzle-check">
            <input type="checkbox" name="contact_puzzle" value="1" <?= $contactPuzzle ? 'checked' : '' ?>>
            <span><?= e(t('security_puzzle_contact')) ?></span>
        </label>
        <div class="security-puzzle-actions">
            <button type="submit"><?= e(t('save')) ?></button>
        </div>
    </form>
</section>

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
