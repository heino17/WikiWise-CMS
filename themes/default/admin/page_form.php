<?php
$editorDark = current_dark_mode();
$editorPalette = current_palette();
$editorBodyClass = palette_body_class($editorPalette, $editorDark, '', $settings);
$editorCustom = palette_css_vars($settings, $editorDark, true, $editorPalette);
$editorStyle = $editorCustom !== '' ? 'body.custom-palette { ' . $editorCustom . ' }' : '';

// Die TinyMCE-Oberflaeche folgt der Admin-Sprache. Englisch ist im Core
// enthalten, weitere Sprachen kommen aus lokalen Community-Sprachpaketen.
$editorLang = current_lang();
$tinymceLangMap = [
    'de'    => 'de',
    'ru'    => 'ru',
    'es'    => 'es',
    'fr'    => 'fr_FR',
    'ja'    => 'ja',
    'ko'    => 'ko_KR',
    'zh-CN' => 'zh_CN',
];
$editorLangUrl = '';
if (isset($tinymceLangMap[$editorLang])) {
    $tmCode = $tinymceLangMap[$editorLang];
    if (is_file(ROOT . '/assets/tinymce/langs/' . $tmCode . '.js')) {
        $editorLang = $tmCode;
        $editorLangUrl = url('assets/tinymce/langs/' . $tmCode . '.js');
    } else {
        $editorLang = 'en';
    }
} else {
    $editorLang = 'en';
}

// Schlagworte dieser Seite und die Vorschlaege je Sprache. Beim Umschalten
// der Sprache im Formular wechselt die Vorschlagsliste sofort mit.
$pageTags = normalize_tags($page['tags'] ?? []);
$tagLang = (string)($page['lang'] ?? ($settings['default_lang'] ?? 'de'));
$tagLangs = [];
foreach ((array)($settings['languages'] ?? ['de', 'en']) as $l) {
    $l = (string)$l;
    if ($l !== '' && !in_array($l, $tagLangs, true)) {
        $tagLangs[] = $l;
    }
}
if ($tagLang !== '' && !in_array($tagLang, $tagLangs, true)) {
    $tagLangs[] = $tagLang;
}
$tagsByLang = [];
foreach ($tagLangs as $l) {
    $tagsByLang[$l] = array_values(all_page_tags($pages ?? [], $l));
}
$tagJson = json_encode($tagsByLang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($tagJson === false) {
    $tagJson = '{}';
}
$tagRemoveJson = json_encode(t('tag_remove'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($tagRemoveJson === false) {
    $tagRemoveJson = '"×"';
}

// Slug-Vorschlaege je Sprache fuer Parent- und Uebersetzungsfelder.
$defaultLang = (string)($settings['default_lang'] ?? 'de');
$currentSlug = (string)($page['slug'] ?? '');
$pagesByLang = [];
foreach ($tagLangs as $l) {
    $pagesByLang[$l] = [];
    foreach (($pages ?? []) as $s => $pp) {
        if ($s === $currentSlug) continue;
        if ((string)($pp['lang'] ?? $defaultLang) !== $l) continue;
        $pagesByLang[$l][] = [
            'slug' => (string)$s,
            'title' => (string)($pp['title'] ?? $s),
        ];
    }
}
$parentLang = $tagLang !== '' ? $tagLang : $defaultLang;
if (!isset($pagesByLang[$parentLang])) {
    $pagesByLang[$parentLang] = [];
}
$pagesJson = json_encode($pagesByLang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($pagesJson === false) {
    $pagesJson = '{}';
}

// Medienbibliothek: alle Dateien unter data/uploads/ (inkl. Unterordner). Neueste zuerst,
// damit frisch hochgeladene Bilder/Videos direkt oben stehen.
$editorMediaTypes = [
    'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image',
    'gif' => 'image', 'webp' => 'image',
    'mp4' => 'video', 'webm' => 'video', 'ogv' => 'video', 'mov' => 'video',
    'mp3' => 'audio', 'm4a' => 'audio', 'aac' => 'audio', 'aif' => 'audio',
    'aiff' => 'audio', 'caf' => 'audio', 'wav' => 'audio', 'flac' => 'audio',
    'oga' => 'audio', 'opus' => 'audio', 'wma' => 'audio',
    'pdf' => 'file',
];
$formatMediaSize = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
};
$editorMediaItems = [];
// Rekursiv durch data/uploads/ - Unterordner wie gallery/ gehoeren
// genauso zur Medienbibliothek (Anzeige als gallery/bild.jpg).
$collectMedia = static function (string $dir, string $prefix) use (&$collectMedia, &$editorMediaItems, $editorMediaTypes, $formatMediaSize): void {
    foreach (glob($dir . '/*') ?: [] as $mediaFile) {
        if (is_dir($mediaFile)) {
            if (basename($mediaFile)[0] === '.') {
                continue;
            }
            $collectMedia($mediaFile, $prefix === '' ? basename($mediaFile) : $prefix . '/' . basename($mediaFile));
            continue;
        }
        if (!is_file($mediaFile)) {
            continue;
        }
        $mediaBase = basename($mediaFile);
        if ($mediaBase === '' || $mediaBase[0] === '.') {
            continue;
        }
        $mediaExt = strtolower(pathinfo($mediaBase, PATHINFO_EXTENSION));
        if (!isset($editorMediaTypes[$mediaExt])) {
            continue;
        }
        $mediaRel = $prefix === '' ? $mediaBase : $prefix . '/' . $mediaBase;
        $editorMediaItems[] = [
            'name' => $mediaRel,
            'url' => url('data/uploads/' . implode('/', array_map('rawurlencode', explode('/', $mediaRel)))),
            'type' => $editorMediaTypes[$mediaExt],
            'size' => (int)filesize($mediaFile),
            'sizeLabel' => $formatMediaSize((int)filesize($mediaFile)),
            'modified' => (int)filemtime($mediaFile),
        ];
    }
};
if (is_dir(DATA_DIR . '/uploads')) {
    $collectMedia(DATA_DIR . '/uploads', '');
}
usort($editorMediaItems, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);
$editorMediaItems = array_slice($editorMediaItems, 0, 200);

// Interne Link-Vorschlaege: nur veroeffentlichte Seiten, gruppiert nach Sprache.
$editorLinksByLang = [];
foreach ($tagLangs as $l) {
    $editorLinksByLang[$l] = [];
}
foreach (($pages ?? []) as $s => $pp) {
    if ($s === $currentSlug || !page_is_published($pp)) {
        continue;
    }
    $linkLang = (string)($pp['lang'] ?? $defaultLang);
    if (!isset($editorLinksByLang[$linkLang])) {
        $editorLinksByLang[$linkLang] = [];
    }
    $editorLinksByLang[$linkLang][] = [
        'title' => (string)($pp['title'] ?? $s),
        'value' => url($s),
    ];
}
foreach ($editorLinksByLang as &$editorLinkList) {
    usort($editorLinkList, static fn(array $a, array $b): int => strcasecmp($a['title'], $b['title']));
}
unset($editorLinkList);

$editorLangLabels = [];
foreach (installed_langs() as $l) {
    $editorLangLabels[$l] = lang_label($l);
}

$defaultEditorConfig = [
    'selector' => '#content',
    'baseUrl' => url('assets/tinymce'),
    'skin' => $editorDark ? 'oxide-dark' : 'oxide',
    'language' => $editorLang,
    'languageUrl' => $editorLangUrl,
    'pageLang' => (string)($page['lang'] ?? ($settings['default_lang'] ?? 'de')),
    'contentCss' => [url('assets/css/palettes.css'), url('assets/css/editor.css'), url('assets/css/fonts.css')],
    'bodyClass' => $editorBodyClass,
    'contentStyle' => $editorStyle,
    'height' => 600,
    // Sicherheits-Haertung: In 6.x sind diese Optionen standardmaessig aus.
    'sandbox_iframes' => true,
    'convert_unsafe_embeds' => true,
    'xss_sanitization' => true,
    'invalid_elements' => 'script,style,svg,math,applet,base,form,input,button,select,textarea,meta,link',
    'features' => [
        'mediaLibrary' => true,
        'internalLinks' => true,
        'typography' => true,
        'extras' => true,
        'gallery' => true,
        'notes' => true,
        'addressCloak' => true,
        'cloakEnabled' => !isset($settings['address_cloak_enabled']) || !empty($settings['address_cloak_enabled']),
    ],
    'plugins' => ['lists', 'link', 'image', 'table', 'media', 'code', 'fullscreen', 'help', 'wordcount'],
    'toolbar' => [
        'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link unlink image media table',
        'fontfamily fontsize | forecolor backcolor | removeformat | searchreplace charmap emoticons insertdatetime | code fullscreen',
    ],
    'fontFamilyFormats' => 'System=system-ui,-apple-system,Segoe UI,Roboto,sans-serif;Arial=Arial,Helvetica,sans-serif;Georgia=Georgia,serif;Verdana=Verdana,Geneva,sans-serif;Courier New=Courier New,Courier,monospace;Cinzel=Cinzel,Georgia,serif;Marcellus=Marcellus,Georgia,serif;Cormorant Garamond=Cormorant Garamond,Georgia,serif;Italiana=Italiana,Georgia,serif;Great Vibes=Great Vibes,Georgia,serif;Metal Mania=Metal Mania,Georgia,serif',
    'fontSizeFormats' => '12px 14px 16px 18px 24px 32px',
    'linkGroups' => $editorLinksByLang,
    'linkLabels' => $editorLangLabels,
    'defaultLang' => $defaultLang,
    'mediaItems' => $editorMediaItems,
    // Galerie: eigener Dialog mit Bildverkleinerung im Browser und eigenen
    // Ordnern unter data/uploads/gallery/.
    'galleryUrl' => url('admin/gallery/upload'),
    'galleryFolderCreateUrl' => url('admin/gallery/folder/create'),
    'galleryFolderDeleteUrl' => url('admin/gallery/folder/delete'),
    'galleryFolderRenameUrl' => url('admin/gallery/folder/rename'),
    'galleryCatalog' => gallery_catalog(),
    'galleryMaxWidth' => gallery_max_width(),
    'galleryMaxHeight' => gallery_max_height(),
    'galleryLabels' => [
        'title' => t('gallery_title'),
        'type' => t('gallery_upload_type'),
        'uploading' => t('gallery_uploading'),
        'upload_failed' => t('gallery_upload_failed'),
        'upload_done' => t('gallery_upload_done'),
        'insert' => t('gallery_insert'),
        'update' => t('gallery_update'),
        'image' => t('gallery_image'),
        'images' => t('gallery_images'),
        'shrunk' => t('gallery_shrunk'),
        'caption' => t('gallery_caption'),
        'move_up' => t('gallery_move_up'),
        'move_down' => t('gallery_move_down'),
        'remove' => t('gallery_remove'),
        'folder_root' => t('gallery_folder_root'),
        'folder_created' => t('gallery_folder_created'),
        'folder_delete' => t('gallery_folder_delete'),
        'folder_delete_confirm' => t('gallery_folder_delete_confirm'),
        'folder_deleted' => t('gallery_folder_deleted'),
        'folder_rename' => t('gallery_folder_rename'),
        'folder_renamed' => t('gallery_folder_renamed'),
        'folder_renamed_pages' => t('gallery_folder_renamed_pages'),
        'folder_empty' => t('gallery_folder_empty'),
        'add_all_done' => t('gallery_add_all_done'),
    ],
    'uploadUrl' => url('admin/upload') . '?ajax=1',
    'csrf' => csrf_token(),
    // Hinweis-Blöcke (Info/Tipp/Warnung) und Aufklapp-Blöcke. Reines HTML,
    // damit der Inhalt auch ohne Skript und nach einem Theme-Wechsel steht.
    'cloakLabels' => [
        'title' => t('address_cloak_title'),
        'text' => t('address_cloak_text'),
        'emailHint' => t('address_cloak_email_hint'),
        'noJs' => t('address_cloak_no_js'),
        'editTitle' => t('address_cloak_edit_title'),
        'editText' => t('address_cloak_edit_text'),
    ],
    'noteLabels' => [
        'title' => t('note_title'),
        'info' => t('note_info'),
        'tip' => t('note_tip'),
        'warning' => t('note_warning'),
        'accordion' => t('note_accordion'),
        'text' => t('note_text'),
        'summary' => t('note_summary'),
    ],
];
if (!empty($defaultEditorConfig['features']['extras'])) {
    $defaultEditorConfig['plugins'] = array_merge($defaultEditorConfig['plugins'], [
        'accordion', 'charmap', 'emoticons', 'insertdatetime', 'searchreplace',
    ]);
}
$editorConfig = apply_filters('admin_editor_config', $defaultEditorConfig, $page ?? []);
if (!is_array($editorConfig)) {
    $editorConfig = $defaultEditorConfig;
}
$editorJson = json_encode($editorConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($editorJson === false) {
    $editorJson = '{}';
}
?>
<?php
// Vorschau fuer die Google-Suche: Titel, Adresse und Beschreibung untereinander,
// wie sie in den Suchergebnissen erscheinen. Das Skript unten zieht sie beim
// Tippen live nach; die Ausgangswerte stehen schon hier, damit ohne JavaScript
// nichts leer bleibt.
$serpSiteTitle = trim((string)($settings['site_title'] ?? 'WikiWise CMS'));
if ($serpSiteTitle === '') {
    $serpSiteTitle = 'WikiWise CMS';
}
$serpPageTitle = trim((string)($page['title'] ?? ''));
$serpTitle = $serpPageTitle !== '' ? $serpSiteTitle . ' – ' . $serpPageTitle : $serpSiteTitle;
$serpUrlRaw = (is_array($page) && trim((string)($page['slug'] ?? '')) !== '')
    ? seo_canonical_url($page, $pages ?? null)
    : url('/');
$serpUrlText = trim((string)preg_replace('#^https?://#i', '', $serpUrlRaw), '/');
$serpUrlText = str_replace('/', ' › ', $serpUrlText);
$serpOwnDesc = trim((string)($page['description'] ?? ''));
$serpDesc = is_array($page) ? seo_truncate(seo_description($page, $settings), 155) : '';
$serpHomes = [];
foreach ($tagLangs as $serpLangCode) {
    $serpHomes[$serpLangCode] = (string)(home_slug_for_lang($serpLangCode, $pages ?? []) ?? '');
}
$serpHomesJson = json_encode((object)$serpHomes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($serpHomesJson === false) {
    $serpHomesJson = '{}';
}
$serpLen = static function (string $text): int {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
};
$serpInitial = function_exists('mb_substr') ? mb_substr($serpSiteTitle, 0, 1, 'UTF-8') : substr($serpSiteTitle, 0, 1);
$serpCountTemplate = t('serp_preview_counts');
$serpCounts = sprintf($serpCountTemplate, $serpLen($serpTitle), $serpLen($serpOwnDesc));
?>
<?php $systemPage = (string)($page['system'] ?? '') !== ''; ?>
<h1><?= e(!empty($page['slug']) ? t('edit_page') : t('new_page')) ?></h1>
<?php if ($systemPage): ?>
    <div class="system-page-note">
        <strong><?= e(t('page_system_title')) ?></strong>
        <p><?= e(t('page_system_contact_notice')) ?></p>
        <p><a href="<?= e(url('admin/settings#contact')) ?>"><?= e(t('page_system_to_settings')) ?></a></p>
    </div>
<?php endif; ?>
<form method="post" action="<?= e(url('admin/pages/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="original_slug" value="<?= e($page['slug'] ?? '') ?>">

    <div class="form-actions page-form-actions is-sticky" data-page-actions>
        <button type="submit" name="save_action" value="stay"><?= e(t('save')) ?></button>
        <button type="submit" name="save_action" value="close" class="btn secondary save-close"><?= e(t('save_close')) ?></button>
        <a href="<?= e(url('admin/pages')) ?>"><?= e(t('cancel')) ?></a>
        <?php if (!empty($page['slug'])): ?>
            <button type="submit" form="page-duplicate-form" class="btn secondary"><?= e(t('duplicate_page')) ?></button>
        <?php endif; ?>
        <label class="page-actions-pin" title="<?= e(t('page_actions_pin_hint')) ?>">
            <span><?= e(t('page_actions_pin')) ?></span>
            <span class="switch">
                <input type="checkbox" data-page-actions-pin checked>
                <span class="slider"></span>
            </span>
        </label>
    </div>

    <div class="form-row">
        <label><?= e(t('title')) ?>
            <input type="text" name="title" value="<?= e($page['title'] ?? '') ?>" required id="title">
        </label>

        <label><?= e(t('slug')) ?>, <?= e(t('slug_from_title')) ?>
            <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>"<?= $systemPage ? ' readonly' : '' ?>>
        </label>

        <label><?= e(t('parent_page')) ?>
            <input type="text" name="parent" value="<?= e($page['parent'] ?? '') ?>" list="parent-slugs" autocomplete="off">
            <datalist id="parent-slugs">
                <?php foreach (($pagesByLang[$parentLang] ?? []) as $item): ?>
                    <option value="<?= e($item['slug']) ?>"><?= e($item['title']) ?></option>
                <?php endforeach; ?>
            </datalist>
        </label>
    </div>

    <div class="form-row">
        <label><?= e(t('status')) ?>
            <select name="status"<?= $systemPage ? ' disabled' : '' ?>>
                <option value="draft" <?= (($page['status'] ?? '') === 'draft') ? 'selected' : '' ?>><?= e(t('draft')) ?></option>
                <option value="published" <?= (($page['status'] ?? '') === 'published') ? 'selected' : '' ?>><?= e(t('published')) ?></option>
            </select>
            <?php $statusNoteNow = page_status_note(is_array($page) ? $page : []); ?>
            <?php if ($statusNoteNow !== ''): ?>
                <span class="form-hint status-hint"><?= e($statusNoteNow) ?></span>
            <?php endif; ?>
        </label>

        <label><?= e(t('language')) ?>
            <select name="lang"<?= $systemPage ? ' disabled' : '' ?>>
                <?php
                $formLangs = available_langs();
                $curPageLang = (string)($page['lang'] ?? ($settings['default_lang'] ?? 'de'));
                if ($curPageLang !== '' && !in_array($curPageLang, $formLangs, true)) {
                    $formLangs[] = $curPageLang;
                }
                foreach ($formLangs as $l):
                ?>
                    <option value="<?= e($l) ?>" <?= ($curPageLang === $l) ? 'selected' : '' ?>><?= e(lang_label($l)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php $pageShowTitle = (string)($page['show_title'] ?? 'default'); ?>
        <label><?= e(t('page_title_visibility')) ?>
            <select name="show_title">
                <option value="default" <?= $pageShowTitle === 'default' ? 'selected' : '' ?>><?= e(t('page_title_default')) ?></option>
                <option value="show" <?= $pageShowTitle === 'show' ? 'selected' : '' ?>><?= e(t('page_title_show')) ?></option>
                <option value="hide" <?= $pageShowTitle === 'hide' ? 'selected' : '' ?>><?= e(t('page_title_hide')) ?></option>
            </select>
        </label>

        <?php foreach ($formLangs as $l): ?>
            <?php if ($l === $curPageLang) continue; ?>
            <?php $translationListId = 'translation-' . preg_replace('/[^a-z0-9_-]/i', '-', $l) . '-slugs'; ?>
            <label><?= e(t('translation')) ?> (<?= e(lang_short($l)) ?>)
                <input type="text" name="translations[<?= e($l) ?>]" value="<?= e($page['translations'][$l] ?? '') ?>" list="<?= e($translationListId) ?>" autocomplete="off"<?= $systemPage ? ' readonly' : '' ?>>
                <datalist id="<?= e($translationListId) ?>">
                    <?php foreach (($pagesByLang[$l] ?? []) as $item): ?>
                        <option value="<?= e($item['slug']) ?>"><?= e($item['title']) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </label>
        <?php endforeach; ?>
    </div>

    <div class="tag-field-row">
        <label class="tag-field-label" for="tag-input"><?= e(t('tags')) ?></label>
        <div class="tags-editor" data-tags-editor>
            <span class="tag-feld">
                <input type="text" class="tag-input" id="tag-input" name="tags" value="<?= e(implode(', ', $pageTags)) ?>" placeholder="<?= e(t('tags_placeholder')) ?>" aria-label="<?= e(t('tags')) ?>" aria-autocomplete="list" aria-expanded="false" aria-controls="tag-suggestions" autocomplete="off">
                <ul class="tag-vorschlaege" id="tag-suggestions" role="listbox" aria-label="<?= e(t('tag_suggestions')) ?>" hidden></ul>
            </span>
        </div>
        <p class="form-hint"><?= e(t('tags_input_hint')) ?></p>
    </div>

    <details class="description-field-row description-details">
        <summary id="page-description-summary">
            <span><?= e(t('page_description')) ?></span>
            <span class="preview-link-badge description-summary-badge" data-desc-summary hidden></span>
        </summary>
        <div class="description-details-body">
        <textarea name="description" id="page-description" rows="2" maxlength="300" placeholder="<?= e(t('page_description_placeholder')) ?>" aria-labelledby="page-description-summary" aria-describedby="page-description-hint"><?= e($page['description'] ?? '') ?></textarea>
        <p class="form-hint" id="page-description-hint">
            <span data-desc-count>0</span> <?= e(t('page_description_counter')) ?>
            <?= e(t('page_description_hint')) ?>
        </p>
        <div class="serp-preview-box">
            <p class="serp-preview-label"><?= e(t('serp_preview_title')) ?></p>
            <div class="serp-preview" data-serp-preview
                data-site-title="<?= e($serpSiteTitle) ?>"
                data-site-slogan="<?= e(trim((string)($settings['site_slogan'] ?? ''))) ?>"
                data-base-url="<?= e(base_url()) ?>"
                data-default-lang="<?= e($defaultLang) ?>"
                data-home-slugs="<?= e($serpHomesJson) ?>"
                data-empty-desc="<?= e(t('serp_preview_empty_desc')) ?>"
                data-count-template="<?= e($serpCountTemplate) ?>">
                <div class="serp-site">
                    <span class="serp-favicon" aria-hidden="true"><?= e($serpInitial) ?></span>
                    <span class="serp-site-text">
                        <span class="serp-site-name"><?= e($serpSiteTitle) ?></span>
                        <span class="serp-url" data-serp-url><?= e($serpUrlText) ?></span>
                    </span>
                </div>
                <div class="serp-title" data-serp-title><?= e(seo_truncate($serpTitle, 60)) ?></div>
                <div class="serp-desc<?= $serpDesc === '' ? ' is-empty' : '' ?>" data-serp-desc><?= e($serpDesc !== '' ? $serpDesc : t('serp_preview_empty_desc')) ?></div>
            </div>
            <p class="form-hint serp-preview-hint">
                <span data-serp-counts><?= e($serpCounts) ?></span> – <?= e(t('serp_preview_hint')) ?>
            </p>
        </div>
        </div>
    </details>

    <div class="page-content-head">
        <label class="page-content-field" id="content-field" for="content"><?= e(t('content')) ?></label>
        <label class="page-content-anchor" title="<?= e(t('content_anchor_jump_hint')) ?>">
            <span><?= e(t('content_anchor_jump')) ?></span>
            <span class="switch">
                <input type="checkbox" data-content-anchor checked>
                <span class="slider"></span>
            </span>
        </label>
    </div>
    <input type="hidden" name="content_anchor" data-content-anchor-value value="1">
    <textarea name="content" id="content" rows="18"><?= e(content_upload_urls_absolute((string)($page['content'] ?? ''))) ?></textarea>

    <fieldset>
        <legend><?= e(t('in_menu_show')) ?></legend>
        <div class="form-row menu-switches">
            <label class="switch-label"><?= e(t('menu_header')) ?>
                <span class="switch">
                    <input type="checkbox" name="show_in_header" value="1" <?= !empty($page['show_in_header']) ? 'checked' : '' ?><?= $systemPage ? ' disabled' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label"><?= e(t('menu_sidebar')) ?>
                <span class="switch">
                    <input type="checkbox" name="show_in_sidebar" value="1" <?= !empty($page['show_in_sidebar']) ? 'checked' : '' ?><?= $systemPage ? ' disabled' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label"><?= e(t('menu_footer')) ?>
                <span class="switch">
                    <input type="checkbox" name="show_in_footer" value="1" <?= !empty($page['show_in_footer']) ? 'checked' : '' ?><?= $systemPage ? ' disabled' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
        </div>
        <input type="hidden" name="order" value="<?= (int)($page['order'] ?? 0) ?>">
    </fieldset>

    <?php if (!$systemPage): ?>
    <fieldset class="page-theme-box">
        <legend><?= e(t('page_theme_legend')) ?></legend>
        <p class="hint"><?= sprintf(t('page_theme_hint'), e(url('admin/settings') . '#themebuilder')) ?></p>
        <?php
        $pageThemeOptions = function_exists('themebuilder_list') ? themebuilder_list() : [];
        $pageThemeCurrent = trim((string)($page['page_theme'] ?? ''));
        $standardThemeName = active_theme();
        ?>
        <div class="form-row">
            <label><?= e(t('page_theme')) ?>
                <select name="page_theme" data-page-theme-select>
                    <option value=""<?= $pageThemeCurrent === '' ? ' selected' : '' ?>><?= e(sprintf(t('page_theme_standard'), $standardThemeName)) ?></option>
                    <?php foreach ($pageThemeOptions as $tbOpt): ?>
                        <option value="<?= e($tbOpt['name']) ?>"<?= $pageThemeCurrent === $tbOpt['name'] ? ' selected' : '' ?>><?= e($tbOpt['name']) ?><?= $tbOpt['active'] ? ' (' . e(t('themebuilder_active')) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php $pageShowPager = (string)($page['show_pager'] ?? 'default'); ?>
            <label><?= e(t('pager_visibility')) ?>
                <select name="show_pager">
                    <option value="default" <?= $pageShowPager === 'default' ? 'selected' : '' ?>><?= e(t('pager_default')) ?></option>
                    <option value="show" <?= $pageShowPager === 'show' ? 'selected' : '' ?>><?= e(t('pager_show')) ?></option>
                    <option value="hide" <?= $pageShowPager === 'hide' ? 'selected' : '' ?>><?= e(t('pager_hide')) ?></option>
                </select>
            </label>
        </div>
        <?php
        $portfolioFolderCurrent = trim((string)($page['portfolio_folder'] ?? ''));
        $portfolioFolders = function_exists('gallery_list_folders') ? gallery_list_folders() : [];
        $portfolioIsActive = ($pageThemeCurrent === 'portfolio') || ($pageThemeCurrent === '' && function_exists('active_theme') && active_theme() === 'portfolio');
        ?>
        <div class="form-row" data-portfolio-folder-row<?= $portfolioIsActive ? '' : ' hidden' ?>>
            <label><?= e(t('portfolio_folder_label')) ?>
                <select name="portfolio_folder">
                    <option value=""<?= $portfolioFolderCurrent === '' ? ' selected' : '' ?>><?= e(t('portfolio_folder_none')) ?></option>
                    <?php foreach ($portfolioFolders as $pfFolder): ?>
                        <?php if ((string)($pfFolder['name'] ?? '') === '') { continue; } ?>
                        <option value="<?= e((string)$pfFolder['name']) ?>"<?= $portfolioFolderCurrent === (string)$pfFolder['name'] ? ' selected' : '' ?>><?= e((string)$pfFolder['name']) ?> (<?= e((string)($pfFolder['count'] ?? 0)) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <p class="hint" data-portfolio-folder-intro<?= $portfolioIsActive ? '' : ' hidden' ?>><?= sprintf(t('portfolio_folder_intro'), e(url('admin/files?tab=gallery'))) ?></p>
        <p class="hint" data-portfolio-folder-hint<?= $portfolioIsActive ? '' : ' hidden' ?>><?= sprintf(t('portfolio_folder_hint'), e(url('admin/files?tab=gallery'))) ?></p>
        <script>
        (function () {
            var sel = document.querySelector('[data-page-theme-select]');
            var row = document.querySelector('[data-portfolio-folder-row]');
            var intro = document.querySelector('[data-portfolio-folder-intro]');
            var hint = document.querySelector('[data-portfolio-folder-hint]');
            var standardTheme = <?= json_encode(function_exists('active_theme') ? active_theme() : 'default') ?>;
            function update() {
                var val = sel ? sel.value : '';
                var effective = val !== '' ? val : standardTheme;
                var show = effective === 'portfolio';
                [row, intro, hint].forEach(function (el) {
                    if (!el) return;
                    el.hidden = !show;
                    el.style.display = show ? '' : 'none';
                });
            }
            if (sel) { sel.addEventListener('change', update); update(); }
        })();
        </script>
    </fieldset>
    <?php endif; ?>

    <?php if (!$systemPage): ?>
    <?php
    // Zeitplan: beide Felder sind optional. Angezeigt wird, was gerade gilt –
    // auch wenn der Status-Schalter etwas anderes sagt ("Entwurf", aber der
    // Stichtag liegt in der Zukunft).
    $scheduleState = page_schedule_state(is_array($page) ? $page : []);
    ?>
    <fieldset class="publish-schedule">
        <legend><?= e(t('schedule_title')) ?></legend>
        <p class="hint"><?= e(t('schedule_hint')) ?></p>
        <div class="form-row">
            <label><?= e(t('schedule_publish')) ?>
                <input type="datetime-local" name="publish_at" value="<?= e(page_schedule_value($page['publish_at'] ?? '')) ?>">
            </label>
            <label><?= e(t('schedule_draft')) ?>
                <input type="datetime-local" name="draft_at" value="<?= e(page_schedule_value($page['draft_at'] ?? '')) ?>">
            </label>
        </div>
        <?php if ($scheduleState['pending']): ?>
            <p class="schedule-state is-pending"><?= e(page_status_note(is_array($page) ? $page : [])) ?></p>
        <?php elseif ($scheduleState['expired']): ?>
            <p class="schedule-state is-expired"><?= e(page_status_note(is_array($page) ? $page : [])) ?></p>
        <?php else: ?>
            <p class="schedule-state"><?= e(t('schedule_none')) ?></p>
        <?php endif; ?>
        <?php // Welche Uhr gilt? PHP nutzt die Zeitzone des Servers – die kann
              // von der eigenen Uhr abweichen. Darum steht sie hier daneben. ?>
        <p class="form-hint schedule-clock"><?= e(sprintf(
            t('schedule_clock'),
            (new DateTimeImmutable('now'))->format('d.m.Y, H:i'),
            date_default_timezone_get()
        )) ?></p>
        <p class="form-hint"><?= e(t('schedule_clear_hint')) ?></p>
    </fieldset>
    <?php endif; ?>

    <div class="page-note-row">
        <label for="page-note"><?= e(t('page_note')) ?>
            <textarea name="note" id="page-note" rows="2" maxlength="1000" placeholder="<?= e(t('page_note_placeholder')) ?>" aria-describedby="page-note-hint"><?= e((string)($page['note'] ?? '')) ?></textarea>
        </label>
        <p class="form-hint" id="page-note-hint"><?= e(t('page_note_hint')) ?></p>
    </div>

    <?php if (!$systemPage): ?>
    <?php $hasSlug = !empty($page['slug']); ?>
    <div class="preview-link-box">
        <div class="preview-link-head">
            <strong><?= e(t('preview_link_title')) ?></strong>
            <?php if (($page['status'] ?? 'draft') !== 'published'): ?>
                <span class="preview-link-badge"><?= e(t('draft')) ?></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($previewLink)): ?>
            <p class="form-hint"><?= e(t('preview_link_hint')) ?></p>
            <div class="preview-link-row">
                <input type="text" class="preview-link-input" value="<?= e($previewLink) ?>" readonly aria-label="<?= e(t('preview_link_title')) ?>" data-preview-link>
                <button type="button" class="btn secondary" data-copy-preview><?= e(t('preview_copy')) ?></button>
                <a class="btn secondary preview-open" href="<?= e($previewLink) ?>" target="_blank" rel="noopener"><?= e(t('preview_open')) ?></a>
            </div>
            <div class="preview-link-actions">
                <button type="submit" class="btn-link" form="page-preview-form" name="action" value="rotate"><?= e(t('preview_rotate')) ?></button>
                <button type="submit" class="btn-link danger" form="page-preview-form" name="action" value="remove"><?= e(t('preview_remove')) ?></button>
            </div>
        <?php elseif ($hasSlug): ?>
            <p class="form-hint"><?= e(t('preview_link_empty')) ?></p>
            <div class="preview-link-actions">
                <button type="submit" class="btn secondary" form="page-preview-form" name="action" value="create"><?= e(t('preview_create')) ?></button>
            </div>
        <?php else: ?>
            <p class="form-hint"><?= e(t('preview_link_new_page')) ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($page['slug'])): ?>
    <div class="preview-link-box revisions-box">
        <div class="preview-link-head">
            <strong><?= e(t('revisions')) ?></strong>
            <span class="preview-link-badge"><?= (int)($revisionsCount ?? 0) ?></span>
        </div>
        <p class="form-hint"><?= e(sprintf(t('revisions_saved_count'), (int)($revisionsCount ?? 0))) ?> – <?= e(t('revisions_box_hint')) ?></p>
        <div class="preview-link-actions">
            <a class="btn secondary revisions-open" href="<?= e(url('admin/pages/revisions?slug=' . urlencode((string)$page['slug']))) ?>"><?= e(t('revisions_open')) ?></a>
        </div>
    </div>
    <?php endif; ?>
</form>

<script>
(function () {
    var bar = document.querySelector('[data-page-actions]');
    var pin = document.querySelector('[data-page-actions-pin]');
    if (!bar || !pin) return;
    var storageKey = 'ww_page_actions_sticky';
    function apply(sticky) {
        bar.classList.toggle('is-sticky', sticky);
        pin.checked = sticky;
    }
    var initial = true;
    try {
        var saved = window.localStorage.getItem(storageKey);
        if (saved === '0') initial = false;
        else if (saved === '1') initial = true;
    } catch (e) {}
    apply(initial);
    pin.addEventListener('change', function () {
        apply(pin.checked);
        try { window.localStorage.setItem(storageKey, pin.checked ? '1' : '0'); } catch (e) {}
    });
})();
</script>
<?php if (!empty($page['slug'])): ?>
    <form id="page-duplicate-form" method="post" action="<?= e(url('admin/pages/duplicate')) ?>" onsubmit="return confirm(<?= e(json_encode(t('page_duplicate_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
        <?= csrf_field() ?>
        <input type="hidden" name="slug" value="<?= e($page['slug']) ?>">
    </form>
<?php endif; ?>
<?php if (!empty($page['slug']) && !$systemPage): ?>
    <?php // Eigene Form fuer den Vorschau-Link: Sie liegt ausserhalb des grossen
          // Formulars, die Knoepfe darin haengen per form="..." hieran. ?>
    <form id="page-preview-form" method="post" action="<?= e(url('admin/pages/preview')) ?>" onsubmit="return !event.submitter || event.submitter.value !== 'remove' || confirm(<?= e(json_encode(t('preview_remove_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
        <?= csrf_field() ?>
        <input type="hidden" name="slug" value="<?= e($page['slug']) ?>">
    </form>
<?php endif; ?>

<script>
// Slug-Vorschlaege im Parent-Feld folgen der gewaehlten Seitensprache.
(function () {
    var select = document.querySelector('form select[name="lang"]');
    var list = document.getElementById('parent-slugs');
    if (!select || !list) return;
    var byLang = <?= $pagesJson ?>;
    function fill() {
        list.innerHTML = '';
        (byLang[select.value] || []).forEach(function (item) {
            var option = document.createElement('option');
            option.value = item.slug;
            option.textContent = item.title;
            list.appendChild(option);
        });
    }
    select.addEventListener('change', fill);
    fill();
})();
</script>

<?php require ROOT . '/' . theme_path('admin', 'editor_media_picker'); ?>
<?php require ROOT . '/' . theme_path('admin', 'editor_gallery'); ?>
<script>
// Vorschau-Link kopieren. clipboard.writeText() gibt es nur im sicheren
// Kontext (https oder localhost); sonst wird der Text markiert, damit er mit
// Strg+C kopiert werden kann.
(function () {
    var btn = document.querySelector('[data-copy-preview]');
    if (!btn) return;
    var input = document.querySelector('[data-preview-link]');
    if (!input) return;
    var label = btn.textContent;
    var done = <?= json_encode(t('preview_copied'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    btn.addEventListener('click', function () {
        function mark() {
            input.focus();
            input.select();
            btn.textContent = done;
            setTimeout(function () { btn.textContent = label; }, 1600);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(mark, mark);
        } else {
            mark();
        }
    });
})();
</script>
<script src="<?= e(url('assets/tinymce/tinymce.min.js')) ?>"></script>
<script>window.WW_EDITOR_CONFIG = <?= $editorJson ?>;</script>
<script src="<?= e(url('assets/js/gallery-editor.js')) ?>"></script>
<script src="<?= e(url('assets/js/admin-editor.js')) ?>"></script>
<script>
// Schalter neben "Inhalt": Soll "Speichern & bleiben" wieder zum Editor
// springen (Anker #content-field) oder oben landen? Die Wahl merkt sich der
// Browser (localStorage); ein verstecktes Feld schickt sie beim Speichern
// mit, damit der Redirect im Server den Anker nur bei "an" anhaengt.
(function () {
    var box = document.querySelector('[data-content-anchor]');
    var hidden = document.querySelector('[data-content-anchor-value]');
    if (!box || !hidden) return;
    function apply(on) {
        box.checked = on;
        hidden.value = on ? '1' : '0';
    }
    var enabled = true;
    try { enabled = window.localStorage.getItem('ww_content_anchor') !== '0'; } catch (e) {}
    apply(enabled);
    box.addEventListener('change', function () {
        apply(box.checked);
        try { window.localStorage.setItem('ww_content_anchor', box.checked ? '1' : '0'); } catch (e) {}
    });
})();
</script>
<script>
// Anker am Feld "Inhalt" nach dem Speichern ("Speichern & bleiben" schickt
// #content-field mit): Erst zieht TinyMCE die Textarea auf die gemerkte
// Hoehe und verschiebt alles darunter; der native Hash-Sprung von vorhin
// sitzt dann nicht mehr. Diese kleine Nachkorrektur setzt das Label erneut
// oben an - mit Abstand unter der fixierten Aktionsleiste, falls sie klebt.
(function () {
    if (window.location.hash !== '#content-field' && window.location.hash !== '#content') return;
    var anchorEnabled = true;
    try { anchorEnabled = window.localStorage.getItem('ww_content_anchor') !== '0'; } catch (e) {}
    if (!anchorEnabled) return;
    var label = document.getElementById('content-field');
    if (!label) return;
    function scrollToAnchor() {
        var bar = document.querySelector('[data-page-actions]');
        var offset = 12;
        if (bar && bar.classList.contains('is-sticky')) {
            offset = Math.round(bar.getBoundingClientRect().bottom) + 12;
            if (offset < 12) offset = 12;
        }
        var target = window.scrollY + label.getBoundingClientRect().top - offset;
        window.scrollTo(0, Math.max(0, target));
    }
    function schedule() {
        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(function () { window.requestAnimationFrame(scrollToAnchor); });
        } else {
            scrollToAnchor();
        }
    }
    window.addEventListener('load', schedule);
    if (document.readyState === 'complete') schedule();
    [300, 1000, 2000].forEach(function (ms) { window.setTimeout(schedule, ms); });
    if (window.tinymce && typeof window.tinymce.on === 'function') {
        window.tinymce.on('AddEditor', function (event) {
            if (event && event.editor) { event.editor.on('init', schedule); }
        });
    }
})();
</script>
<script>
// Schlagwort-Feld: Die vorhandenen Schlagworte aus dem kommagetrennten Feld
// werden zu Pillen. Das Feld selbst bleibt das Eingabefeld fuer neue; beim
// Absenden wird der Pillen-Stand wieder hineingeschrieben. Ohne JavaScript
// bleibt es ein normales, kommagetrenntes Textfeld.
(function () {
    var editor = document.querySelector('[data-tags-editor]');
    if (!editor) return;
    var input = editor.querySelector('.tag-input');
    var field = editor.querySelector('.tag-feld');
    var list = editor.querySelector('.tag-vorschlaege');
    if (!input || !field || !list) return;

    var tagsByLang = <?= $tagJson ?>;
    var langSelect = input.form ? input.form.querySelector('select[name="lang"]') : null;
    var allTags = (tagsByLang[langSelect ? langSelect.value : <?= json_encode($tagLang) ?>] || []).slice();
    var removeLabel = <?= $tagRemoveJson ?>;
    var active = -1;
    var currentSuggestions = [];

    function lower(s) { return String(s).toLocaleLowerCase('de'); }
    function pillTags() {
        return Array.prototype.slice.call(editor.querySelectorAll('.tag-pill')).map(function (p) {
            return p.getAttribute('data-tag') || '';
        });
    }
    function same(a, b) { return lower(a) === lower(b); }

    function makePill(tag) {
        var pill = document.createElement('span');
        pill.className = 'tag-pill';
        pill.setAttribute('data-tag', tag);
        var text = document.createElement('span');
        text.className = 'tag-pill-text';
        text.textContent = tag;
        var x = document.createElement('button');
        x.type = 'button';
        x.className = 'tag-pill-x';
        x.title = removeLabel;
        x.setAttribute('aria-label', removeLabel);
        x.textContent = '×';
        pill.appendChild(text);
        pill.appendChild(x);
        editor.insertBefore(pill, field);
    }

    function add(raw, silent) {
        String(raw == null ? '' : raw).split(',').forEach(function (part) {
            var tag = part.replace(/[\u0000-\u001F\u007F]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 50).trim();
            if (!tag) return;
            if (pillTags().some(function (t) { return same(t, tag); })) return;
            makePill(tag);
        });
        if (!silent) {
            input.value = '';
            close();
        }
    }

    function remove(pill) {
        if (pill && pill.parentNode) pill.parentNode.removeChild(pill);
        if (document.activeElement === input) {
            render();
            show();
        } else {
            close();
        }
    }

    function render() {
        var q = lower(input.value.trim());
        var used = pillTags();
        currentSuggestions = allTags.filter(function (tag) {
            if (used.some(function (t) { return same(t, tag); })) return false;
            return !q || lower(tag).indexOf(q) >= 0;
        });
        list.innerHTML = '';
        currentSuggestions.forEach(function (tag, i) {
            var li = document.createElement('li');
            li.className = 'tag-vorschlag' + (i === active ? ' tag-vorschlag-aktiv' : '');
            li.id = 'tag-option-' + i;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', i === active ? 'true' : 'false');
            li.textContent = tag;
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                add(tag);
                input.focus();
            });
            list.appendChild(li);
        });
        if (active >= 0) {
            input.setAttribute('aria-activedescendant', 'tag-option-' + active);
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function show() {
        var has = currentSuggestions.length > 0;
        list.hidden = !has;
        input.setAttribute('aria-expanded', has ? 'true' : 'false');
    }

    function close() {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    }

    function open() {
        render();
        show();
    }

    // Sprache im Formular gewechselt: Vorschlaege kommen sofort aus der
    // Zielsprache. Bereits gesetzte Pillen bleiben unangetastet.
    if (langSelect) {
        langSelect.addEventListener('change', function () {
            allTags = (tagsByLang[langSelect.value] || []).slice();
            active = -1;
            render();
            if (document.activeElement === input || !list.hidden) {
                show();
            } else {
                close();
            }
        });
    }

    input.addEventListener('focus', open);
    input.addEventListener('input', function () {
        active = -1;
        render();
        show();
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (active >= 0 && currentSuggestions[active]) {
                add(currentSuggestions[active]);
                input.focus();
            } else {
                add(input.value);
            }
        } else if (e.key === ',' || e.key === ';') {
            e.preventDefault();
            add(input.value);
        } else if (e.key === 'ArrowDown') {
            if (list.hidden) { render(); show(); }
            if (!currentSuggestions.length) return;
            e.preventDefault();
            active = Math.min(active + 1, currentSuggestions.length - 1);
            render();
            show();
        } else if (e.key === 'ArrowUp') {
            if (list.hidden) { render(); show(); }
            if (!currentSuggestions.length) return;
            e.preventDefault();
            active = Math.max(active - 1, 0);
            render();
            show();
        } else if (e.key === 'Escape') {
            close();
        }
    });
    input.addEventListener('blur', function () {
        // Kurz warten, damit ein Klick auf einen Vorschlag noch ankommt.
        window.setTimeout(function () {
            if (document.activeElement === input) return;
            close();
            if (input.value.trim() !== '') add(input.value);
        }, 120);
    });

    editor.addEventListener('click', function (e) {
        var x = e.target.closest ? e.target.closest('.tag-pill-x') : null;
        if (!x) return;
        e.preventDefault();
        remove(x.closest('.tag-pill'));
    });

    var form = input.form;
    if (form) {
        form.addEventListener('submit', function () {
            if (input.value.trim() !== '') add(input.value, true);
            input.value = pillTags().join(', ');
        });
    }

    // Vorhandene Schlagworte in Pillen umwandeln; danach ist das Feld leer
    // und nimmt das naechste Schlagwort auf.
    if (input.value.trim() !== '') add(input.value, true);
    input.value = '';
    close();
})();
</script>
<script>
// Zeichenzaehler an der Beschreibung: So sieht man beim Schreiben, ob die
// Zeile bei Google noch vollstaendig erscheint (rund 155 Zeichen).
(function () {
    var field = document.getElementById('page-description');
    var counter = document.querySelector('[data-desc-count]');
    var badge = document.querySelector('[data-desc-summary]');
    if (!field || !counter) return;
    var update = function () {
        var len = field.value.trim().length;
        counter.textContent = String(len);
        if (badge) {
            badge.textContent = String(len);
            badge.hidden = len === 0;
        }
    };
    field.addEventListener('input', update);
    update();
})();
</script>
<script>
// Vorschau fuer die Google-Suche: Titel, Adresse und Beschreibung live
// nachziehen, waehrend Titel, Slug, Sprache, Beschreibung oder Inhalt
// geaendert werden. Ohne eigene Beschreibung wird der Textanfang genommen,
// ohne Text der Slogan – genau wie in head_meta.php.
(function () {
    var box = document.querySelector('[data-serp-preview]');
    if (!box) return;
    var form = box.form || document;
    var titleInput = document.getElementById('title');
    var slugInput = form.querySelector('input[name="slug"]');
    var langSelect = form.querySelector('select[name="lang"]');
    var descInput = document.getElementById('page-description');
    var contentArea = document.getElementById('content');
    var urlEl = box.querySelector('[data-serp-url]');
    var titleEl = box.querySelector('[data-serp-title]');
    var descEl = box.querySelector('[data-serp-desc]');
    var countsEl = document.querySelector('[data-serp-counts]');
    if (!urlEl || !titleEl || !descEl) return;

    var siteTitle = box.getAttribute('data-site-title') || '';
    var slogan = box.getAttribute('data-site-slogan') || '';
    var baseUrl = (box.getAttribute('data-base-url') || '').replace(/^https?:\/\//i, '').replace(/\/+$/, '');
    var defaultLang = box.getAttribute('data-default-lang') || '';
    var emptyDesc = box.getAttribute('data-empty-desc') || '';
    var countTemplate = box.getAttribute('data-count-template') || '%s/%s';
    var homes = {};
    try { homes = JSON.parse(box.getAttribute('data-home-slugs') || '{}') || {}; } catch (e) {}

    function truncate(text, limit) {
        text = String(text || '').replace(/\s+/g, ' ').trim();
        if (text.length <= limit) return text;
        var cut = text.slice(0, limit);
        var space = cut.lastIndexOf(' ');
        if (space > limit * 0.6) cut = cut.slice(0, space);
        return cut.replace(/[\s.,;:!?–-]+$/, '') + ' …';
    }

    function plainFromHtml(html) {
        var holder = document.createElement('div');
        holder.innerHTML = html || '';
        return (holder.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function contentText() {
        if (window.tinymce) {
            var ed = tinymce.get('content');
            if (ed && !ed.removed) {
                try { return plainFromHtml(ed.getContent() || ''); } catch (e) {}
            }
        }
        return contentArea ? plainFromHtml(contentArea.value || '') : '';
    }

    function update() {
        var pageTitle = titleInput ? titleInput.value.trim() : '';
        var fullTitle = pageTitle ? siteTitle + ' – ' + pageTitle : siteTitle;
        titleEl.textContent = truncate(fullTitle, 60);

        var lang = langSelect ? langSelect.value : defaultLang;
        var slug = slugInput ? slugInput.value.trim() : '';
        var path = '';
        if (slug !== '' && !(lang === defaultLang && slug === (homes[lang] || ''))) {
            path = '/' + slug;
        }
        var parts = (baseUrl + path).split('/').filter(function (part) { return part !== ''; });
        urlEl.textContent = parts.join(' › ');

        var own = descInput ? descInput.value.trim() : '';
        var source = own;
        if (!source) {
            source = contentText() || slogan;
        }
        var previewDesc = source ? truncate(source, 155) : '';
        if (previewDesc) {
            descEl.textContent = previewDesc;
            descEl.classList.remove('is-empty');
        } else {
            descEl.textContent = emptyDesc;
            descEl.classList.add('is-empty');
        }

        if (countsEl) {
            countsEl.textContent = countTemplate
                .replace('%s', String(fullTitle.length))
                .replace('%s', String(own.length));
        }
    }

    [titleInput, slugInput, langSelect, descInput, contentArea].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });

    function bindEditor(ed) {
        if (!ed) return;
        ed.on('input keyup change undo redo ExecCommand SetContent', update);
    }
    if (window.tinymce) {
        var current = tinymce.get('content');
        if (current) {
            bindEditor(current);
        } else if (typeof tinymce.on === 'function') {
            tinymce.on('AddEditor', function (event) {
                if (event.editor && event.editor.id === 'content') bindEditor(event.editor);
            });
        }
    }

    update();
})();
</script>
