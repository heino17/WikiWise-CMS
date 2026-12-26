<?php
$isAdmin = ((current_user()['role'] ?? '') === 'admin');
$isOffline = !empty($site_offline);
$homeSlug = (string)($home_slug ?? 'home');
$homeTitle = (string)($home_title ?? $homeSlug);
$menuByLang = is_array($menu_by_lang ?? null) ? $menu_by_lang : [];
?>
<h1><?= e(t('dashboard')) ?></h1>
<p><?= e(t('welcome_admin')) ?></p>
<div class="cards-head">
    <button type="button" class="cards-toggle" data-cards-toggle aria-expanded="true" aria-controls="dashboard-cards">▾ <?= e(t('dashboard_cards_toggle')) ?></button>
</div>
<div class="cards" id="dashboard-cards" data-dashboard-cards>
    <div class="card card-status <?= $isOffline ? 'is-offline' : 'is-online' ?>" data-card-id="status"><button type="button" class="card-pin" data-card-pin="status" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num card-status-text"><?= e($isOffline ? t('status_offline') : t('status_online')) ?></div>
        <div class="card-label"><?= e(t('site_status')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/settings')) ?>"><?= e(t('settings')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card" data-card-id="home"><button type="button" class="card-pin" data-card-pin="home" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num card-text" title="<?= e($homeTitle) ?>"><?= e($homeTitle) ?></div>
        <div class="card-label"><?= e(t('current_home')) ?></div>
        <div class="card-meta">/<?= e($homeSlug) ?></div>
        <a href="<?= e(url('/')) ?>"><?= e(t('view_site')) ?></a>
    </div>

    <div class="card" data-card-id="pages"><button type="button" class="card-pin" data-card-pin="pages" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num"><?= (int)($page_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('page_count')) ?></div>
        <a href="<?= e(url('admin/pages')) ?>"><?= e(t('manage')) ?></a>
    </div>

    <div class="card" data-card-id="menus"><button type="button" class="card-pin" data-card-pin="menus" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num"><?= (int)($menu_total ?? 0) ?></div>
        <div class="card-label"><?= e(t('menu_entries')) ?></div>
        <?php if ($menuByLang): ?>
            <div class="card-meta">
                <?php
                $parts = [];
                foreach ($menuByLang as $l => $cnt) {
                    $parts[] = lang_short((string)$l) . ': ' . (int)$cnt;
                }
                echo e(implode(' · ', $parts));
                ?>
            </div>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/menus')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card" data-card-id="uploads"><button type="button" class="card-pin" data-card-pin="uploads" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num"><?= (int)($upload_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('upload_files_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/files')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card" data-card-id="snapshots"><button type="button" class="card-pin" data-card-pin="snapshots" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num"><?= (int)($snapshot_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('snapshots_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/backups')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <div class="card" data-card-id="users"><button type="button" class="card-pin" data-card-pin="users" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num"><?= (int)($user_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('user_count')) ?></div>
        <?php if ($isAdmin): ?>
            <a href="<?= e(url('admin/users')) ?>"><?= e(t('manage')) ?></a>
        <?php endif; ?>
    </div>

    <?php
    // Postfach-Karte: nur fuer Admins und nur, wenn es die Funktion gibt oder
    // schon Nachrichten vorliegen. Der Zaehler zeigt ungelesene Nachrichten.
    $msgUnread = (int)($message_unread ?? 0);
    $msgTotal = (int)($message_total ?? 0);
    $msgSpam = (int)($message_spam ?? 0);
    ?>
    <?php if ($isAdmin && ($msgTotal > 0 || !empty($contact_enabled))): ?>
        <div class="card card-messages<?= $msgUnread > 0 ? ' has-unread' : '' ?>" data-card-id="messages"><button type="button" class="card-pin" data-card-pin="messages" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
            <div class="card-num"><?= $msgUnread ?></div>
            <div class="card-label"><?= e(t('messages_unread')) ?></div>
            <div class="card-meta"><?= e(sprintf(t('messages_card_meta'), $msgTotal)) ?><?php if ($msgSpam > 0): ?> · <?= e(sprintf(t('messages_card_spam'), $msgSpam)) ?><?php endif; ?></div>
            <a href="<?= e(url('admin/messages')) ?>"><?= e(t('messages_open_inbox')) ?></a>
        </div>
    <?php endif; ?>

    <?php
    // Installationsgroesse: Summe aller Dateien im Projektordner ohne .git.
    $size = is_array($install_size ?? null) ? $install_size : [];
    $sizeBytes = (int)($size['bytes'] ?? 0);
    $sizeFiles = (int)($size['files'] ?? 0);
    $sizeUploads = (int)($size['uploadsBytes'] ?? 0);
    $sizeComputed = (int)($size['computed'] ?? 0);
    $sizeSnapshots = (int)($size['snapshotsBytes'] ?? 0);
    $sizeUpdates = (int)($size['updatesBytes'] ?? 0);
    ?>
    <div class="card card-size" data-card-id="size"><button type="button" class="card-pin" data-card-pin="size" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
        <div class="card-num" title="<?= e(number_format($sizeBytes, 0, ',', '.')) ?> Bytes"><?= e(format_bytes($sizeBytes)) ?></div>
        <div class="card-label"><?= e(t('install_size')) ?></div>
        <div class="card-meta"><?= e(sprintf(t('install_size_files'), $sizeFiles)) ?></div>
        <div class="card-meta"><?= e(t('install_size_uploads')) ?>: <?= e(format_bytes($sizeUploads)) ?><?php if ($sizeSnapshots > 0): ?> · <?= e(t('install_size_snapshots')) ?>: <?= e(format_bytes($sizeSnapshots)) ?><?php endif; ?><?php if ($sizeUpdates > 0): ?> · <?= e(t('install_size_updates')) ?>: <?= e(format_bytes($sizeUpdates)) ?><?php endif; ?></div>
        <?php if ($sizeComputed > 0): ?>
            <div class="card-meta"><?= e(t('install_size_measured')) ?> <?= e(relative_time_label($sizeComputed)) ?><?= !empty($size['partial']) ? ' · ' . e(t('install_size_partial')) : '' ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/size/refresh')) ?>" class="card-refresh-form">
            <?= csrf_field() ?>
            <button type="submit" class="card-refresh" title="<?= e(t('install_size_refresh_hint')) ?>"><span aria-hidden="true">↻</span> <?= e(t('install_size_refresh')) ?></button>
        </form>
    </div>

    <?php if ($isAdmin): ?>
        <div class="card card-stats" data-card-id="stats"><button type="button" class="card-pin" data-card-pin="stats" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
            <div class="card-num"><?= (int)($stats_today ?? 0) ?></div>
            <div class="card-label"><?= e(t('stats_views_today')) ?></div>
            <div class="card-meta"><?= e(sprintf(t('stats_dashboard_meta'), (int)($stats_30d ?? 0))) ?></div>
            <a href="<?= e(url('admin/stats')) ?>"><?= e(t('stats_open')) ?></a>
        </div>
    <?php endif; ?>

    <?php
    // Sicherheit: Fehlversuche der letzten 24 Stunden, gesperrte Zugaenge und
    // die letzte Anmeldung. Rot eingefaerbt, sobald etwas auffaellig ist.
    $sec = is_array($security_info ?? null) ? $security_info : null;
    $secFails = $sec !== null ? (int)($sec['fails_24h'] ?? 0) : 0;
    $secBlocked = $sec !== null ? (int)($sec['blocked'] ?? 0) : 0;
    $secLastOk = $sec !== null && is_array($sec['last_ok'] ?? null) ? $sec['last_ok'] : null;
    $secAlarm = $secFails > 0 || $secBlocked > 0;
    ?>
    <?php if ($sec !== null): ?>
        <div class="card card-security<?= $secAlarm ? ' has-fails' : '' ?>" data-card-id="security"><button type="button" class="card-pin" data-card-pin="security" aria-pressed="true" title="<?= e(t('dashboard_card_pin_hint')) ?>" aria-label="<?= e(t('dashboard_card_pin_label')) ?>">📌</button>
            <div class="card-num"><?= $secFails ?></div>
            <div class="card-label"><?= e(t('security_fails_24h')) ?></div>
            <div class="card-meta">
                <?php if ($secLastOk !== null && (string)($secLastOk['user'] ?? '') !== ''): ?>
                    <?= e(t('security_last_ok')) ?>: <?= e((string)$secLastOk['user']) ?> · <?= e(login_log_age($secLastOk)) ?>
                <?php else: ?>
                    <?= e(t('security_no_login_yet')) ?>
                <?php endif; ?>
            </div>
            <div class="card-meta">
                <?php if ($secBlocked > 0): ?>
                    <?= e(sprintf(t($secBlocked === 1 ? 'security_card_blocked' : 'security_card_blocked_plural'), $secBlocked)) ?>
                <?php else: ?>
                    <?= e(t('security_blocked_none')) ?>
                <?php endif; ?>
            </div>
            <a href="<?= e(url('admin/security')) ?>"><?= e(t('security_open')) ?></a>
        </div>
    <?php endif; ?>
</div>

<?php // Demo-Karte nur zeigen, wenn die Demo-Funktion in den Einstellungen aktiv ist. ?>
<?php if ($isAdmin && demo_feature_enabled()): ?>
<section class="card card-demo" aria-labelledby="demo-card-heading">
    <h2 id="demo-card-heading" class="card-server-title"><?= e(t('demo_card_title')) ?></h2>
    <p class="hint"><?= e(t('demo_card_intro')) ?></p>
    <details class="backup-upload">
        <summary><?= e(t('demo_card_toggle')) ?></summary>
        <form method="post" action="<?= e(url('admin/demo-import')) ?>" enctype="multipart/form-data" class="backup-upload-form">
            <?= csrf_field() ?>
            <?php $demoLib = demo_library_list(); ?>
            <?php if ($demoLib !== []): ?>
                <label class="backup-file">
                    <span><?= e(t('demo_choice_label')) ?></span>
                    <select name="demo_choice">
                        <option value=""><?= e(t('demo_choice_none')) ?></option>
                        <?php foreach ($demoLib as $demo): ?>
                            <option value="<?= e($demo['file']) ?>"><?= e(demo_choice_label($demo)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <p class="hint"><?= e(t('demo_choice_or')) ?></p>
            <?php endif; ?>
            <label class="backup-file">
                <span><?= e(t('demo_file')) ?></span>
                <input type="file" name="demo" accept=".zip,application/zip" <?= $demoLib === [] ? 'required' : '' ?>>
            </label>
            <label class="backup-check">
                <input type="checkbox" name="confirm" value="1" required>
                <span><?= e(t('demo_import_confirm')) ?></span>
            </label>
            <button type="submit"><?= e(t('demo_import_button')) ?></button>
        </form>
    </details>
    <p class="hint"><?= e(t('demo_card_export_hint')) ?> <a href="<?= e(url('admin/backups')) ?>"><?= e(t('demo_card_export_link')) ?></a></p>
</section>
<?php endif; ?>

<?php if ($isAdmin && is_array($server_info ?? null)): $si = $server_info; ?>
<section class="card card-server" aria-labelledby="server-info-heading">
    <h2 id="server-info-heading" class="card-server-title"><?= e(t('server_info')) ?></h2>
    <dl class="server-info-grid">
        <div>
            <dt><?= e(t('server_php')) ?></dt>
            <dd><code><?= e($si['php_version']) ?></code> · <code><?= e($si['sapi']) ?></code></dd>
        </div>
        <div>
            <dt><?= e(t('server_uploads')) ?></dt>
            <dd>
                <span class="server-info-line"><code>upload_max_filesize: <?= e($si['upload_max']) ?></code></span>
                <span class="server-info-line"><code>post_max_size: <?= e($si['post_max']) ?></code></span>
                <span class="server-info-line"><code><?= (int)$si['effective_upload_mb'] > 0 ? 'max ' . (int)$si['effective_upload_mb'] . ' MB' : e(t('files_max_unlimited')) ?> (<?= e($si['max_file_uploads']) ?> Files)</code></span>
            </dd>
        </div>
        <div>
            <dt><?= e(t('server_limits')) ?></dt>
            <dd><code>memory_limit: <?= e($si['memory_limit']) ?></code> <code>max_execution_time: <?= e($si['max_execution_time']) ?></code></dd>
        </div>
        <div>
            <dt><?= e(t('server_software')) ?></dt>
            <dd><code><?= e($si['software']) ?> · <?= $si['https'] ? 'HTTPS' : 'HTTP' ?></code></dd>
        </div>
        <div>
            <dt><?= e(t('server_ini')) ?></dt>
            <dd><code class="server-info-path"><?= e($si['php_ini']) ?></code></dd>
        </div>
        <div>
            <dt><?= e(t('server_storage')) ?></dt>
            <dd>
                <span class="server-pill <?= $si['data_writable'] ? 'is-ok' : 'is-warn' ?>">data/ <?= e($si['data_writable'] ? t('server_writable') : t('server_not_writable')) ?></span>
                <span class="server-pill <?= $si['uploads_writable'] ? 'is-ok' : 'is-warn' ?>">uploads/ <?= e($si['uploads_writable'] ? t('server_writable') : t('server_not_writable')) ?></span>
                <?php if ($si['disk_free'] !== ''): ?>
                    <span class="server-pill"><?= e($si['disk_free']) ?> <?= e(t('server_disk_free')) ?></span>
                <?php endif; ?>
            </dd>
        </div>
        <div class="server-info-wide">
            <dt><?= e(t('server_extensions')) ?></dt>
            <dd class="server-pills">
                <?php foreach ($si['extensions'] as $extName => $loaded): ?>
                    <span class="server-pill <?= $loaded ? 'is-ok' : 'is-warn' ?>"><?= $loaded ? '✓' : '✗' ?> <?= e($extName) ?></span>
                <?php endforeach; ?>
            </dd>
        </div>
    </dl>
</section>
<?php endif; ?>

<script>
(function () {
    var wrap = document.querySelector('[data-dashboard-cards]');
    var toggle = document.querySelector('[data-cards-toggle]');
    if (!wrap || !toggle) return;
    var KEY_OPEN = 'ww_dashboard_cards_open';
    var KEY_PINNED = 'ww_dashboard_cards_pinned';
    var pinned = null;
    try { pinned = JSON.parse(window.localStorage.getItem(KEY_PINNED) || 'null'); } catch (e) {}
    if (!Array.isArray(pinned)) pinned = null;
    var collapsed = false;
    try { collapsed = window.localStorage.getItem(KEY_OPEN) === '0'; } catch (e) {}
    function save() {
        try { window.localStorage.setItem(KEY_OPEN, collapsed ? '0' : '1'); } catch (e) {}
        var ids = [];
        wrap.querySelectorAll('[data-card-id]').forEach(function (card) {
            var btn = card.querySelector('[data-card-pin]');
            if (btn && btn.getAttribute('aria-pressed') === 'true') ids.push(card.getAttribute('data-card-id'));
        });
        try { window.localStorage.setItem(KEY_PINNED, JSON.stringify(ids)); } catch (e) {}
    }
    function apply() {
        wrap.querySelectorAll('[data-card-id]').forEach(function (card) {
            var btn = card.querySelector('[data-card-pin]');
            // Nur EINMAL beim Laden den gespeicherten Stand uebernehmen.
            // Danach zaehlen allein die Klicks (aria-pressed im DOM) – sonst
            // wuerde der alte Stand jeden frischen Klick wieder ueberschreiben
            // und die Nadel erst nach F5 wieder rot zeigen.
            if (btn && pinned !== null) {
                btn.setAttribute('aria-pressed', pinned.indexOf(card.getAttribute('data-card-id')) !== -1 ? 'true' : 'false');
            }
            var keep = !btn || btn.getAttribute('aria-pressed') === 'true';
            card.hidden = collapsed && !keep;
        });
        pinned = null; // gespeicherter Stand ist ab jetzt im DOM angekommen
        toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        toggle.textContent = (collapsed ? '▸ ' : '▾ ') + toggle.getAttribute('data-label');
    }
    toggle.setAttribute('data-label', toggle.textContent.replace(/^[▾▸]\s*/, ''));
    wrap.querySelectorAll('[data-card-pin]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var on = btn.getAttribute('aria-pressed') === 'true';
            btn.setAttribute('aria-pressed', on ? 'false' : 'true');
            save();
            apply();
        });
    });
    toggle.addEventListener('click', function () {
        collapsed = !collapsed;
        save();
        apply();
    });
    apply();
})();
</script>
