<?php
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$customForJs = ['light' => [], 'dark' => []];
$allPages = read_pages();
$sidebarEnabled = !empty($settings['sidebar_enabled']);
$sidebarAutoOpen = !empty($settings['sidebar_auto_open']);
$sidebarMenuCount = 0;
foreach ($allPages as $p) {
    if (($p['status'] ?? '') === 'published' && !empty($p['show_in_sidebar'])) {
        $sidebarMenuCount++;
    }
}
foreach (['light' => 'custom_light', 'dark' => 'custom_dark'] as $mode => $group) {
    foreach (custom_color_keys() as $key => $name) {
        $value = custom_color_value($settings, $group, $key);
        if ($value !== '') {
            $customForJs[$mode][$key] = $value;
        }
    }
}
?>
<h1><?= e(t('settings')) ?></h1>
<form method="post" action="<?= e(url('admin/settings/save')) ?>">
    <?= csrf_field() ?>

    <div class="settings-tabs" role="tablist" aria-label="<?= e(t('settings')) ?>">
        <button type="button" role="tab" class="settings-tab is-active" id="tab-general" aria-controls="panel-general" aria-selected="true" data-settings-tab="general"><?= e(t('settings_tab_general')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-appearance" aria-controls="panel-appearance" aria-selected="false" data-settings-tab="appearance"><?= e(t('settings_tab_appearance')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-colors" aria-controls="panel-colors" aria-selected="false" data-settings-tab="colors"><?= e(t('settings_tab_colors')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-languages" aria-controls="panel-languages" aria-selected="false" data-settings-tab="languages"><?= e(t('settings_tab_languages')) ?></button>
    </div>

    <section class="settings-panel" role="tabpanel" id="panel-general" aria-labelledby="tab-general" data-settings-panel="general">
        <div class="settings-row">
            <label class="settings-title"><?= e(t('site_title')) ?>
                <input type="text" name="site_title" value="<?= e($settings['site_title'] ?? '') ?>">
            </label>
            <label class="settings-slogan"><?= e(t('site_slogan')) ?>
                <input type="text" name="site_slogan" maxlength="160" value="<?= e($settings['site_slogan'] ?? '') ?>" placeholder="<?= e(t('site_slogan_placeholder')) ?>">
            </label>
            <label class="settings-slug"><?= e(t('home_slug')) ?>
                <input type="text" name="home_slug" value="<?= e($settings['home_slug'] ?? 'home') ?>" list="home-slugs" autocomplete="off">
                <datalist id="home-slugs">
                    <?php foreach ($allPages as $slug => $p): ?>
                        <option value="<?= e($slug) ?>"><?= e($p['title'] ?? $slug) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </label>
            <?php $isSiteOffline = !empty($settings['site_offline']); ?>
            <label class="switch-label settings-offline" title="<?= e(t('site_offline_hint')) ?>">
                <span data-offline-label data-label-online="<?= e(t('site_online')) ?>" data-label-offline="<?= e(t('site_offline')) ?>"><?= e($isSiteOffline ? t('site_offline') : t('site_online')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="site_offline" id="site_offline" value="1" <?= $isSiteOffline ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
        </div>
        <p class="hint settings-offline-hint"><?= e(t('site_offline_hint')) ?></p>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-appearance" aria-labelledby="tab-appearance" data-settings-panel="appearance" hidden>
        <div class="settings-row">
            <label class="settings-sidebar" title="Breite der Seitenleiste im Frontend in Pixeln (160–480)"><?= e(t('sidebar_width')) ?>
                <input type="number" name="sidebar_width" min="160" max="480" step="10" inputmode="numeric" value="<?= (int)($settings['sidebar_width'] ?? 250) ?>">
            </label>
            <label class="settings-page-width" title="Breite der Textspalte im Frontend in Pixeln (320–2400)"><?= e(t('page_width')) ?>
                <input type="number" name="page_width" min="320" max="2400" step="1" inputmode="numeric" value="<?= (int)($settings['page_width'] ?? 1169) ?>">
            </label>
            <label class="switch-label settings-sticky"><?= e(t('sticky_header')) ?>
                <span class="switch">
                    <input type="checkbox" name="sticky_header" value="1" <?= !empty($settings['sticky_header']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label settings-page-title"><?= e(t('show_page_title')) ?>
                <span class="switch">
                    <input type="checkbox" name="show_page_title" value="1" <?= !isset($settings['show_page_title']) || !empty($settings['show_page_title']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
        </div>

        <div class="settings-row settings-row-sidebar">
            <label class="switch-label settings-sidebar-on"><?= e(t('sidebar_enabled')) ?>
                <span class="switch">
                    <input type="checkbox" name="sidebar_enabled" id="sidebar_enabled" value="1" <?= $sidebarEnabled ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label settings-sidebar-auto" id="sidebar_auto_label"><?= e(t('sidebar_auto_open')) ?>
                <span class="switch">
                    <input type="checkbox" name="sidebar_auto_open" id="sidebar_auto_open" value="1" <?= $sidebarAutoOpen ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint settings-sidebar-hint">
                <?= e(sprintf(t('sidebar_menu_count'), $sidebarMenuCount)) ?>
                <?= e(t('sidebar_hint')) ?>
            </p>
        </div>

        <div class="settings-row">
            <label><?= e(t('theme')) ?>
                <select name="theme">
                    <?php foreach (glob(ROOT . '/themes/*', GLOB_ONLYDIR) ?: [] as $dir): ?>
                        <?php $name = basename($dir); ?>
                        <option value="<?= e($name) ?>" <?= (($settings['theme'] ?? 'default') === $name) ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="settings-row settings-row-cookie">
            <label class="switch-label settings-cookie"><?= e(t('cookie_banner_enabled')) ?>
                <span class="switch">
                    <input type="checkbox" name="cookie_banner_enabled" value="1" <?= !empty($settings['cookie_banner_enabled']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint settings-cookie-hint"><?= e(t('cookie_banner_hint')) ?></p>
        </div>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-colors" aria-labelledby="tab-colors" data-settings-panel="colors" hidden>
    <div class="settings-row settings-row-palette">
        <label class="settings-palette"><?= e(t('palette')) ?>
            <select name="palette">
                <?php foreach (available_palettes() as $id => $label): ?>
                    <option value="<?= e($id) ?>" <?= (($settings['palette'] ?? 'pergament') === $id) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <details class="custom-colors" id="custom-colors" <?= (($settings['palette'] ?? '') === 'eigene') ? 'open' : 'hidden' ?>>
            <summary><?= e(t('custom_colors')) ?></summary>
            <div class="custom-base-row">
                <label><?= e(t('palette_template')) ?>
                    <select name="custom_base" id="custom_base">
                        <?php foreach (built_in_palettes() as $id => $label): ?>
                            <option value="<?= e($id) ?>" <?= custom_base_palette($settings) === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="button" id="copy_palette"><?= e(t('copy_from_palette')) ?></button>
                <button type="button" id="reset_custom"><?= e(t('reset_custom')) ?></button>
            </div>
            <p class="hint"><?= e(t('custom_palette_hint')) ?></p>
            <?php foreach (['custom_light' => t('light'), 'custom_dark' => t('dark')] as $group => $label): ?>
                <fieldset>
                    <legend><?= e($label) ?></legend>
                    <?php foreach (custom_color_keys() as $key => $name): ?>
                        <?php $value = custom_color_value($settings, $group, $key); ?>
                        <label><?= e($name) ?>
                            <input type="color" name="<?= e($group) ?>[<?= e($key) ?>]" value="<?= e($value !== '' ? $value : '#888888') ?>" data-override="<?= $value !== '' ? '1' : '0' ?>">
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
        </details>
    </div>
    <p class="hint">Die Auswahl wird sofort als Vorschau angezeigt; mit „Speichern“ dauerhaft übernehmen. Sie ist der Standard für neue Besucher; der 🎨-Umschalter im Frontend wechselt nur lokal in diesem Browser. Der Hell-/Dunkel-Umschalter steht unten in der Admin-Sidebar.</p>

    <fieldset>
        <legend>Hintergrundbild (Dateiname aus data/uploads)</legend>
        <div class="bg-row">
            <label class="bg-name">Hell – Dateiname
                <input type="text" name="bg_light" id="bg_light" value="<?= e($settings['bg_light'] ?? '') ?>" placeholder="z. B. bild.jpg">
            </label>
            <div class="bg-upload-row">
                <input type="file" class="bg-file" data-target="bg_light" accept="image/*">
                <?php if (!empty($settings['bg_light'])): ?>
                    <img class="bg-preview" data-target="bg_light" src="<?= e(url('data/uploads/' . $settings['bg_light'])) ?>" alt="">
                <?php else: ?>
                    <img class="bg-preview" data-target="bg_light" src="" alt="" style="display:none">
                <?php endif; ?>
            </div>
            <label class="bg-opacity">Hell – Deckkraft (%)
                <span class="bg-opacity-control">
                    <input type="range" name="bg_light_opacity" id="bg_light_opacity" min="0" max="100" step="1"
                           value="<?= (int)($settings['bg_light_opacity'] ?? 100) ?>"
                           data-bg-opacity data-mode="light">
                    <output for="bg_light_opacity" data-bg-opacity-output><?= (int)($settings['bg_light_opacity'] ?? 100) ?> %</output>
                </span>
            </label>
        </div>

        <div class="bg-row">
            <label class="bg-name">Dunkel – Dateiname
                <input type="text" name="bg_dark" id="bg_dark" value="<?= e($settings['bg_dark'] ?? '') ?>" placeholder="z. B. bild.jpg">
            </label>
            <div class="bg-upload-row">
                <input type="file" class="bg-file" data-target="bg_dark" accept="image/*">
                <?php if (!empty($settings['bg_dark'])): ?>
                    <img class="bg-preview" data-target="bg_dark" src="<?= e(url('data/uploads/' . $settings['bg_dark'])) ?>" alt="">
                <?php else: ?>
                    <img class="bg-preview" data-target="bg_dark" src="" alt="" style="display:none">
                <?php endif; ?>
            </div>
            <label class="bg-opacity">Dunkel – Deckkraft (%)
                <span class="bg-opacity-control">
                    <input type="range" name="bg_dark_opacity" id="bg_dark_opacity" min="0" max="100" step="1"
                           value="<?= (int)($settings['bg_dark_opacity'] ?? 100) ?>"
                           data-bg-opacity data-mode="dark">
                    <output for="bg_dark_opacity" data-bg-opacity-output><?= (int)($settings['bg_dark_opacity'] ?? 100) ?> %</output>
                </span>
            </label>
        </div>
        <p class="hint">Die Regler zeigen die Wirkung sofort im aktiven Hell- bzw. Dunkel-Modus. Mit „Speichern“ wird der Wert dauerhaft übernommen.</p>
    </fieldset>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-languages" aria-labelledby="tab-languages" data-settings-panel="languages" hidden>
        <p class="hint"><?= e(t('settings_languages_placeholder')) ?></p>
    </section>

    <div class="settings-actions">
        <button type="submit"><?= e(t('save')) ?></button>
    </div>

    <script>
    (function () {
        var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-settings-tab]'));
        var panels = Array.prototype.slice.call(document.querySelectorAll('[data-settings-panel]'));
        if (!tabs.length) return;
        var storageKey = 'ww-settings-tab';

        function activate(name, persist) {
            var exists = tabs.some(function (t) { return t.getAttribute('data-settings-tab') === name; });
            if (!exists) name = tabs[0].getAttribute('data-settings-tab');
            tabs.forEach(function (t) {
                var on = t.getAttribute('data-settings-tab') === name;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(function (p) {
                p.hidden = p.getAttribute('data-settings-panel') !== name;
            });
            if (persist) {
                try { sessionStorage.setItem(storageKey, name); } catch (e) {}
            }
        }

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () {
                activate(tab.getAttribute('data-settings-tab'), true);
            });
            tab.addEventListener('keydown', function (e) {
                if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
                e.preventDefault();
                var next = (idx + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
                tabs[next].focus();
                activate(tabs[next].getAttribute('data-settings-tab'), true);
            });
        });

        var offlineInput = document.getElementById('site_offline');
        var offlineText = document.querySelector('[data-offline-label]');
        if (offlineInput && offlineText) {
            var syncOfflineLabel = function () {
                offlineText.textContent = offlineInput.checked
                    ? offlineText.getAttribute('data-label-offline')
                    : offlineText.getAttribute('data-label-online');
            };
            offlineInput.addEventListener('change', syncOfflineLabel);
            syncOfflineLabel();
        }

        var initial = '';
        var hash = (window.location.hash || '').replace(/^#/, '');
        if (hash) initial = hash;
        if (!initial) {
            try { initial = sessionStorage.getItem(storageKey) || ''; } catch (e) {}
        }
        activate(initial || tabs[0].getAttribute('data-settings-tab'), false);
    })();
    </script>

    <script>
    (function () {
        var veil = document.querySelector('.sw-bg-schleier');
        var isDark = document.body.classList.contains('dark-mode');
        document.querySelectorAll('[data-bg-opacity]').forEach(function (input) {
            var output = input.closest('.bg-opacity').querySelector('[data-bg-opacity-output]');
            function render() {
                var value = Math.max(0, Math.min(100, parseInt(input.value, 10) || 0));
                if (output) output.textContent = value + ' %';
                if (veil && input.getAttribute('data-mode') === (isDark ? 'dark' : 'light')) {
                    veil.style.opacity = String((100 - value) / 100);
                }
            }
            input.addEventListener('input', render);
        });
    })();
    </script>

    <script>
    (function () {
        var csrf = <?= json_encode(csrf_token()) ?>;
        var base = <?= json_encode(base_url()) ?>;
        document.querySelectorAll('.bg-file').forEach(function (input) {
            input.addEventListener('change', function () {
                if (!input.files || !input.files[0]) return;
                var target = input.getAttribute('data-target');
                var xhr = new XMLHttpRequest();
                xhr.open('POST', base + '/admin/upload?ajax=1');
                xhr.onload = function () {
                    if (xhr.status < 200 || xhr.status >= 300) return;
                    var json;
                    try { json = JSON.parse(xhr.responseText); } catch (e) { return; }
                    if (!json || typeof json.location !== 'string') return;
                    var filename = json.location.split('/').pop();
                    var field = document.getElementById(target);
                    if (field) field.value = filename;
                    var preview = document.querySelector('.bg-preview[data-target="' + target + '"]');
                    if (preview) {
                        preview.src = json.location;
                        preview.style.display = '';
                    }
                };
                var formData = new FormData();
                formData.append('file', input.files[0]);
                formData.append('csrf', csrf);
                xhr.send(formData);
            });
        });
    })();
    </script>

    <script>
    (function () {
        var select = document.querySelector('select[name="palette"]');
        if (!select) return;
        var baseSelect = document.getElementById('custom_base');
        var details = document.getElementById('custom-colors');
        var detailsKey = 'ww-custom-colors-open';
        var detailsStored = null;
        try { detailsStored = localStorage.getItem(detailsKey); } catch (e) {}
        if (details) {
            // Zuletzt gewaehlten Auf-/Zuklapp-Zustand im Browser merken.
            if (detailsStored !== null) details.open = detailsStored === '1';
            details.addEventListener('toggle', function () {
                detailsStored = details.open ? '1' : '0';
                try { localStorage.setItem(detailsKey, detailsStored); } catch (e) {}
            });
        }
        var copyButton = document.getElementById('copy_palette');
        var resetButton = document.getElementById('reset_custom');
        var labels = <?= json_encode(available_palettes(), $jsonFlags) ?>;
        var keys = <?= json_encode(array_keys(custom_color_keys()), $jsonFlags) ?>;
        var custom = <?= json_encode($customForJs, $jsonFlags) ?>;
        var dark = <?= json_encode(current_dark_mode()) ?>;
        var paletteText = <?= json_encode(t('palette'), $jsonFlags) ?>;
        var lightText = <?= json_encode(t('light'), $jsonFlags) ?>;
        var darkText = <?= json_encode(t('dark'), $jsonFlags) ?>;
        var info = document.querySelector('.admin-theme-info');
        var inputs = Array.prototype.slice.call(document.querySelectorAll('input[type="color"][name^="custom_"]'));
        var baseClasses = document.body.className.split(/\s+/).filter(function (c) {
            return c && c.indexOf('pal-') !== 0 && c !== 'custom-palette';
        });

        function varName(key) { return '--' + key.replace(/_/g, '-'); }

        function palClass(name) {
            return (name && name !== 'pergament' && name !== 'eigene') ? 'pal-' + name : '';
        }

        function base() { return baseSelect ? baseSelect.value : 'pergament'; }

        function clearCustomVars() {
            keys.forEach(function (key) {
                document.body.style.removeProperty(varName(key));
            });
        }

        function cssHex(value) {
            value = (value || '').trim().toLowerCase();
            if (/^#[0-9a-f]{6}$/.test(value)) return value;
            if (/^#[0-9a-f]{3}$/.test(value)) {
                return '#' + value[1] + value[1] + value[2] + value[2] + value[3] + value[3];
            }
            var rgb = value.match(/rgba?\((\d+)[,\s]+(\d+)[,\s]+(\d+)/);
            if (rgb) {
                return '#' + [rgb[1], rgb[2], rgb[3]].map(function (n) {
                    return ('0' + Number(n).toString(16)).slice(-2);
                }).join('');
            }
            return '';
        }

        function computedHex(key) {
            return cssHex(getComputedStyle(document.body).getPropertyValue(varName(key)));
        }

        // Felder ohne eigene Farbe zeigen den Wert der gerade aktiven Vorlage.
        function syncInputsFromBase() {
            inputs.forEach(function (input) {
                if (input.getAttribute('data-override') === '1') return;
                var match = input.name.match(/^custom_(light|dark)\[([a-z_]+)\]$/);
                if (!match) return;
                var storedClass = document.body.className;
                var wantedDark = match[1] === 'dark';
                if (wantedDark !== dark) {
                    document.body.classList.toggle('dark-mode', wantedDark);
                }
                var value = computedHex(match[2]);
                if (wantedDark !== dark) {
                    document.body.className = storedClass;
                }
                if (value) input.value = value;
            });
        }

        function apply(palette) {
            var classes = baseClasses.slice();
            var pc = palClass(palette);
            if (palette === 'eigene') {
                var bc = palClass(base());
                if (bc) classes.push(bc);
                classes.push('custom-palette');
            } else if (pc) {
                classes.push(pc);
            }
            document.body.className = classes.join(' ');
            clearCustomVars();

            if (palette === 'eigene') {
                var group = dark ? (custom.dark || {}) : (custom.light || {});
                Object.keys(group).forEach(function (key) {
                    document.body.style.setProperty(varName(key), group[key]);
                });
            }

            if (details) {
                details.hidden = (palette !== 'eigene');
                // Gespeicherten Zustand respektieren, sonst beim Wechsel oeffnen.
                if (palette === 'eigene' && detailsStored !== '0') details.open = true;
            }
            if (info) {
                var name = labels[palette] || palette;
                if (palette === 'eigene') {
                    name += ' (' + (labels[base()] || base()) + ')';
                }
                info.textContent = paletteText + ': ' + name + ' · ' + (dark ? darkText : lightText);
            }
            if (palette === 'eigene') syncInputsFromBase();
        }

        // Die berechneten Farben einer Welt in beiden Modi lesen. Dafür wird
        // der Body kurz auf die Quellklasse umgestellt und danach wieder
        // restored - wie im simplewiki-Vorbild.
        function readWorld(source) {
            var storedClass = document.body.className;
            var storedStyle = document.body.getAttribute('style') || '';
            var result = { light: {}, dark: {} };
            [['light', false], ['dark', true]].forEach(function (mode) {
                var classes = baseClasses.slice();
                var pc = palClass(source);
                if (pc) classes.push(pc);
                document.body.className = classes.join(' ');
                document.body.classList.toggle('dark-mode', mode[1]);
                clearCustomVars();
                keys.forEach(function (key) {
                    var value = computedHex(key);
                    if (value) result[mode[0]][key] = value;
                });
            });
            document.body.className = storedClass;
            document.body.setAttribute('style', storedStyle);
            return result;
        }

        function fillInputs(values) {
            inputs.forEach(function (input) {
                var match = input.name.match(/^custom_(light|dark)\[([a-z_]+)\]$/);
                if (!match || !values[match[1]] || !values[match[1]][match[2]]) return;
                input.value = values[match[1]][match[2]];
                input.setAttribute('data-override', '1');
            });
        }

        if (copyButton) {
            copyButton.addEventListener('click', function () {
                var copied = readWorld(base());
                custom.light = copied.light;
                custom.dark = copied.dark;
                fillInputs(copied);
                select.value = 'eigene';
                apply('eigene');
            });
        }

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                custom = { light: {}, dark: {} };
                inputs.forEach(function (input) { input.setAttribute('data-override', '0'); });
                apply('eigene');
            });
        }

        if (baseSelect) {
            baseSelect.addEventListener('change', function () {
                if (select.value === 'eigene') apply('eigene');
            });
        }

        select.addEventListener('change', function () {
            apply(select.value);
        });

        // Farb-Aenderungen in "Eigene" sofort anzeigen.
        inputs.forEach(function (input) {
            input.addEventListener('input', function () {
                if (select.value !== 'eigene') return;
                var match = input.name.match(/^custom_(light|dark)\[([a-z_]+)\]$/);
                if (!match || (match[1] === 'dark') !== dark) return;
                custom[match[1]][match[2]] = input.value;
                input.setAttribute('data-override', '1');
                document.body.style.setProperty(varName(match[2]), input.value);
            });
        });

        apply(select.value);
    })();
    </script>

    <script>
    (function () {
        var on = document.getElementById('sidebar_enabled');
        var auto = document.getElementById('sidebar_auto_open');
        if (!on || !auto) return;
        var label = auto.closest('.switch-label');
        var sync = function () {
            auto.disabled = !on.checked;
            if (label) label.classList.toggle('is-disabled', !on.checked);
        };
        on.addEventListener('change', sync);
        sync();
    })();
    </script>
</form>