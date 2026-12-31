<h1><?= e(t('users')) ?></h1>
<details class="new-user-details">
    <summary><?= e(t('new')) ?> <?= e(t('users')) ?></summary>
    <form method="post" action="<?= e(url('admin/users/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="original_username" value="">
        <label><?= e(t('username')) ?>
            <input type="text" name="username" required>
        </label>
        <label><?= e(t('email')) ?>
            <input type="email" name="email">
        </label>
        <label><?= e(t('role')) ?>
            <select name="role" id="new_user_role">
                <option value="editor"><?= e(t('editor')) ?></option>
                <option value="admin"><?= e(t('admin')) ?></option>
            </select>
        </label>
        <label><?= e(t('password')) ?>
            <input type="password" name="password" required minlength="8">
        </label>
        <label class="switch-label switch-lock" id="new_user_lock_label" title="<?= e(t('lock_hint')) ?>">
            <span class="switch">
                <input type="checkbox" name="locked" value="1" id="new_user_locked">
                <span class="slider"></span>
            </span>
            <span class="lock-label" id="new_user_lock_text"><?= e(t('lock')) ?></span>
        </label>
        <p class="form-hint"><?= e(t('lock_hint')) ?></p>
        <button type="submit"><?= e(t('new')) ?></button>
    </form>
</details>

<h2><?= e(t('existing_users')) ?></h2>
<table class="table users-table">
    <thead><tr><th><?= e(t('username')) ?></th><th><?= e(t('role')) ?></th><th><?= e(t('email')) ?></th><th><?= e(t('lock')) ?></th><th><?= e(t('actions')) ?></th></tr></thead>
    <tbody>
    <?php foreach (($users ?? []) as $uname => $u): ?>
        <?php $isAdmin = (($u['role'] ?? '') === 'admin'); ?>
        <tr>
            <td data-label="<?= e(t('username')) ?>"><?= e($uname) ?></td>
            <?php $roleKey = (string)($u['role'] ?? ''); ?>
            <td data-label="<?= e(t('role')) ?>"><?= e(in_array($roleKey, ['admin', 'editor'], true) ? t($roleKey) : $roleKey) ?></td>
            <td data-label="<?= e(t('email')) ?>"><?= e($u['email'] ?? '') ?></td>
            <td data-label="<?= e(t('lock')) ?>">
                <?php if ($isAdmin): ?>
                    <span class="switch-label switch-lock is-disabled" title="<?= e(t('admin_never_locked')) ?>">
                        <span class="switch">
                            <input type="checkbox" disabled aria-label="<?= e(t('admin_never_locked')) ?>">
                            <span class="slider"></span>
                        </span>
                        <span class="lock-label"><?= e(t('admin_protected')) ?></span>
                    </span>
                <?php else: ?>
                    <?php $isLocked = !empty($u['locked']); ?>
                    <form method="post" action="<?= e(url('admin/users/lock')) ?>" class="lock-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="username" value="<?= e($uname) ?>">
                        <label class="switch-label switch-lock<?= $isLocked ? ' is-locked' : '' ?>" title="<?= e(t('lock_hint')) ?>">
                            <span class="switch">
                                <input type="checkbox" name="locked" value="1" <?= $isLocked ? 'checked' : '' ?> onchange="this.form.submit()" aria-label="<?= e($isLocked ? t('locked') : t('lock')) ?>: <?= e($uname) ?>">
                                <span class="slider"></span>
                            </span>
                            <span class="lock-label"><?= e($isLocked ? t('locked') : t('lock')) ?></span>
                        </label>
                    </form>
                <?php endif; ?>
            </td>
            <td data-label="<?= e(t('actions')) ?>">
                <form method="post" action="<?= e(url('admin/users/save')) ?>" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="original_username" value="<?= e($uname) ?>">
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <select name="role" aria-label="<?= e(t('role')) ?>">
                        <option value="editor" <?= (($u['role'] ?? '') === 'editor') ? 'selected' : '' ?>><?= e(t('editor')) ?></option>
                        <option value="admin" <?= (($u['role'] ?? '') === 'admin') ? 'selected' : '' ?>><?= e(t('admin')) ?></option>
                    </select>
                    <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>" placeholder="<?= e(t('email')) ?>">
                    <input type="password" name="password" aria-label="<?= e(t('password')) ?>" placeholder="<?= e(t('password') . ' ' . t('contact_optional')) ?>">
                    <button type="submit"><?= e(t('save')) ?></button>
                </form>
                <?php $ww2fa = function_exists('twofa_status') ? twofa_status($uname) : ['enabled' => false]; ?>
                <?php if (!empty($ww2fa['enabled'])): ?>
                <span class="twofa-badge" title="<?= e(t('twofa_badge_on')) ?>">🔐 2FA</span>
                <form method="post" action="<?= e(url('admin/users/2fa-reset')) ?>" style="display:inline" onsubmit="return confirm(<?= e(json_encode(sprintf(t('twofa_reset_confirm'), $uname), JSON_UNESCAPED_UNICODE)) ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <button type="submit" class="link-btn"><?= e(t('twofa_reset_button')) ?></button>
                </form>
                <?php endif; ?>
                <?php if ($uname !== (current_user()['username'] ?? '')): ?>
                <form method="post" action="<?= e(url('admin/users/delete')) ?>" style="display:inline" onsubmit="return confirm(<?= e(json_encode(t('user_delete_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <button type="submit" class="link-btn"><?= e(t('delete')) ?></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<script>
(function () {
    var role = document.getElementById('new_user_role');
    var lock = document.getElementById('new_user_locked');
    var label = document.getElementById('new_user_lock_label');
    var text = document.getElementById('new_user_lock_text');
    if (!role || !lock || !label) return;
    var hint = <?= json_encode(t('lock_hint'), JSON_UNESCAPED_UNICODE) ?>;
    var adminHint = <?= json_encode(t('admin_never_locked'), JSON_UNESCAPED_UNICODE) ?>;
    var labelLock = <?= json_encode(t('lock'), JSON_UNESCAPED_UNICODE) ?>;
    var labelLocked = <?= json_encode(t('locked'), JSON_UNESCAPED_UNICODE) ?>;
    var labelProtected = <?= json_encode(t('admin_protected'), JSON_UNESCAPED_UNICODE) ?>;
    function sync() {
        var isAdmin = role.value === 'admin';
        if (isAdmin) lock.checked = false;
        lock.disabled = isAdmin;
        label.classList.toggle('is-disabled', isAdmin);
        label.classList.toggle('is-locked', !isAdmin && lock.checked);
        label.title = isAdmin ? adminHint : hint;
        if (text) {
            text.textContent = isAdmin ? labelProtected : (lock.checked ? labelLocked : labelLock);
        }
    }
    role.addEventListener('change', sync);
    lock.addEventListener('change', sync);
    sync();
})();
</script>
