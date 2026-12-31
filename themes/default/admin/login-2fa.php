<div class="auth-box">
    <h1><?= e(t('twofa_title')) ?></h1>
    <p class="hint"><?= e(sprintf(t('twofa_intro'), (string)($pending_user ?? ''))) ?></p>
    <form method="post" action="<?= e(url('admin/login/2fa')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('twofa_code')) ?>
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus placeholder="123456">
        </label>
        <p class="hint"><?= e(sprintf(t('twofa_attempts_left'), (int)($attempts_left ?? WW_2FA_MAX_ATTEMPTS))) ?></p>
        <button type="submit"><?= e(t('twofa_verify')) ?></button>
    </form>

    <?php $st = is_array($twofa_status ?? null) ? $twofa_status : []; ?>
    <?php if (!empty($st['mail']) && !empty($st['has_email'])): ?>
    <form method="post" action="<?= e(url('admin/login/2fa')) ?>" class="twofa-mail-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mail">
        <p class="hint"><?= e(t('twofa_mail_hint')) ?></p>
        <button type="submit" class="link-btn"><?= e(t('twofa_mail_send')) ?></button>
    </form>
    <?php endif; ?>

    <p class="hint"><?= e(t('twofa_recovery_hint')) ?></p>
    <p><a href="<?= e(url('admin/login')) ?>"><?= e(t('twofa_back')) ?></a></p>
</div>
