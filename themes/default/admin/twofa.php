<?php
/**
 * Zwei-Faktor-Anmeldung einrichten/verwalten (eigenes Konto).
 *
 * Ablauf TOTP:
 * 1) „Einrichten“ erzeugt ein Geheimnis (pending) und zeigt QR + Geheimnis.
 * 2) Erst mit einem gueltigen ersten Code wird die Methode scharf.
 * E-Mail-Code wird mit einem Testversand bestaetigt (Link in der Mail ist
 * nicht noetig – der Code wird hier eingegeben).
 * Notfall-Codes werden einmal angezeigt und nur gehasht gespeichert.
 */
$status = is_array($twofa_status ?? null) ? $twofa_status : [
    'enabled' => false, 'totp' => false, 'mail' => false, 'recovery' => 0, 'has_email' => false,
];
$pendingSecret = (string)($pending_secret ?? '');
$qrSvg = (string)($qr_svg ?? '');
$recoveryPlain = is_array($recovery_plain ?? null) ? $recovery_plain : [];
$isSelf = (($target_username ?? '') === (current_user()['username'] ?? ''));
?>
<h1><?= e(t('twofa_manage_title')) ?></h1>
<p class="hint"><?= e(t('twofa_manage_intro')) ?></p>

<?php if (!empty($status['enabled'])): ?>
    <p><strong><?= e(t('twofa_status_on')) ?></strong>
        <?php if (!empty($status['totp'])): ?>· <?= e(t('twofa_method_totp')) ?><?php endif; ?>
        <?php if (!empty($status['mail'])): ?>· <?= e(t('twofa_method_mail')) ?><?php endif; ?>
    </p>
<?php else: ?>
    <p><strong><?= e(t('twofa_status_off')) ?></strong></p>
<?php endif; ?>

<?php if ($recoveryPlain !== []): ?>
<section class="twofa-recovery-box">
    <h2><?= e(t('twofa_recovery_title')) ?></h2>
    <p class="hint"><?= e(t('twofa_recovery_once')) ?></p>
    <pre class="twofa-codes"><?= e(implode("\n", $recoveryPlain)) ?></pre>
    <p class="hint"><?= e(t('twofa_recovery_store_hint')) ?></p>
</section>
<?php endif; ?>

<section class="twofa-section">
    <h2><?= e(t('twofa_method_totp')) ?></h2>
    <?php if (!empty($status['totp'])): ?>
        <p class="hint"><?= e(t('twofa_totp_active')) ?></p>
        <form method="post" action="<?= e(url('admin/2fa')) ?>" onsubmit="return confirm(<?= e(json_encode(t('twofa_disable_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="disable_totp">
            <button type="submit" class="link-btn"><?= e(t('twofa_disable_totp')) ?></button>
        </form>
    <?php elseif ($pendingSecret !== ''): ?>
        <p class="hint"><?= e(t('twofa_totp_setup_hint')) ?></p>
        <?php if ($qrSvg !== ''): ?>
            <div class="twofa-qr"><?= $qrSvg ?></div>
        <?php endif; ?>
        <p><?= e(t('twofa_secret')) ?>: <code><?= e(totp_secret_display($pendingSecret)) ?></code></p>
        <form method="post" action="<?= e(url('admin/2fa')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="confirm_totp">
            <label><?= e(t('twofa_code')) ?>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required placeholder="123456">
            </label>
            <button type="submit"><?= e(t('twofa_setup_confirm')) ?></button>
        </form>
        <form method="post" action="<?= e(url('admin/2fa')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel_totp">
            <button type="submit" class="link-btn"><?= e(t('twofa_setup_cancel')) ?></button>
        </form>
    <?php else: ?>
        <form method="post" action="<?= e(url('admin/2fa')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="begin_totp">
            <button type="submit"><?= e(t('twofa_setup_totp')) ?></button>
        </form>
    <?php endif; ?>
</section>

<section class="twofa-section">
    <h2><?= e(t('twofa_method_mail')) ?></h2>
    <?php if (!empty($status['mail'])): ?>
        <p class="hint"><?= e(t('twofa_mail_active')) ?></p>
        <form method="post" action="<?= e(url('admin/2fa')) ?>" onsubmit="return confirm(<?= e(json_encode(t('twofa_disable_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="disable_mail">
            <button type="submit" class="link-btn"><?= e(t('twofa_disable_mail')) ?></button>
        </form>
    <?php elseif (!empty($status['has_email'])): ?>
        <p class="hint"><?= e(t('twofa_mail_setup_hint')) ?></p>
        <?php if (!empty($mail_pending)): ?>
            <form method="post" action="<?= e(url('admin/2fa')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="confirm_mail">
                <label><?= e(t('twofa_code')) ?>
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required placeholder="123456">
                </label>
                <button type="submit"><?= e(t('twofa_setup_confirm')) ?></button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/2fa')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="begin_mail">
                <button type="submit"><?= e(t('twofa_setup_mail')) ?></button>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <p class="hint"><?= e(t('twofa_no_email')) ?></p>
    <?php endif; ?>
</section>

<section class="twofa-section">
    <h2><?= e(t('twofa_recovery_title')) ?></h2>
    <?php if (!empty($status['enabled'])): ?>
        <p class="hint"><?= e(sprintf(t('twofa_recovery_remaining'), (int)($status['recovery'] ?? 0))) ?></p>
        <form method="post" action="<?= e(url('admin/2fa')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="new_recovery">
            <button type="submit"><?= e(t('twofa_recovery_new')) ?></button>
        </form>
    <?php else: ?>
        <p class="hint"><?= e(t('twofa_recovery_setup_first')) ?></p>
    <?php endif; ?>
</section>

<?php if (!empty($status['enabled'])): ?>
<section class="twofa-section twofa-danger">
    <h2><?= e(t('twofa_disable_all')) ?></h2>
    <form method="post" action="<?= e(url('admin/2fa')) ?>" onsubmit="return confirm(<?= e(json_encode(t('twofa_disable_all_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="disable_all">
        <button type="submit" class="link-btn"><?= e(t('twofa_disable_all')) ?></button>
    </form>
</section>
<?php endif; ?>
