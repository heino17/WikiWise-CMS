<?php
declare(strict_types=1);

/**
 * Bildnachweis-Plugin.
 *
 * Gibt unten im Footer einen Link „Bildnachweise“ aus. Ein Klick öffnet ein
 * Fenster mit den Angaben zu den verwendeten Bildern (Urheber, Quelle,
 * Lizenz, Änderungshinweise) inklusive Links.
 *
 * Die Angaben stehen direkt in dieser Datei und können hier angepasst
 * werden. Wer das Plugin nicht bearbeiten möchte, kann stattdessen unten
 * eine eigene Adresse für einen einfachen Link eintragen.
 *
 * Abschaltbar unter Einstellungen → Plugins.
 */

// ---------------------------------------------------------------------------
// Einstellungen – hier die Bildangaben eintragen.
//
// Jeder Eintrag in 'credits' steht für ein Bild und kann folgende Felder haben
// (alle außer mindestens einem Inhalt sind optional). Für ein weiteres Bild
// einfach einen weiteren Eintrag in die Liste aufnehmen:
//   title        Titel oder kurze Beschreibung des Bildes / Einsatzorts
//   author       Name des Urhebers (Fotograf, Illustrator, Künstler) – oder
//                eine Liste, wenn mehrere Urheber ein Bild gemacht haben:
//                'author' => ['Erika Mustermann', 'Max Beispiel'],
//   source       Name der Quelle (Agentur, Website, Buch …)
//   source_url   Adresse zur Quelle (http/https oder /pfad)
//   license      Lizenzangabe (z. B. „CC BY 4.0“ oder „© alle Rechte“)
//   license_url  Adresse zur Lizenz
//   changes      Hinweis auf Änderungen (z. B. „zugeschnitten“)
//
// 'external_url': Optional Adresse für einen einfachen Link statt des
//   Fensters (z. B. auf eine eigene Seite „Bildnachweise“). Leer lassen, damit
//   die Liste als Fenster erscheint.
// 'label': Optional eigener Text für den Link; leer = je Sprache automatisch.
// ---------------------------------------------------------------------------
function ww_bildnachweis_config(): array
{
    return [
        'credits' => [
            [
                'title' => 'Beispielbild – bitte durch eigene Angaben ersetzen',
                'author' => 'Erika Mustermann',
                'source' => 'Beispielquelle',
                'source_url' => 'https://example.org/bild',
                'license' => 'CC BY 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
                'changes' => 'zugeschnitten',
            ],
            [
                'title' => 'Zweites Beispielbild – bitte durch eigene Angaben ersetzen',
                'author' => ['Max Beispiel', 'Anna Muster'],
                'source' => 'Zweite Beispielquelle',
                'source_url' => 'https://example.org/zweites-bild',
                'license' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                'changes' => 'verkleinert',
            ],
        ],
        'external_url' => '',
        'label' => '',
    ];
}

add_action('site_footer_after', 'ww_bildnachweis_footer', 10);

function ww_bildnachweis_texts(string $lang): array
{
    $texts = [
        'de' => [
            'link' => 'Bildnachweise',
            'title' => 'Bildnachweise',
            'intro' => 'Quellen und Lizenzen der auf dieser Website verwendeten Bilder.',
            'author' => 'Urheber',
            'source' => 'Quelle',
            'license' => 'Lizenz',
            'changes' => 'Änderungen',
            'close' => 'Schließen',
        ],
        'en' => [
            'link' => 'Image credits',
            'title' => 'Image credits',
            'intro' => 'Sources and licences of the images used on this website.',
            'author' => 'Author',
            'source' => 'Source',
            'license' => 'Licence',
            'changes' => 'Changes',
            'close' => 'Close',
        ],
        'ru' => [
            'link' => 'Источники изображений',
            'title' => 'Источники изображений',
            'intro' => 'Источники и лицензии изображений, используемых на этом сайте.',
            'author' => 'Автор',
            'source' => 'Источник',
            'license' => 'Лицензия',
            'changes' => 'Изменения',
            'close' => 'Закрыть',
        ],
        'es' => [
            'link' => 'Créditos de imágenes',
            'title' => 'Créditos de imágenes',
            'intro' => 'Fuentes y licencias de las imágenes utilizadas en este sitio.',
            'author' => 'Autor',
            'source' => 'Fuente',
            'license' => 'Licencia',
            'changes' => 'Cambios',
            'close' => 'Cerrar',
        ],
        'fr' => [
            'link' => 'Crédits d’images',
            'title' => 'Crédits d’images',
            'intro' => 'Sources et licences des images utilisées sur ce site.',
            'author' => 'Auteur',
            'source' => 'Source',
            'license' => 'Licence',
            'changes' => 'Modifications',
            'close' => 'Fermer',
        ],
        'ja' => [
            'link' => '画像クレジット',
            'title' => '画像クレジット',
            'intro' => 'このサイトで使用している画像の出典とライセンス。',
            'author' => '作者',
            'source' => '出典',
            'license' => 'ライセンス',
            'changes' => '変更',
            'close' => '閉じる',
        ],
        'ko' => [
            'link' => '이미지 출처',
            'title' => '이미지 출처',
            'intro' => '이 사이트에 사용된 이미지의 출처와 라이선스.',
            'author' => '작성자',
            'source' => '출처',
            'license' => '라이선스',
            'changes' => '변경 사항',
            'close' => '닫기',
        ],
        'zh-CN' => [
            'link' => '图片署名',
            'title' => '图片署名',
            'intro' => '本站所用图片的来源与许可。',
            'author' => '作者',
            'source' => '来源',
            'license' => '许可协议',
            'changes' => '修改',
            'close' => '关闭',
        ],
    ];
    return $texts[$lang] ?? $texts['en'];
}

function ww_bildnachweis_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Einzelwert oder Liste zu einer sauberen Liste nicht leerer Zeichenketten
 * machen (z. B. für mehrere Urheber: 'author' => ['A', 'B']).
 */
function ww_bildnachweis_values(mixed $value): array
{
    $items = is_array($value) ? $value : [$value];
    $out = [];
    foreach ($items as $item) {
        if (is_string($item) || is_int($item) || is_float($item)) {
            $item = trim((string)$item);
            if ($item !== '') {
                $out[] = $item;
            }
        }
    }
    return $out;
}

/**
 * Nur brauchbare Linkziele als href zulassen (http/https, relative Pfade,
 * Anker). Alles andere wird als Text angezeigt.
 */
function ww_bildnachweis_safe_href(string $url): bool
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }
    if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
        return true;
    }
    return (bool)preg_match('~^https?://~i', $url);
}

function ww_bildnachweis_footer(): void
{
    $config = ww_bildnachweis_config();

    $lang = (string)($GLOBALS['WW_CURRENT_LANG'] ?? (function_exists('current_lang') ? current_lang() : 'de'));
    $texts = ww_bildnachweis_texts($lang);
    $label = trim((string)($config['label'] ?? ''));
    if ($label === '') {
        $label = $texts['link'];
    }

    $external = trim((string)($config['external_url'] ?? ''));
    if ($external !== '' && ww_bildnachweis_safe_href($external)) {
        echo '<div class="ww-credit-footer"><a class="ww-credit-link" href="' . ww_bildnachweis_esc($external) . '" rel="noopener noreferrer">' . ww_bildnachweis_esc($label) . '</a></div>';
        return;
    }

    $credits = [];
    if (is_array($config['credits'] ?? null)) {
        foreach ($config['credits'] as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $clean = [
                'authors' => ww_bildnachweis_values($entry['author'] ?? ''),
            ];
            foreach (['title', 'source', 'source_url', 'license', 'license_url', 'changes'] as $key) {
                $clean[$key] = trim((string)($entry[$key] ?? ''));
            }
            if ($clean['title'] . $clean['source'] . $clean['license'] . $clean['changes'] === '' && $clean['authors'] === []) {
                continue;
            }
            $credits[] = $clean;
        }
    }
    if ($credits === []) {
        return;
    }

    $dialogId = 'ww-credit-dialog';
    $titleId = 'ww-credit-title';
    ?>
<style>
.ww-credit-footer { margin-top: .35rem; text-align: center; }
.ww-credit-link { display: inline-block; padding: 0; border: 0; background: none; color: inherit; font: inherit; font-size: .8rem; text-decoration: underline; text-underline-offset: .15em; cursor: pointer; }
.ww-credit-link:hover, .ww-credit-link:focus-visible,
.site-footer .ww-credit-footer .ww-credit-link:hover,
.site-footer .ww-credit-footer .ww-credit-link:focus-visible { color: var(--accent-color, #b8860b); }
.site-footer .ww-credit-footer .ww-credit-link { margin: 0; color: var(--text-muted, #666); }
.ww-credit-dialog { width: min(38rem, calc(100vw - 1.5rem)); max-height: calc(100vh - 2rem); padding: 0; border: 1px solid var(--border-color, #e0d8c8); border-radius: 12px; background: var(--bg-secondary, #fff); color: var(--text-primary, #3d2f1f); box-shadow: 0 18px 48px var(--shadow-color, rgba(0, 0, 0, .28)); }
.ww-credit-dialog:not([open]) { display: none; }
.ww-credit-dialog::backdrop { background: rgba(0, 0, 0, .45); }
.ww-credit-dialog-inner { padding: 1.05rem 1.15rem 1.15rem; }
.ww-credit-dialog-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .35rem; }
.ww-credit-dialog-title { margin: 0; font-size: 1.05rem; line-height: 1.3; color: var(--text-primary, #3d2f1f); }
.ww-credit-dialog-close { flex: none; width: 1.85rem; height: 1.85rem; border: 1px solid transparent; border-radius: 6px; background: transparent; color: var(--text-muted, #8b7355); font-size: 1.3rem; line-height: 1; cursor: pointer; }
.ww-credit-dialog-close:hover, .ww-credit-dialog-close:focus-visible { background: var(--bg-hover, #f0ebe0); color: var(--text-primary, #3d2f1f); }
.ww-credit-dialog-intro { margin: 0 0 .85rem; font-size: .88rem; line-height: 1.48; color: var(--text-secondary, #6b5744); }
.ww-credit-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .75rem; }
.ww-credit-item { padding: .75rem .85rem; border: 1px solid var(--border-color, #e0d8c8); border-radius: 8px; background: var(--bg-primary, #f7f7f9); }
.ww-credit-item-title { display: block; margin-bottom: .35rem; font-size: .95rem; color: var(--text-primary, #3d2f1f); }
.ww-credit-meta { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: .2rem .65rem; margin: 0; font-size: .86rem; line-height: 1.45; }
.ww-credit-meta dt { color: var(--text-muted, #8b7355); }
.ww-credit-meta dd { margin: 0; overflow-wrap: anywhere; color: var(--text-primary, #3d2f1f); }
.ww-credit-meta a { color: var(--accent-color, #b8860b); }
.ww-credit-actions { margin-top: .9rem; text-align: right; }
.ww-credit-close-btn { padding: .42rem .85rem; border: 1px solid var(--border-color, #e0d8c8); border-radius: 6px; background: var(--bg-secondary, #fff); color: var(--text-primary, #3d2f1f); font: inherit; font-size: .88rem; cursor: pointer; }
.ww-credit-close-btn:hover, .ww-credit-close-btn:focus-visible { border-color: var(--accent-color, #b8860b); }
@media (max-width: 520px) { .ww-credit-meta { grid-template-columns: 1fr; gap: .1rem; } .ww-credit-meta dd { margin-bottom: .35rem; } }
@media print { .ww-credit-dialog { display: none !important; } }
</style>
<div class="ww-credit-footer">
    <button type="button" class="ww-credit-link" data-ww-credit-open aria-haspopup="dialog" aria-controls="<?= $dialogId ?>"><?= ww_bildnachweis_esc($label) ?></button>
</div>
<dialog class="ww-credit-dialog" id="<?= $dialogId ?>" aria-labelledby="<?= $titleId ?>">
    <div class="ww-credit-dialog-inner">
        <div class="ww-credit-dialog-head">
            <h2 class="ww-credit-dialog-title" id="<?= $titleId ?>"><?= ww_bildnachweis_esc($texts['title']) ?></h2>
            <button type="button" class="ww-credit-dialog-close" data-ww-credit-close aria-label="<?= ww_bildnachweis_esc($texts['close']) ?>" title="<?= ww_bildnachweis_esc($texts['close']) ?>">&times;</button>
        </div>
        <p class="ww-credit-dialog-intro"><?= ww_bildnachweis_esc($texts['intro']) ?></p>
        <ul class="ww-credit-list">
            <?php foreach ($credits as $credit): ?>
            <li class="ww-credit-item">
                <?php if ($credit['title'] !== ''): ?>
                <strong class="ww-credit-item-title"><?= ww_bildnachweis_esc($credit['title']) ?></strong>
                <?php endif; ?>
                <dl class="ww-credit-meta">
                    <?php if ($credit['authors'] !== []): ?>
                    <dt><?= ww_bildnachweis_esc($texts['author']) ?></dt>
                    <dd><?= ww_bildnachweis_esc(implode(', ', $credit['authors'])) ?></dd>
                    <?php endif; ?>
                    <?php if ($credit['source'] !== '' || $credit['source_url'] !== ''): ?>
                    <dt><?= ww_bildnachweis_esc($texts['source']) ?></dt>
                    <dd>
                        <?php if ($credit['source_url'] !== '' && ww_bildnachweis_safe_href($credit['source_url'])): ?>
                        <a href="<?= ww_bildnachweis_esc($credit['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= ww_bildnachweis_esc($credit['source'] !== '' ? $credit['source'] : $credit['source_url']) ?></a>
                        <?php else: ?>
                        <?= ww_bildnachweis_esc($credit['source']) ?>
                        <?php endif; ?>
                    </dd>
                    <?php endif; ?>
                    <?php if ($credit['license'] !== '' || $credit['license_url'] !== ''): ?>
                    <dt><?= ww_bildnachweis_esc($texts['license']) ?></dt>
                    <dd>
                        <?php if ($credit['license_url'] !== '' && ww_bildnachweis_safe_href($credit['license_url'])): ?>
                        <a href="<?= ww_bildnachweis_esc($credit['license_url']) ?>" target="_blank" rel="noopener noreferrer"><?= ww_bildnachweis_esc($credit['license'] !== '' ? $credit['license'] : $credit['license_url']) ?></a>
                        <?php else: ?>
                        <?= ww_bildnachweis_esc($credit['license']) ?>
                        <?php endif; ?>
                    </dd>
                    <?php endif; ?>
                    <?php if ($credit['changes'] !== ''): ?>
                    <dt><?= ww_bildnachweis_esc($texts['changes']) ?></dt>
                    <dd><?= ww_bildnachweis_esc($credit['changes']) ?></dd>
                    <?php endif; ?>
                </dl>
            </li>
            <?php endforeach; ?>
        </ul>
        <div class="ww-credit-actions">
            <button type="button" class="ww-credit-close-btn" data-ww-credit-close><?= ww_bildnachweis_esc($texts['close']) ?></button>
        </div>
    </div>
</dialog>
<script>
(function () {
    var dialog = document.getElementById('<?= $dialogId ?>');
    if (!dialog) return;
    var triggers = document.querySelectorAll('[data-ww-credit-open]');
    triggers.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        });
    });
    var close = function () {
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
    };
    dialog.querySelectorAll('[data-ww-credit-close]').forEach(function (btn) {
        btn.addEventListener('click', close);
    });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) close();
    });
})();
</script>
    <?php
}
