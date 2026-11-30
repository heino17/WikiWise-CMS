<?php $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
<h1><?= e(t('settings')) ?></h1>
<form method="post" action="<?= e(url('admin/settings/save')) ?>">
    <?= csrf_field() ?>
    <label><?= e(t('site_title')) ?>
        <input type="text" name="site_title" value="<?= e($settings['site_title'] ?? '') ?>">
    </label>
    <label><?= e(t('home_slug')) ?>
        <input type="text" name="home_slug" value="<?= e($settings['home_slug'] ?? 'home') ?>">
    </label>
    <label>
        <input type="checkbox" name="sticky_header" value="1" <?= !empty($settings['sticky_header']) ? 'checked' : '' ?>>
        <?= e(t('sticky_header')) ?>
    </label>
    <label><?= e(t('palette')) ?>
        <select name="palette">
            <?php foreach (available_palettes() as $id => $label): ?>
                <option value="<?= e($id) ?>" <?= (($settings['palette'] ?? 'pergament') === $id) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <p class="hint">Die Auswahl wird sofort als Vorschau angezeigt; mit „Speichern“ dauerhaft übernehmen. Sie ist der Standard für neue Besucher; der 🎨-Umschalter im Frontend wechselt nur lokal in diesem Browser. Der Hell-/Dunkel-Umschalter steht unten in der Admin-Sidebar.</p>

    <?php if (($settings['palette'] ?? '') === 'eigene'): ?>
    <details class="custom-colors" open>
        <summary>Eigene Farben</summary>
        <?php foreach (['custom_light' => t('light'), 'custom_dark' => t('dark')] as $group => $label): ?>
            <fieldset>
                <legend><?= e($label) ?></legend>
                <?php foreach (custom_color_keys() as $key => $name): ?>
                    <label><?= e($name) ?>
                        <input type="color" name="<?= e($group) ?>[<?= e($key) ?>]" value="<?= e($settings[$group][$key] ?? '#888888') ?>">
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
    </details>
    <?php endif; ?>

    <fieldset>
        <legend>Hintergrundbild (Dateiname aus data/uploads)</legend>
        <label>Hell – Dateiname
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
        <label>Hell – Deckkraft (%)
            <input type="number" name="bg_light_opacity" min="0" max="100" value="<?= (int)($settings['bg_light_opacity'] ?? 100) ?>">
        </label>

        <label>Dunkel – Dateiname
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
        <label>Dunkel – Deckkraft (%)
            <input type="number" name="bg_dark_opacity" min="0" max="100" value="<?= (int)($settings['bg_dark_opacity'] ?? 100) ?>">
        </label>
    </fieldset>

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
        var labels = <?= json_encode(available_palettes(), $jsonFlags) ?>;
        var custom = <?= json_encode(['light' => (array)($settings['custom_light'] ?? []), 'dark' => (array)($settings['custom_dark'] ?? [])], $jsonFlags) ?>;
        var dark = <?= json_encode(current_dark_mode()) ?>;
        var paletteText = <?= json_encode(t('palette'), $jsonFlags) ?>;
        var lightText = <?= json_encode(t('light'), $jsonFlags) ?>;
        var darkText = <?= json_encode(t('dark'), $jsonFlags) ?>;
        var info = document.querySelector('.admin-theme-info');
        var baseClasses = document.body.className.split(/\s+/).filter(function (c) {
            return c && c.indexOf('pal-') !== 0 && c !== 'custom-palette';
        });

        function apply(palette) {
            var classes = baseClasses.slice();
            if (/^[a-z]+$/.test(palette) && palette !== 'pergament' && palette !== 'eigene') {
                classes.push('pal-' + palette);
            }
            if (palette === 'eigene') {
                classes.push('custom-palette');
            }
            document.body.className = classes.join(' ');

            // Eigene Farben aus den gespeicherten Feldern in die Vorschau übernehmen.
            var vars = '';
            if (palette === 'eigene') {
                var group = dark ? (custom.dark || {}) : (custom.light || {});
                Object.keys(group).forEach(function (key) {
                    vars += '--' + key.replace(/_/g, '-') + ': ' + group[key] + '; ';
                });
            }
            document.body.setAttribute('style', vars);

            if (info) {
                info.textContent = paletteText + ': ' + (labels[palette] || palette) + ' · ' + (dark ? darkText : lightText);
            }
        }

        select.addEventListener('change', function () {
            apply(select.value);
        });

        // Auch Farb-Aenderungen in "Eigene" sofort anzeigen.
        document.querySelectorAll('input[type="color"][name^="custom_"]').forEach(function (input) {
            input.addEventListener('input', function () {
                if (!document.body.classList.contains('custom-palette')) return;
                var match = input.name.match(/^custom_(light|dark)\[([a-z_]+)\]$/);
                if (!match || (match[1] === 'dark') !== dark) return;
                document.body.style.setProperty('--' + match[2].replace(/_/g, '-'), input.value);
            });
        });
    })();
    </script>

    <label><?= e(t('theme')) ?>
        <select name="theme">
            <?php foreach (glob(ROOT . '/themes/*', GLOB_ONLYDIR) ?: [] as $dir): ?>
                <?php $name = basename($dir); ?>
                <option value="<?= e($name) ?>" <?= (($settings['theme'] ?? 'default') === $name) ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit"><?= e(t('save')) ?></button>
</form>