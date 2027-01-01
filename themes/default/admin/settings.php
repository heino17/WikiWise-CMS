<?php
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$customForJs = ['light' => [], 'dark' => []];
$allPages = read_pages();
$sidebarEnabled = !empty($settings['sidebar_enabled']);
$sidebarAutoOpen = !empty($settings['sidebar_auto_open']);
$navToolsAutoOpen = !isset($settings['nav_tools_auto_open']) || !empty($settings['nav_tools_auto_open']);
$toTopEnabled = !isset($settings['to_top_enabled']) || !empty($settings['to_top_enabled']);
$sidebarMenuCount = 0;
foreach ($allPages as $p) {
    if (page_is_published($p) && !empty($p['show_in_sidebar'])) {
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
    $shadowOpacity = max(0, min(100, (int)($settings[$group]['header_shadow_opacity'] ?? 0)));
    if ($shadowOpacity > 0) {
        $shadowColor = strtolower(trim((string)($settings[$group]['header_shadow_color'] ?? '#000000')));
        if (!preg_match('/^#[0-9a-f]{6}$/', $shadowColor)) {
            $shadowColor = '#000000';
        }
        $customForJs[$mode]['header_shadow_color'] = $shadowColor;
        $customForJs[$mode]['header_shadow_blur'] = max(0, min(80, (int)($settings[$group]['header_shadow_blur'] ?? 16)));
        $customForJs[$mode]['header_shadow_spread'] = max(-40, min(80, (int)($settings[$group]['header_shadow_spread'] ?? 0)));
        $customForJs[$mode]['header_shadow_opacity'] = $shadowOpacity;
        if (!empty($settings[$group]['header_shadow_inset'])) {
            $customForJs[$mode]['header_shadow_inset'] = '1';
        } elseif (!empty($settings[$group]['header_shadow_bottom'])) {
            $customForJs[$mode]['header_shadow_bottom'] = '1';
        }
    }
    $fontVal = strtolower(trim((string)($settings[$group]['header_font_family'] ?? '')));
    if (header_font_family_css($fontVal) !== '') {
        $customForJs[$mode]['header_font_family'] = $fontVal;
    }
    if (header_font_size_css($settings[$group]['header_font_size'] ?? 100, $fontVal) !== '') {
        $customForJs[$mode]['header_font_size'] = max(80, min(150, (int)($settings[$group]['header_font_size'] ?? 100)));
    }
    if (header_letter_spacing_css($settings[$group]['header_letter_spacing'] ?? 0) !== '') {
        $customForJs[$mode]['header_letter_spacing'] = max(-5, min(30, (int)($settings[$group]['header_letter_spacing'] ?? 0)));
    }
}
?>
<h1><?= e(t('settings')) ?></h1>
<div class="form-actions page-form-actions is-sticky" data-page-actions data-actions-storage="ww_settings_actions_sticky">
        <button type="submit" form="ww-settings-form"><?= e(t('save')) ?></button>
        <label class="page-actions-pin" title="<?= e(t('page_actions_pin_hint')) ?>">
            <span><?= e(t('page_actions_pin')) ?></span>
            <span class="switch">
                <input type="checkbox" data-page-actions-pin checked>
                <span class="slider"></span>
            </span>
        </label>
    </div>

<form method="post" id="ww-settings-form" action="<?= e(url('admin/settings/save')) ?>">
    <?= csrf_field() ?>

    <div class="settings-tabs" role="tablist" aria-label="<?= e(t('settings')) ?>">
        <button type="button" role="tab" class="settings-tab is-active" id="tab-general" aria-controls="panel-general" aria-selected="true" data-settings-tab="general"><?= e(t('settings_tab_general')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-appearance" aria-controls="panel-appearance" aria-selected="false" data-settings-tab="appearance"><?= e(t('settings_tab_appearance')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-colors" aria-controls="panel-colors" aria-selected="false" data-settings-tab="colors"><?= e(t('settings_tab_colors')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-languages" aria-controls="panel-languages" aria-selected="false" data-settings-tab="languages"><?= e(t('settings_tab_languages')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-contact" aria-controls="panel-contact" aria-selected="false" data-settings-tab="contact"><?= e(t('settings_tab_contact')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-extras" aria-controls="panel-extras" aria-selected="false" data-settings-tab="extras"><?= e(t('settings_tab_extras')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-plugins" aria-controls="panel-plugins" aria-selected="false" data-settings-tab="plugins"><?= e(t('settings_tab_plugins')) ?></button>
        <button type="button" role="tab" class="settings-tab" id="tab-themebuilder" aria-controls="panel-themebuilder" aria-selected="false" data-settings-tab="themebuilder"><?= e(t('settings_tab_themebuilder')) ?></button>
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

        <?php
        $siteLogoEnabled = !empty($settings['site_logo_enabled']);
        $siteLogoFile = trim((string)($settings['site_logo'] ?? ''));
        $siteLogoPos = ((string)($settings['site_logo_position'] ?? 'left') === 'right') ? 'right' : 'left';
        $siteLogoMaxHeight = max(20, min(120, (int)($settings['site_logo_max_height'] ?? 40)));
        ?>
        <fieldset class="settings-logo-box">
            <legend><?= e(t('site_logo_section')) ?></legend>
            <div class="settings-row settings-logo-controls">
                <label class="switch-label settings-logo-toggle">
                    <span><?= e(t('site_logo_enabled')) ?></span>
                    <span class="switch">
                        <input type="checkbox" name="site_logo_enabled" id="site_logo_enabled" value="1" <?= $siteLogoEnabled ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="settings-logo-position"><?= e(t('site_logo_position')) ?>
                    <select name="site_logo_position" id="site_logo_position">
                        <option value="left" <?= $siteLogoPos === 'left' ? 'selected' : '' ?>><?= e(t('site_logo_left')) ?></option>
                        <option value="right" <?= $siteLogoPos === 'right' ? 'selected' : '' ?>><?= e(t('site_logo_right')) ?></option>
                    </select>
                </label>
                <label class="settings-logo-height"><?= e(t('site_logo_max_height')) ?>
                    <input type="number" name="site_logo_max_height" id="site_logo_max_height" min="20" max="120" step="2" inputmode="numeric" value="<?= $siteLogoMaxHeight ?>">
                </label>
            </div>
            <div class="bg-row settings-logo-file-row">
                <label class="bg-name"><?= e(t('site_logo_file')) ?>
                    <input type="text" name="site_logo" id="site_logo" value="<?= e($siteLogoFile) ?>" placeholder="<?= e(t('site_logo_placeholder')) ?>">
                </label>
                <div class="bg-upload-row">
                    <input type="file" class="bg-file" data-target="site_logo" accept="image/*">
                    <?php if ($siteLogoFile !== ''): ?>
                        <img class="bg-preview logo-preview" data-target="site_logo" src="<?= e(url('data/uploads/' . $siteLogoFile)) ?>" alt="">
                    <?php else: ?>
                        <img class="bg-preview logo-preview" data-target="site_logo" src="" alt="" style="display:none">
                    <?php endif; ?>
                    <button type="button" class="btn-secondary logo-clear-btn" data-logo-clear<?= $siteLogoFile === '' ? ' hidden' : '' ?>><?= e(t('site_logo_remove')) ?></button>
                </div>
            </div>
            <p class="hint"><?= e(t('site_logo_hint')) ?></p>
        </fieldset>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-appearance" aria-labelledby="tab-appearance" data-settings-panel="appearance" hidden>
        <?php
        $navModeToggle = !isset($settings['nav_mode_toggle']) || !empty($settings['nav_mode_toggle']);
        $navPaletteToggle = !isset($settings['nav_palette_toggle']) || !empty($settings['nav_palette_toggle']);
        $riverEnabled = !isset($settings['river_enabled']) || !empty($settings['river_enabled']);
        $tagsEnabled = !isset($settings['tags_enabled']) || !empty($settings['tags_enabled']);
        $feedButton = !isset($settings['feed_button']) || !empty($settings['feed_button']);
        ?>
        <div class="settings-appearance-grid">
            <fieldset class="settings-card">
                <legend><?= e(t('appearance_layout_legend')) ?></legend>
                <?php
                $pageWidthValue = max(320, min(2400, (int)($settings['page_width'] ?? 1169)));
                $siteWidthValue = max($pageWidthValue, max(320, min(3000, (int)($settings['site_width'] ?? 1500))));
                ?>
                <label class="settings-card-field" title="<?= e(t('site_width_hint')) ?>"><?= e(t('site_width')) ?>
                    <input type="number" name="site_width" min="<?= $pageWidthValue ?>" max="3000" step="1" inputmode="numeric" value="<?= $siteWidthValue ?>">
                </label>
                <div class="settings-card-fields">
                    <label title="<?= e(t('sidebar_width_hint')) ?>"><?= e(t('sidebar_width')) ?>
                        <input type="number" name="sidebar_width" min="160" max="480" step="10" inputmode="numeric" value="<?= (int)($settings['sidebar_width'] ?? 250) ?>">
                    </label>
                    <label title="<?= e(t('page_width_hint')) ?>"><?= e(t('page_width')) ?>
                        <input type="number" name="page_width" min="320" max="2400" step="1" inputmode="numeric" value="<?= $pageWidthValue ?>">
                    </label>
                </div>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('sticky_header')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="sticky_header" value="1" <?= !empty($settings['sticky_header']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('show_page_title')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="show_page_title" value="1" <?= !isset($settings['show_page_title']) || !empty($settings['show_page_title']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('sidebar_enabled')) ?></span>
                        <span class="hint"><?= e(sprintf(t('sidebar_menu_count'), $sidebarMenuCount)) ?> <?= e(t('sidebar_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="sidebar_enabled" id="sidebar_enabled" value="1" <?= $sidebarEnabled ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row<?= !$sidebarEnabled ? ' is-disabled' : '' ?>" id="sidebar_auto_label">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('sidebar_auto_open')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="sidebar_auto_open" id="sidebar_auto_open" value="1" <?= $sidebarAutoOpen ? 'checked' : '' ?><?= !$sidebarEnabled ? ' disabled' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('address_cloak_enabled')) ?></span>
                        <span class="hint"><?= e(t('address_cloak_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="address_cloak_enabled" id="address_cloak_enabled" value="1" <?= !isset($settings['address_cloak_enabled']) || !empty($settings['address_cloak_enabled']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('lightbox_loose_images')) ?></span>
                        <span class="hint"><?= e(t('lightbox_loose_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="lightbox_loose_images" id="lightbox_loose_images" value="1" <?= !isset($settings['lightbox_loose_images']) || !empty($settings['lightbox_loose_images']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <div class="settings-card-fields">
                    <label title="<?= e(t('page_fade_hint')) ?>"><?= e(t('page_fade_ms')) ?> (ms)
                        <input type="number" name="page_fade_ms" min="0" max="2000" step="50" inputmode="numeric" value="<?= (int)($settings['page_fade_ms'] ?? 500) ?>">
                    </label>
                    <label title="<?= e(t('page_fade_delay_hint')) ?>"><?= e(t('page_fade_delay_ms')) ?> (ms)
                        <input type="number" name="page_fade_delay_ms" min="0" max="1000" step="50" inputmode="numeric" value="<?= (int)($settings['page_fade_delay_ms'] ?? 0) ?>">
                    </label>
                </div>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('to_top_enabled')) ?></span>
                        <span class="hint"><?= e(t('to_top_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="to_top_enabled" id="to_top_enabled" value="1" <?= $toTopEnabled ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <div class="settings-card-select">
                    <span class="hint"><?= e(sprintf(t('settings_theme_hint'), $settings['theme'] ?? 'default')) ?> <a href="<?= e(url('admin/settings') . '#themebuilder') ?>"><?= e(t('settings_tab_themebuilder')) ?> →</a></span>
                </div>
            </fieldset>

            <fieldset class="settings-card">
                <legend><?= e(t('nav_tools_legend')) ?></legend>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('nav_tools_auto_open')) ?></span>
                        <span class="hint"><?= e(t('nav_tools_auto_open_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="nav_tools_auto_open" id="nav_tools_auto_open" value="1" <?= $navToolsAutoOpen ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('search_enabled')) ?></span>
                        <span class="hint"><?= e(t('search_enabled_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="search_enabled" id="search_enabled" value="1" <?= !empty($settings['search_enabled']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('nav_mode_toggle')) ?></span>
                        <span class="hint"><?= e(t('nav_mode_toggle_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="nav_mode_toggle" id="nav_mode_toggle" value="1" <?= $navModeToggle ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('nav_palette_toggle')) ?></span>
                        <span class="hint"><?= e(t('nav_palette_toggle_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="nav_palette_toggle" id="nav_palette_toggle" value="1" <?= $navPaletteToggle ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('river_enabled')) ?></span>
                        <span class="hint"><?= e(t('river_enabled_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="river_enabled" id="river_enabled" value="1" <?= $riverEnabled ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row<?= !$riverEnabled ? ' is-disabled' : '' ?>">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('tags_enabled')) ?></span>
                        <span class="hint"><?= e(t('tags_enabled_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="tags_enabled" id="tags_enabled" value="1" <?= $tagsEnabled ? 'checked' : '' ?><?= !$riverEnabled ? ' disabled' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('feed_button')) ?></span>
                        <span class="hint"><?= e(t('feed_button_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="feed_button" id="feed_button" value="1" <?= $feedButton ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
            </fieldset>
        </div>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-colors" aria-labelledby="tab-colors" data-settings-panel="colors" hidden>
    <div class="settings-row settings-row-palette">
        <label class="settings-palette" title="<?= e(t('palette_field_hint')) ?>"><?= e(t('palette')) ?>
            <select name="palette">
                <?php foreach (available_palettes() as $id => $label): ?>
                    <option value="<?= e($id) ?>" <?= (($settings['palette'] ?? 'pergament') === $id) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="settings-default-mode" title="<?= e(t('default_color_mode_hint')) ?>"><?= e(t('default_color_mode')) ?>
            <select name="dark_mode">
                <option value="0" <?= empty($settings['dark_mode']) ? 'selected' : '' ?>>☀️ <?= e(t('light')) ?></option>
                <option value="1" <?= !empty($settings['dark_mode']) ? 'selected' : '' ?>>🌙 <?= e(t('dark')) ?></option>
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
                <div class="custom-io-actions">
                    <button type="button" class="btn-secondary" id="export_custom_palette"><?= e(t('custom_palette_export')) ?></button>
                    <label class="btn-secondary custom-import-label" for="import_custom_palette"><?= e(t('custom_palette_import')) ?></label>
                    <input type="file" id="import_custom_palette" accept="application/json,.json" hidden>
                </div>
            </div>
            <p class="hint"><?= e(t('custom_palette_hint')) ?> <?= e(t('custom_transparent_hint')) ?> <?= e(t('custom_alpha_hint')) ?></p>
            <p class="hint custom-io-status" id="custom_io_status" role="status" aria-live="polite" hidden></p>

            <div class="custom-preview-wrap" data-preview-sticky data-preview-storage="ww_custom_preview_sticky">
                <div class="custom-preview-toolbar">
                    <strong><?= e(t('custom_preview_title')) ?></strong>
                    <div class="custom-mode-switch" role="group" aria-label="<?= e(t('custom_preview_title')) ?>" data-custom-mode-switch>
                        <button type="button" data-mode-filter="light">☀️ <?= e(t('light')) ?></button>
                        <button type="button" data-mode-filter="dark">🌙 <?= e(t('dark')) ?></button>
                        <button type="button" data-mode-filter="both"><?= e(t('custom_mode_both')) ?></button>
                    </div>
                    <label class="page-actions-pin" title="<?= e(t('page_actions_pin_hint')) ?>">
                        <span><?= e(t('page_actions_pin')) ?></span>
                        <span class="switch">
                            <input type="checkbox" data-preview-pin>
                            <span class="slider"></span>
                        </span>
                    </label>
                </div>
                <div class="custom-preview-grid" aria-label="<?= e(t('custom_preview_title')) ?>">
                <?php foreach (['light' => '☀️ ' . t('light'), 'dark' => '🌙 ' . t('dark')] as $pMode => $pLabel): ?>
                <div class="custom-preview-card" data-preview-mode="<?= e($pMode) ?>">
                    <div class="custom-preview-head">
                        <strong><?= e($pLabel) ?></strong>
                        <span class="custom-preview-contrast" data-contrast-mode="<?= e($pMode) ?>"></span>
                    </div>
                    <div class="custom-preview-surface" data-preview-surface="<?= e($pMode) ?>">
                        <div class="custom-preview-panel">
                            <div class="custom-preview-title"><?= e(t('custom_preview_heading')) ?></div>
                            <p class="custom-preview-text"><?= e(t('custom_preview_sample')) ?> <a href="#" class="custom-preview-link" onclick="return false;"><?= e(t('custom_preview_link')) ?></a></p>
                            <div class="custom-preview-row">
                                <span class="custom-preview-btn"><?= e(t('custom_preview_button')) ?></span>
                                <code class="custom-preview-code">code</code>
                                <span class="custom-preview-badge is-ok"><?= e(t('custom_preview_ok')) ?></span>
                                <span class="custom-preview-badge is-err"><?= e(t('custom_preview_err')) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="custom-preview-warn" data-contrast-warn="<?= e($pMode) ?>" hidden></div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>

            <?php $alphaKeys = custom_color_alpha_keys(); ?>
            <?php $weightKeys = custom_font_weight_keys(); ?>
            <?php $weightOptions = custom_font_weight_options(); ?>
            <?php $allColorKeys = custom_color_keys(); ?>
            <?php $colorGroups = custom_color_groups(); ?>
            <?php foreach (['custom_light' => t('light'), 'custom_dark' => t('dark')] as $group => $label): ?>
                <fieldset class="custom-mode-fieldset" data-mode-fieldset="<?= $group === 'custom_dark' ? 'dark' : 'light' ?>">
                    <legend><?= e($label) ?></legend>
                    <p class="hint custom-inherited-summary" data-inherited-summary="<?= e($group) ?>"></p>
                    <?php foreach ($colorGroups as $groupId => $groupMeta): ?>
                        <div class="custom-color-group" data-color-group="<?= e($groupId) ?>">
                            <h4 class="custom-color-group-title"><?= e($groupMeta['label']) ?></h4>
                            <div class="custom-color-grid">
                                <?php foreach ($groupMeta['keys'] as $key): ?>
                                    <?php if ($key === 'header_nav_bg'): ?>
                                    <?php
                                    $shadowColor = strtolower(trim((string)($settings[$group]['header_shadow_color'] ?? '')));
                                    if (!preg_match('/^#[0-9a-f]{6}$/', $shadowColor)) { $shadowColor = '#000000'; }
                                    $shadowBlur = max(0, min(80, (int)($settings[$group]['header_shadow_blur'] ?? 16)));
                                    $shadowSpread = max(-40, min(80, (int)($settings[$group]['header_shadow_spread'] ?? 0)));
                                    $shadowOpacity = max(0, min(100, (int)($settings[$group]['header_shadow_opacity'] ?? 0)));
                                    $shadowInset = !empty($settings[$group]['header_shadow_inset']);
                                    $shadowBottom = !$shadowInset && !empty($settings[$group]['header_shadow_bottom']);
                                    $shadowActive = $shadowOpacity > 0;
                                    ?>
                                    <div class="custom-color-item custom-shadow-item<?= $shadowActive ? ' is-override' : ' is-inherited' ?>" data-shadow-item data-shadow-mode="<?= e($group) ?>">
                                        <div class="custom-color-header">
                                            <span class="custom-color-name"><?= e(t('custom_header_shadow')) ?></span>
                                            <button type="button" class="custom-color-reset" data-shadow-reset="<?= e($group) ?>" title="<?= e(t('custom_color_reset_one')) ?>" aria-label="<?= e(t('custom_color_reset_one') . ' – ' . t('custom_header_shadow')) ?>"<?= $shadowActive ? '' : ' hidden' ?>>↺</button>
                                        </div>
                                        <p class="custom-shadow-hint"><?= e(t('custom_header_shadow_hint')) ?></p>
                                        <div class="custom-color-controls">
                                            <input type="color" id="cs_<?= e($group) ?>_color" name="<?= e($group) ?>[header_shadow_color]" value="<?= e($shadowColor) ?>" data-shadow-color-group="<?= e($group) ?>">
                                            <input type="text" class="custom-color-hex" value="<?= e($shadowColor) ?>" placeholder="#rrggbb" maxlength="7" spellcheck="false" autocomplete="off" aria-label="<?= e(t('custom_header_shadow') . ' – ' . t('custom_shadow_color')) ?>" data-shadow-hex-group="<?= e($group) ?>">
                                        </div>
                                        <div class="custom-shadow-row">
                                            <label for="cs_<?= e($group) ?>_blur"><?= e(t('custom_shadow_blur')) ?></label>
                                            <input type="range" id="cs_<?= e($group) ?>_blur" name="<?= e($group) ?>[header_shadow_blur]" min="0" max="80" step="1" value="<?= $shadowBlur ?>" data-shadow-range-group="<?= e($group) ?>" data-shadow-range-key="header_shadow_blur">
                                            <output data-shadow-output="<?= e($group) ?>:header_shadow_blur"><?= $shadowBlur ?> px</output>
                                        </div>
                                        <div class="custom-shadow-row">
                                            <label for="cs_<?= e($group) ?>_spread"><?= e(t('custom_shadow_spread')) ?></label>
                                            <input type="range" id="cs_<?= e($group) ?>_spread" name="<?= e($group) ?>[header_shadow_spread]" min="-40" max="80" step="1" value="<?= $shadowSpread ?>" data-shadow-range-group="<?= e($group) ?>" data-shadow-range-key="header_shadow_spread">
                                            <output data-shadow-output="<?= e($group) ?>:header_shadow_spread"><?= $shadowSpread ?> px</output>
                                        </div>
                                        <div class="custom-shadow-row">
                                            <label for="cs_<?= e($group) ?>_opacity"><?= e(t('custom_shadow_opacity')) ?></label>
                                            <input type="range" id="cs_<?= e($group) ?>_opacity" name="<?= e($group) ?>[header_shadow_opacity]" min="0" max="100" step="1" value="<?= $shadowOpacity ?>" data-shadow-range-group="<?= e($group) ?>" data-shadow-range-key="header_shadow_opacity">
                                            <output data-shadow-output="<?= e($group) ?>:header_shadow_opacity"><?= $shadowOpacity ?> %</output>
                                        </div>
                                        <div class="custom-shadow-flags">
                                            <label class="custom-shadow-inset">
                                                <input type="checkbox" name="<?= e($group) ?>[header_shadow_inset]" value="1" <?= $shadowInset ? 'checked' : '' ?> data-shadow-inset-group="<?= e($group) ?>">
                                                <span><?= e(t('custom_shadow_inset')) ?></span>
                                            </label>
                                            <label class="custom-shadow-inset">
                                                <input type="checkbox" name="<?= e($group) ?>[header_shadow_bottom]" value="1" <?= $shadowBottom ? 'checked' : '' ?> <?= $shadowInset ? 'disabled' : '' ?> data-shadow-bottom-group="<?= e($group) ?>">
                                                <span><?= e(t('custom_shadow_bottom')) ?></span>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!isset($allColorKeys[$key])) continue; ?>
                                    <?php $name = $allColorKeys[$key]; ?>
                                    <?php $value = custom_color_value($settings, $group, $key); ?>
                                    <?php $parts = custom_color_split($value); ?>
                                    <?php $isTransparent = $parts['transparent']; ?>
                                    <?php $hasColor = ($value !== '' && !$isTransparent); ?>
                                    <?php $isOverride = ($value !== ''); ?>
                                    <?php $alphaAllowed = in_array($key, $alphaKeys, true); ?>
                                    <?php $weightAllowed = in_array($key, $weightKeys, true); ?>
                                    <?php $weightValue = (string)($settings[$group][$key . '_weight'] ?? ''); ?>
                                    <?php $hexDisplay = $parts['hex'] !== '' ? $parts['hex'] : '#888888'; ?>
                                    <div class="custom-color-item<?= $isOverride ? ' is-override' : ' is-inherited' ?>" data-color-item data-item-mode="<?= e($group) ?>" data-item-key="<?= e($key) ?>">
                                        <div class="custom-color-header">
                                            <label class="custom-color-name" for="cc_<?= e($group) ?>_<?= e($key) ?>"><?= e($name) ?></label>
                                            <button type="button" class="custom-color-reset" data-reset-group="<?= e($group) ?>" data-reset-key="<?= e($key) ?>" title="<?= e(t('custom_color_reset_one')) ?>" aria-label="<?= e(t('custom_color_reset_one') . ' – ' . $name) ?>"<?= $isOverride ? '' : ' hidden' ?>>↺</button>
                                        </div>
                                        <span class="custom-color-source" data-source-label></span>
                                        <div class="custom-color-controls">
                                            <input type="hidden" name="<?= e($group) ?>_override[<?= e($key) ?>]" value="<?= $hasColor ? '1' : '0' ?>" data-override-input="<?= e($group) ?>:<?= e($key) ?>">
                                            <input type="color" id="cc_<?= e($group) ?>_<?= e($key) ?>" name="<?= e($group) ?>[<?= e($key) ?>]" value="<?= e($hexDisplay) ?>" data-override="<?= $hasColor ? '1' : '0' ?>" class="<?= $isTransparent ? 'is-transparent' : '' ?>">
                                            <input type="text" class="custom-color-hex" value="<?= e($parts['hex']) ?>" placeholder="#rrggbb" maxlength="7" spellcheck="false" autocomplete="off" inputmode="text" aria-label="<?= e($name . ' (Hex)') ?>" data-hex-group="<?= e($group) ?>" data-hex-key="<?= e($key) ?>">
                                            <?php if ($alphaAllowed): ?>
                                            <label class="custom-color-transparent" title="<?= e(t('custom_transparent_toggle')) ?>">
                                                <input type="checkbox" name="<?= e($group) ?>_transparent[<?= e($key) ?>]" value="1" <?= $isTransparent ? 'checked' : '' ?> aria-label="<?= e(t('custom_transparent_toggle') . ' – ' . $name) ?>" data-transparent-group="<?= e($group) ?>" data-transparent-key="<?= e($key) ?>">
                                            </label>
                                            <?php else: ?>
                                            <span class="custom-color-transparent is-placeholder" aria-hidden="true"></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($alphaAllowed): ?>
                                        <div class="custom-color-alpha" title="<?= e(t('custom_alpha_label')) ?>: 100 % = <?= e(t('custom_alpha_opaque')) ?>, 0 % = <?= e(t('custom_alpha_transparent')) ?>">
                                            <input type="range" min="0" max="100" step="1" value="<?= e((string)$parts['alpha']) ?>" name="<?= e($group) ?>_alpha[<?= e($key) ?>]" aria-label="<?= e(t('custom_alpha_label') . ' – ' . $name) ?>" data-alpha-group="<?= e($group) ?>" data-alpha-key="<?= e($key) ?>">
                                            <span class="custom-color-alpha-value" data-alpha-value><?= (int)$parts['alpha'] ?> %</span>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($weightAllowed): ?>
                                        <div class="custom-color-weight">
                                            <label class="custom-color-weight-label" for="cw_<?= e($group) ?>_<?= e($key) ?>"><?= e(t('custom_font_weight_label')) ?></label>
                                            <select id="cw_<?= e($group) ?>_<?= e($key) ?>" name="<?= e($group) ?>[<?= e($key) ?>_weight]" data-weight-group="<?= e($group) ?>" data-weight-key="<?= e($key) ?>">
                                                <?php foreach ($weightOptions as $wVal => $wLabel): ?>
                                                    <option value="<?= e($wVal) ?>" <?= ($weightValue === $wVal) ? 'selected' : '' ?>><?= e($wLabel) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php $headerFontOptions = ['' => t('custom_header_font_system'), 'arial' => 'Arial', 'georgia' => 'Georgia', 'verdana' => 'Verdana', 'courier' => 'Courier New', 'cinzel' => 'Cinzel', 'marcellus' => 'Marcellus', 'cormorant' => 'Cormorant Garamond', 'italiana' => 'Italiana', 'greatvibes' => 'Great Vibes', 'metalmania' => 'Metal Mania']; ?>
                    <?php $headerFontValue = strtolower(trim((string)($settings[$group]['header_font_family'] ?? ''))); ?>
                    <div class="custom-color-group" data-color-group="header-font">
                        <h4 class="custom-color-group-title"><?= e(t('custom_group_header')) ?></h4>
                        <div class="custom-color-grid">
                            <div class="custom-color-item">
                                <div class="custom-color-header">
                                    <label class="custom-color-name" for="hf_<?= e($group) ?>"><?= e(t('custom_header_font_label')) ?></label>
                                </div>
                                <div class="custom-color-controls">
                                    <select id="hf_<?= e($group) ?>" name="<?= e($group) ?>[header_font_family]" data-header-font-group="<?= e($group) ?>" style="font-family: <?= e(header_font_family_options()[$headerFontValue] ?? '') ?>">
                                        <?php foreach ($headerFontOptions as $hfVal => $hfLabel): ?>
                                        <option value="<?= e($hfVal) ?>" <?= ($headerFontValue === $hfVal) ? 'selected' : '' ?> style="font-family: <?= e(header_font_family_options()[$hfVal] ?? '') ?>"><?= e($hfLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p class="hint"><?= e(t('custom_header_font_hint')) ?></p>
                            </div>
                            <div class="custom-color-item">
                                <div class="custom-color-header">
                                    <label class="custom-color-name" for="hfs_<?= e($group) ?>"><?= e(t('custom_header_font_size_label')) ?></label>
                                </div>
                                <div class="custom-color-controls">
                                    <input type="range" min="80" max="150" step="1" id="hfs_<?= e($group) ?>" name="<?= e($group) ?>[header_font_size]" value="<?= max(80, min(150, (int)($settings[$group]['header_font_size'] ?? 100))) ?>" data-header-font-size-group="<?= e($group) ?>">
                                    <output for="hfs_<?= e($group) ?>" data-header-font-size-output><?= header_font_effective_percent($headerFontValue, $settings[$group]['header_font_size'] ?? 100) ?> %</output>
                                </div>
                                <div class="custom-color-header" style="margin-top:.6rem">
                                    <label class="custom-color-name" for="hls_<?= e($group) ?>"><?= e(t('custom_header_letter_spacing_label')) ?></label>
                                </div>
                                <div class="custom-color-controls">
                                    <input type="range" min="-5" max="30" step="1" id="hls_<?= e($group) ?>" name="<?= e($group) ?>[header_letter_spacing]" value="<?= max(-5, min(30, (int)($settings[$group]['header_letter_spacing'] ?? 0))) ?>" data-header-letter-spacing-group="<?= e($group) ?>">
                                    <output for="hls_<?= e($group) ?>" data-header-letter-spacing-output><?= rtrim(rtrim(number_format(max(-5, min(30, (int)($settings[$group]['header_letter_spacing'] ?? 0))) / 100, 2, '.', ''), '0'), '.') ?>em</output>
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <div class="settings-row custom-header-sidebar-row">
                <label class="switch-label">
                    <span><?= e(t('header_nav_sidebar')) ?></span>
                    <span class="switch">
                        <input type="checkbox" name="header_nav_sidebar" value="1" <?= !empty($settings['header_nav_sidebar']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <p class="hint"><?= e(t('header_nav_sidebar_hint')) ?></p>
            </div>
        </details>
    </div>
    <p class="hint"><?= e(t('palette_preview_hint')) ?></p>

    <fieldset class="settings-bg-box">
        <legend><?= e(t('bg_image_section')) ?></legend>
        <div class="settings-bg-grid">
            <div class="settings-bg-card settings-bg-card-light" data-bg-mode="light">
                <h3 class="settings-bg-card-title"><span class="settings-bg-card-icon" aria-hidden="true">☀️</span> <?= e(t('light')) ?></h3>
                <label class="settings-bg-field"><?= e(t('bg_filename_label')) ?>
                    <input type="text" name="bg_light" id="bg_light" value="<?= e($settings['bg_light'] ?? '') ?>" placeholder="<?= e(t('bg_image_placeholder')) ?>">
                </label>
                <div class="bg-upload-row settings-bg-upload">
                    <input type="file" class="bg-file" data-target="bg_light" accept="image/*">
                    <?php if (!empty($settings['bg_light'])): ?>
                        <img class="bg-preview settings-bg-preview" data-target="bg_light" src="<?= e(url('data/uploads/' . $settings['bg_light'])) ?>" alt="">
                    <?php else: ?>
                        <img class="bg-preview settings-bg-preview" data-target="bg_light" src="" alt="" style="display:none">
                    <?php endif; ?>
                </div>
                <label class="bg-opacity settings-bg-field"><?= e(t('bg_opacity_label')) ?>
                    <span class="bg-opacity-control">
                        <input type="range" name="bg_light_opacity" id="bg_light_opacity" min="0" max="100" step="1"
                               value="<?= (int)($settings['bg_light_opacity'] ?? 100) ?>"
                               data-bg-opacity data-mode="light">
                        <output for="bg_light_opacity" data-bg-opacity-output><?= (int)($settings['bg_light_opacity'] ?? 100) ?> %</output>
                    </span>
                </label>
            </div>

            <div class="settings-bg-card settings-bg-card-dark" data-bg-mode="dark">
                <h3 class="settings-bg-card-title"><span class="settings-bg-card-icon" aria-hidden="true">🌙</span> <?= e(t('dark')) ?></h3>
                <label class="settings-bg-field"><?= e(t('bg_filename_label')) ?>
                    <input type="text" name="bg_dark" id="bg_dark" value="<?= e($settings['bg_dark'] ?? '') ?>" placeholder="<?= e(t('bg_image_placeholder')) ?>">
                </label>
                <div class="bg-upload-row settings-bg-upload">
                    <input type="file" class="bg-file" data-target="bg_dark" accept="image/*">
                    <?php if (!empty($settings['bg_dark'])): ?>
                        <img class="bg-preview settings-bg-preview" data-target="bg_dark" src="<?= e(url('data/uploads/' . $settings['bg_dark'])) ?>" alt="">
                    <?php else: ?>
                        <img class="bg-preview settings-bg-preview" data-target="bg_dark" src="" alt="" style="display:none">
                    <?php endif; ?>
                </div>
                <label class="bg-opacity settings-bg-field"><?= e(t('bg_opacity_label')) ?>
                    <span class="bg-opacity-control">
                        <input type="range" name="bg_dark_opacity" id="bg_dark_opacity" min="0" max="100" step="1"
                               value="<?= (int)($settings['bg_dark_opacity'] ?? 100) ?>"
                               data-bg-opacity data-mode="dark">
                        <output for="bg_dark_opacity" data-bg-opacity-output><?= (int)($settings['bg_dark_opacity'] ?? 100) ?> %</output>
                    </span>
                </label>
            </div>

            <div class="settings-bg-card settings-bg-card-header-light" data-bg-mode="light">
                <h3 class="settings-bg-card-title"><span class="settings-bg-card-icon" aria-hidden="true">☀️</span> <?= e(t('header_bg_card')) ?> (<?= e(t('light')) ?>)</h3>
                <label class="settings-bg-field"><?= e(t('bg_filename_label')) ?>
                    <input type="text" name="header_bg_light" id="header_bg_light" value="<?= e($settings['header_bg_light'] ?? ($settings['header_bg_image'] ?? '')) ?>" placeholder="<?= e(t('bg_image_placeholder')) ?>">
                </label>
                <div class="bg-upload-row settings-bg-upload">
                    <input type="file" class="bg-file" data-target="header_bg_light" accept="image/*">
                    <?php $hdrLight = trim((string)($settings['header_bg_light'] ?? ($settings['header_bg_image'] ?? ''))); ?>
                    <?php if ($hdrLight !== ''): ?>
                        <img class="bg-preview settings-bg-preview" data-target="header_bg_light" src="<?= e(url('data/uploads/' . $hdrLight)) ?>" alt="">
                    <?php else: ?>
                        <img class="bg-preview settings-bg-preview" data-target="header_bg_light" src="" alt="" style="display:none">
                    <?php endif; ?>
                </div>
                <label class="bg-opacity settings-bg-field"><?= e(t('bg_opacity_label')) ?>
                    <span class="bg-opacity-control">
                        <input type="range" name="header_bg_light_opacity" id="header_bg_light_opacity" min="0" max="100" step="1"
                               value="<?= (int)($settings['header_bg_light_opacity'] ?? ($settings['header_bg_opacity'] ?? 100)) ?>"
                               data-bg-opacity>
                        <output for="header_bg_light_opacity" data-bg-opacity-output><?= (int)($settings['header_bg_light_opacity'] ?? ($settings['header_bg_opacity'] ?? 100)) ?> %</output>
                    </span>
                </label>
            </div>

            <div class="settings-bg-card settings-bg-card-header-dark" data-bg-mode="dark">
                <h3 class="settings-bg-card-title"><span class="settings-bg-card-icon" aria-hidden="true">🌙</span> <?= e(t('header_bg_card')) ?> (<?= e(t('dark')) ?>)</h3>
                <label class="settings-bg-field"><?= e(t('bg_filename_label')) ?>
                    <input type="text" name="header_bg_dark" id="header_bg_dark" value="<?= e($settings['header_bg_dark'] ?? ($settings['header_bg_image'] ?? '')) ?>" placeholder="<?= e(t('bg_image_placeholder')) ?>">
                </label>
                <div class="bg-upload-row settings-bg-upload">
                    <input type="file" class="bg-file" data-target="header_bg_dark" accept="image/*">
                    <?php $hdrDark = trim((string)($settings['header_bg_dark'] ?? ($settings['header_bg_image'] ?? ''))); ?>
                    <?php if ($hdrDark !== ''): ?>
                        <img class="bg-preview settings-bg-preview" data-target="header_bg_dark" src="<?= e(url('data/uploads/' . $hdrDark)) ?>" alt="">
                    <?php else: ?>
                        <img class="bg-preview settings-bg-preview" data-target="header_bg_dark" src="" alt="" style="display:none">
                    <?php endif; ?>
                </div>
                <label class="bg-opacity settings-bg-field"><?= e(t('bg_opacity_label')) ?>
                    <span class="bg-opacity-control">
                        <input type="range" name="header_bg_dark_opacity" id="header_bg_dark_opacity" min="0" max="100" step="1"
                               value="<?= (int)($settings['header_bg_dark_opacity'] ?? ($settings['header_bg_opacity'] ?? 100)) ?>"
                               data-bg-opacity>
                        <output for="header_bg_dark_opacity" data-bg-opacity-output><?= (int)($settings['header_bg_dark_opacity'] ?? ($settings['header_bg_opacity'] ?? 100)) ?> %</output>
                    </span>
                </label>
            </div>
        </div>
        <p class="hint settings-bg-hint"><?= e(t('bg_opacity_hint')) ?></p>
    </fieldset>

    <fieldset>
        <legend><?= e(t('textures_section')) ?></legend>
        <?php $textureStrength = texture_strength_value($settings); ?>
        <div class="settings-row settings-texture-row">
            <label class="switch-label">
                <span><?= e(t('texture_header')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="texture_header" value="1" <?= !empty($settings['texture_header']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label">
                <span><?= e(t('texture_dots')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="texture_dots" value="1" <?= !empty($settings['texture_dots']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="settings-texture-strength" for="texture_strength"><?= e(t('texture_strength')) ?>
                <span class="bg-opacity-control">
                    <input type="range" name="texture_strength" id="texture_strength" min="25" max="300" step="5" value="<?= $textureStrength ?>" data-texture-strength>
                    <output for="texture_strength" data-texture-strength-output><?= $textureStrength ?> %</output>
                </span>
            </label>
        </div>
        <p class="hint"><?= e(t('textures_hint')) ?></p>
    </fieldset>
    </section>

    <?php
    $installedLangs = installed_langs();
    $activeLangs = available_langs();
    $currentDefaultLang = (string)($settings['default_lang'] ?? ($installedLangs[0] ?? 'de'));
    if (!in_array($currentDefaultLang, $installedLangs, true)) {
        $currentDefaultLang = $installedLangs[0] ?? 'de';
    }
    $showLangSwitcher = !isset($settings['show_lang_switcher']) || !empty($settings['show_lang_switcher']);
    ?>
    <section class="settings-panel" role="tabpanel" id="panel-languages" aria-labelledby="tab-languages" data-settings-panel="languages" hidden>
        <div class="settings-row">
            <label class="settings-default-lang"><?= e(t('default_language')) ?>
                <select name="default_lang" id="settings_default_lang">
                    <?php foreach ($installedLangs as $code): ?>
                        <option value="<?= e($code) ?>" <?= $currentDefaultLang === $code ? 'selected' : '' ?>><?= e(lang_label($code)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="hint settings-lang-hint"><?= e(t('default_language_hint')) ?></p>
        </div>

        <fieldset class="settings-lang-list">
            <legend><?= e(t('active_languages')) ?></legend>
            <?php foreach ($installedLangs as $code): ?>
                <?php
                $isDefault = ($code === $currentDefaultLang);
                $isActive = $isDefault || in_array($code, $activeLangs, true);
                ?>
                <div class="lang-toggle-row<?= $isDefault ? ' is-default' : '' ?>" data-lang-row="<?= e($code) ?>">
                    <span class="lang-toggle-name">
                        <strong><?= e(lang_label($code)) ?></strong>
                        <span class="lang-default-badge" data-lang-default-badge<?= $isDefault ? '' : ' hidden' ?>><?= e(t('language_default_badge')) ?></span>
                    </span>
                    <label class="switch-label switch-lang<?= $isDefault ? ' is-disabled' : '' ?>" data-lang-switch-label title="<?= $isDefault ? e(t('default_language_hint')) : '' ?>">
                        <span class="switch">
                            <input type="checkbox" name="enabled_languages[]" value="<?= e($code) ?>" data-lang-checkbox="<?= e($code) ?>"<?= $isActive ? ' checked' : '' ?><?= $isDefault ? ' disabled' : '' ?>>
                            <span class="slider"></span>
                        </span>
                        <span class="lang-state-text" data-lang-state-text
                              data-active="<?= e(t('language_active')) ?>"
                              data-inactive="<?= e(t('language_inactive')) ?>"><?= e($isActive ? t('language_active') : t('language_inactive')) ?></span>
                    </label>
                </div>
            <?php endforeach; ?>
        </fieldset>

        <div class="settings-row settings-row-lang-switcher">
            <label class="switch-label settings-lang-switcher"><?= e(t('show_lang_switcher')) ?>
                <span class="switch">
                    <input type="checkbox" name="show_lang_switcher" id="settings_show_lang_switcher" value="1" <?= $showLangSwitcher ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint settings-lang-hint"><?= e(t('show_lang_switcher_hint')) ?></p>
        </div>

        <div class="settings-row settings-row-lang-fallback">
            <label class="switch-label settings-lang-fallback"><?= e(t('lang_fallback')) ?>
                <span class="switch">
                    <input type="checkbox" name="lang_fallback" id="settings_lang_fallback" value="1" <?= !empty($settings['lang_fallback']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="settings-fallback-lang" for="settings_lang_fallback_lang"><?= e(t('lang_fallback_lang')) ?>
                <select name="lang_fallback_lang" id="settings_lang_fallback_lang">
                    <option value="" <?= (($settings['lang_fallback_lang'] ?? '') === '') ? 'selected' : '' ?>><?= e(t('lang_fallback_default_only')) ?></option>
                    <?php foreach ($activeLangs as $code): ?>
                        <option value="<?= e($code) ?>" <?= (($settings['lang_fallback_lang'] ?? '') === $code) ? 'selected' : '' ?>><?= e(lang_label($code)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="hint settings-lang-hint"><?= e(t('lang_fallback_hint')) ?></p>
        </div>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-contact" aria-labelledby="tab-contact" data-settings-panel="contact" hidden>
        <?php
        $contactOn = !empty($settings['contact_enabled']);
        $contactPages = function_exists('contact_pages') ? contact_pages($allPages) : [];
        $mailCfg = function_exists('mail_config') ? mail_config() : [];
        $mailReady = function_exists('mail_ready') ? mail_ready($mailCfg) : false;
        ?>
        <fieldset class="settings-contact-box">
            <legend><?= e(t('settings_contact_legend')) ?></legend>
            <div class="settings-row settings-row-cookie">
                <label class="switch-label settings-cookie"><?= e(t('settings_contact_toggle')) ?>
                    <span class="switch">
                        <input type="checkbox" name="contact_enabled" value="1" <?= $contactOn ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <p class="hint settings-cookie-hint"><?= e(t('settings_contact_toggle_hint')) ?></p>
            </div>

            <div class="settings-row">
                <label class="settings-contact-recipient"><?= e(t('contact_recipient')) ?>
                    <input type="email" name="contact_recipient" value="<?= e($settings['contact_recipient'] ?? '') ?>" placeholder="name@example.com" autocomplete="off">
                </label>
                <label class="settings-contact-prefix"><?= e(t('contact_subject_prefix')) ?>
                    <input type="text" name="contact_subject_prefix" value="<?= e($settings['contact_subject_prefix'] ?? '') ?>" maxlength="60" placeholder="<?= e(t('contact_subject_prefix_placeholder')) ?>">
                </label>
            </div>
            <p class="hint"><?= e(t('contact_recipient_hint')) ?></p>

            <div class="settings-row">
                <label class="settings-contact-privacy"><?= e(t('contact_privacy_url')) ?>
                    <input type="text" name="contact_privacy_url" value="<?= e($settings['contact_privacy_url'] ?? '') ?>" placeholder="/datenschutz" autocomplete="off">
                </label>
            </div>
            <p class="hint"><?= e(t('contact_privacy_url_hint')) ?></p>

            <div class="settings-row settings-contact-menu">
                <span class="settings-contact-menu-label"><?= e(t('contact_menu_label')) ?></span>
                <label class="switch-label"><?= e(t('menu_header')) ?>
                    <span class="switch">
                        <input type="checkbox" name="contact_menu_header" value="1" <?= !empty($settings['contact_menu_header']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label"><?= e(t('menu_sidebar')) ?>
                    <span class="switch">
                        <input type="checkbox" name="contact_menu_sidebar" value="1" <?= !empty($settings['contact_menu_sidebar']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <label class="switch-label"><?= e(t('menu_footer')) ?>
                    <span class="switch">
                        <input type="checkbox" name="contact_menu_footer" value="1" <?= !empty($settings['contact_menu_footer']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
            </div>
            <p class="hint"><?= e(t('contact_menu_hint')) ?></p>

            <?php if ($contactPages !== []): ?>
                <ul class="settings-contact-links">
                    <?php foreach ($contactPages as $contactPage): ?>
                        <li>
                            <a href="<?= e(url('admin/pages/edit?slug=' . urlencode((string)$contactPage['slug']))) ?>"><?= e(t('contact_edit_page')) ?>: <?= e((string)($contactPage['title'] ?? '')) ?></a>
                            <span class="settings-contact-url">/<?= e((string)$contactPage['slug']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="hint"><?= e(t('contact_page_hint')) ?></p>
                <?php if (contact_message_count() > 0 || $contactOn): ?>
                    <p class="settings-contact-inbox"><a href="<?= e(url('admin/messages')) ?>"><?= e(t('contact_open_inbox')) ?></a></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="hint"><?= e(t('contact_pages_pending')) ?></p>
            <?php endif; ?>
        </fieldset>

        <fieldset class="settings-contact-box">
            <legend><?= e(t('settings_contact_auto_legend')) ?></legend>
            <div class="settings-row settings-row-cookie">
                <label class="switch-label settings-cookie"><?= e(t('contact_autoreply')) ?>
                    <span class="switch">
                        <input type="checkbox" name="contact_autoreply" value="1" <?= !empty($settings['contact_autoreply']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <p class="hint settings-cookie-hint"><?= e(t('contact_autoreply_hint')) ?></p>
            </div>

            <div class="settings-row">
                <label class="settings-contact-privacy"><?= e(t('contact_autoreply_subject')) ?>
                    <input type="text" name="contact_autoreply_subject" value="<?= e($settings['contact_autoreply_subject'] ?? '') ?>" maxlength="160" placeholder="<?= e(t('contact_autoreply_subject_placeholder')) ?>">
                </label>
            </div>
            <label class="settings-contact-autotext"><?= e(t('contact_autoreply_text')) ?>
                <textarea name="contact_autoreply_text" rows="5" maxlength="4000" placeholder="<?= e(t('contact_autoreply_text_placeholder')) ?>"><?= e($settings['contact_autoreply_text'] ?? '') ?></textarea>
            </label>
            <p class="hint"><?= e(t('contact_autoreply_placeholders')) ?></p>

            <div class="settings-row">
                <label class="settings-contact-retention"><?= e(t('contact_retention_days')) ?>
                    <input type="number" name="contact_retention_days" min="0" max="3650" step="1" value="<?= (int)($settings['contact_retention_days'] ?? 0) ?>">
                </label>
            </div>
            <p class="hint"><?= e(t('contact_retention_hint')) ?></p>
        </fieldset>

        <details class="settings-mail" <?= $mailReady ? '' : 'open' ?>>
            <summary><?= e(t('settings_mail_legend')) ?><?= $mailReady ? ' · ' . e(t('settings_mail_ready')) : '' ?></summary>
            <div class="settings-row">
                <label class="settings-mail-mode"><?= e(t('mail_mode')) ?>
                    <select name="mail_mode">
                        <option value="smtp" <?= (($mailCfg['mode'] ?? 'smtp') === 'smtp') ? 'selected' : '' ?>><?= e(t('mail_mode_smtp')) ?></option>
                        <option value="mail" <?= (($mailCfg['mode'] ?? '') === 'mail') ? 'selected' : '' ?>><?= e(t('mail_mode_mail')) ?></option>
                        <option value="none" <?= (($mailCfg['mode'] ?? '') === 'none') ? 'selected' : '' ?>><?= e(t('mail_mode_none')) ?></option>
                    </select>
                </label>
                <label class="settings-mail-host"><?= e(t('mail_host')) ?>
                    <input type="text" name="mail_host" value="<?= e($mailCfg['host'] ?? '') ?>" placeholder="mail.example.com" autocomplete="off">
                </label>
                <label class="settings-mail-port"><?= e(t('mail_port')) ?>
                    <input type="number" name="mail_port" min="1" max="65535" value="<?= (int)($mailCfg['port'] ?? 587) ?>">
                </label>
                <label class="settings-mail-secure"><?= e(t('mail_secure')) ?>
                    <select name="mail_secure">
                        <option value="tls" <?= (($mailCfg['secure'] ?? 'tls') === 'tls') ? 'selected' : '' ?>>STARTTLS (587)</option>
                        <option value="ssl" <?= (($mailCfg['secure'] ?? '') === 'ssl') ? 'selected' : '' ?>>SSL (465)</option>
                        <option value="none" <?= (($mailCfg['secure'] ?? '') === 'none') ? 'selected' : '' ?>><?= e(t('mail_secure_none')) ?></option>
                    </select>
                </label>
            </div>

            <div class="settings-row">
                <label class="settings-mail-user"><?= e(t('mail_user')) ?>
                    <input type="text" name="mail_user" value="<?= e($mailCfg['user'] ?? '') ?>" autocomplete="off" placeholder="postfach@example.com">
                </label>
                <label class="settings-mail-pass"><?= e(t('mail_pass')) ?>
                    <input type="password" name="mail_pass" value="" autocomplete="new-password"
                           placeholder="<?= !empty($mailCfg['pass']) ? e(t('mail_pass_saved')) : '' ?>">
                </label>
            </div>
            <p class="hint"><?= e(t('mail_pass_hint')) ?><?= !empty($mailCfg['pass_from_env']) ? ' ' . e(t('mail_pass_env')) : '' ?></p>
            <?php if (!empty($mailCfg['pass']) && empty($mailCfg['pass_from_env'])): ?>
                <p class="settings-mail-clear">
                    <label class="switch-label"><?= e(t('mail_pass_clear')) ?>
                        <span class="switch">
                            <input type="checkbox" name="mail_pass_clear" value="1">
                            <span class="slider"></span>
                        </span>
                    </label>
                </p>
            <?php endif; ?>

            <div class="settings-row">
                <label class="settings-mail-from"><?= e(t('mail_from')) ?>
                    <input type="email" name="mail_from" value="<?= e($mailCfg['from'] ?? '') ?>" autocomplete="off" placeholder="noreply@example.com">
                </label>
                <label class="settings-mail-from-name"><?= e(t('mail_from_name')) ?>
                    <input type="text" name="mail_from_name" value="<?= e($mailCfg['from_name'] ?? '') ?>" maxlength="80" autocomplete="off" placeholder="<?= e((string)($settings['site_title'] ?? '')) ?>">
                </label>
            </div>
            <p class="hint"><?= e(t('mail_from_hint')) ?></p>

            <div class="settings-row settings-row-cookie">
                <label class="switch-label settings-cookie"><?= e(t('mail_verify')) ?>
                    <span class="switch">
                        <input type="checkbox" name="mail_verify" value="1" <?= !empty($mailCfg['verify']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <p class="hint settings-cookie-hint"><?= e(t('mail_verify_hint')) ?></p>
            </div>

            <p class="hint"><?= e(t('mail_security_hint')) ?></p>
            <p class="settings-mail-test">
                <button type="submit" name="mail_action" value="test" class="btn secondary"><?= e(t('mail_test')) ?></button>
                <span class="hint"><?= e(t('mail_test_hint')) ?></span>
            </p>
        </details>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-extras" aria-labelledby="tab-extras" data-settings-panel="extras" hidden>
        <?php $demoEnabled = demo_feature_enabled(); ?>
        <fieldset class="settings-extras-box">
            <legend><?= e(t('settings_extras_legend')) ?></legend>
            <div class="settings-row settings-row-cookie">
                <label class="switch-label settings-cookie"><?= e(t('cookie_banner_enabled')) ?>
                    <span class="switch">
                        <input type="checkbox" name="cookie_banner_enabled" value="1" <?= !empty($settings['cookie_banner_enabled']) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
                <p class="hint settings-cookie-hint"><?= e(t('cookie_banner_hint')) ?></p>
            </div>
            <label class="switch-label settings-demo-toggle">
                <span><?= e(t('settings_demo_toggle')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="demo_enabled" id="settings_demo_enabled" value="1" <?= $demoEnabled ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint"><?= e(t('settings_demo_toggle_hint')) ?></p>
            <p class="hint"><?= e(t('settings_demo_toggle_off_hint')) ?></p>
            <?php $statsEnabled = !isset($settings['stats_enabled']) || !empty($settings['stats_enabled']); ?>
            <label class="switch-label settings-stats-toggle">
                <span><?= e(t('stats')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="stats_enabled" id="settings_stats_enabled" value="1" <?= $statsEnabled ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint"><?= e(t('stats_enabled_hint')) ?></p>
            <?php $feedEnabled = feed_enabled($settings); ?>
            <label class="switch-label settings-feed-toggle">
                <span><?= e(t('feed_enabled')) ?></span>
                <span class="switch">
                    <input type="checkbox" name="feed_enabled" id="settings_feed_enabled" value="1" <?= $feedEnabled ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <p class="hint"><?= e(t('feed_enabled_hint')) ?></p>
        </fieldset>
    </section>

    <section class="settings-panel" role="tabpanel" id="panel-plugins" aria-labelledby="tab-plugins" data-settings-panel="plugins" hidden>
        <?php $plugins = function_exists('plugin_catalog') ? plugin_catalog() : []; ?>
        <fieldset class="settings-extras-box settings-plugins-box">
            <legend><?= e(t('settings_plugins_legend')) ?></legend>
            <p class="hint settings-plugins-hint"><?= e(t('settings_plugins_hint')) ?></p>
            <?php if (!$plugins): ?>
                <p class="hint settings-plugins-empty"><?= e(t('settings_plugins_empty')) ?></p>
            <?php else: ?>
                <?php foreach ($plugins as $pluginSlug => $pluginInfo): ?>
                    <?php
                    $pluginSlug = (string)$pluginSlug;
                    $pluginOn = function_exists('plugin_enabled') ? plugin_enabled($pluginSlug, $settings) : true;
                    ?>
                    <label class="switch-label settings-toggle-row settings-plugin-row">
                        <span class="settings-toggle-text">
                            <span class="settings-toggle-name"><?= e($pluginInfo['name'] ?? $pluginSlug) ?></span>
                            <?php if (($pluginInfo['description'] ?? '') !== ''): ?>
                                <span class="hint"><?= e($pluginInfo['description']) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="switch">
                            <input type="checkbox" name="plugins[<?= e($pluginSlug) ?>]" value="1" <?= $pluginOn ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
        </fieldset>
    </section>

    </form>
    <!-- themebuilder-outside-settings-form -->
    <section class="settings-panel" role="tabpanel" id="panel-themebuilder" aria-labelledby="tab-themebuilder" data-settings-panel="themebuilder" hidden>
        <?php
        $tbThemes = function_exists('themebuilder_list') ? themebuilder_list() : [];
        $tbTheme = trim((string)($_GET['tb_theme'] ?? ''));
        $tbFile = trim((string)($_GET['tb_file'] ?? 'style.css'));
        if ($tbTheme === '' && $tbThemes) { $tbTheme = (string)($settings['theme'] ?? $tbThemes[0]['name']); }
        if (!in_array($tbFile, themebuilder_files(), true)) { $tbFile = 'style.css'; }
        $tbContent = ($tbTheme !== '' && themebuilder_valid_name($tbTheme)) ? themebuilder_read_file($tbTheme, $tbFile) : null;
        ?>
        <div class="tb-intro">
            <h3 class="tb-title"><?= e(t('settings_tab_themebuilder')) ?></h3>
            <p class="hint tb-intro-line"><?= e(t('themebuilder_hint')) ?></p>
            <p class="hint tb-intro-line"><?= e(t('themebuilder_update_hint')) ?></p>
        </div>
        <?php if (!$tbThemes): ?>
            <p class="hint"><?= e(t('themebuilder_empty')) ?></p>
        <?php else: ?>
            <ul class="themebuilder-cards">
                <?php foreach ($tbThemes as $tb): ?>
                    <li class="themebuilder-card<?= $tb['active'] ? ' is-active' : '' ?>">
                        <div class="tb-card-head">
                            <span class="tb-card-title">
                                <strong class="tb-card-name"><?= e($tb['name']) ?></strong>
                                <?php if ($tb['active'] || $tb['builtin']): ?><span class="hint tb-card-meta"><?php if ($tb['active']): ?>(<?= e(t('themebuilder_active')) ?>)<?php endif; ?><?= $tb['active'] && $tb['builtin'] ? ' ' : '' ?><?= $tb['builtin'] ? '· ' . e(t('themebuilder_builtin')) : '' ?></span><?php endif; ?>
                            </span>
                            <span class="tb-card-controls">
                                <?php if (!$tb['builtin'] && !$tb['active']): ?>
                                <form method="post" action="<?= e(url('admin/theme-builder')) ?>" class="tb-card-delete" onsubmit="return confirm(<?= e(json_encode(t('themebuilder_delete_confirm') . ' ' . $tb['name'])) ?>)">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="name" value="<?= e($tb['name']) ?>">
                                    <button type="submit" class="tb-delete-btn" title="<?= e(t('themebuilder_delete')) ?>" aria-label="<?= e(t('themebuilder_delete')) ?>">🗑️</button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(url('admin/theme-builder')) ?>" class="tb-card-activate">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="name" value="<?= e($tb['name']) ?>">
                                    <label class="switch switch-sm" title="<?= e($tb['active'] ? t('themebuilder_active') : t('themebuilder_activate')) ?>">
                                        <input type="checkbox" onchange="this.form.submit()"<?= $tb['active'] ? ' checked disabled' : '' ?>>
                                        <span class="slider"></span>
                                    </label>
                                </form>
                            </span>
                        </div>
                        <span class="hint tb-card-files">
                            <?php $tbTagKey = 'themebuilder_tag_' . $tb['name']; $tbTag = t($tbTagKey); ?>
                            <?= e($tbTag !== $tbTagKey ? $tbTag : t('themebuilder_tag_custom')) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <fieldset class="settings-extras-box settings-themebuilder-box tb-pager-box">
            <legend><?= e(t('pager_global')) ?></legend>
            <form method="post" action="<?= e(url('admin/theme-builder')) ?>" class="tb-inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="pager">
                <label class="switch-label settings-toggle-row">
                    <span class="settings-toggle-text">
                        <span class="settings-toggle-name"><?= e(t('pager_enabled')) ?></span>
                        <span class="hint"><?= e(t('pager_global_hint')) ?></span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="pager_enabled" value="1" onchange="this.form.submit()"<?= !isset($settings['pager_enabled']) || !empty($settings['pager_enabled']) ? ' checked' : '' ?>>
                        <span class="slider"></span>
                    </span>
                </label>
            </form>
        </fieldset>

        <fieldset class="settings-extras-box settings-themebuilder-box">
            <legend><?= e(t('themebuilder_copy_legend')) ?></legend>
            <p class="hint tb-copy-hint"><?= e(t('themebuilder_copy_hint')) ?></p>
            <form method="post" action="<?= e(url('admin/theme-builder')) ?>" class="tb-inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="copy">
                <label><?= e(t('themebuilder_from')) ?>
                    <select name="from">
                        <?php foreach ($tbThemes as $tb): ?><option value="<?= e($tb['name']) ?>"><?= e($tb['name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label><?= e(t('themebuilder_to')) ?> <input type="text" name="to" required maxlength="40" pattern="[a-z0-9][a-z0-9-]*" placeholder="mein-theme-2"></label>
                <button type="submit" class="btn-secondary"><?= e(t('themebuilder_copy')) ?></button>
            </form>
        </fieldset>

        <fieldset class="settings-extras-box settings-themebuilder-box" id="tb-edit">
            <legend><?= e(t('themebuilder_edit_legend')) ?></legend>
            <?php if ($tbTheme !== ''): ?>
                <form method="get" action="<?= e(url('admin/settings')) ?>" class="tb-picker">
                    <label><?= e(t('theme')) ?>
                        <select name="tb_theme" onchange="this.form.submit()">
                            <?php foreach ($tbThemes as $tb): ?><option value="<?= e($tb['name']) ?>"<?= $tb['name'] === $tbTheme ? ' selected' : '' ?>><?= e($tb['name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label><?= e(t('themebuilder_file')) ?>
                        <select name="tb_file" onchange="this.form.submit()">
                            <?php foreach (themebuilder_files() as $tbRel): ?><option value="<?= e($tbRel) ?>"<?= $tbRel === $tbFile ? ' selected' : '' ?>><?= e($tbRel) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit" class="btn-secondary tb-edit-btn"><?= e(t('themebuilder_edit')) ?></button>
                </form>
                <form method="post" action="<?= e(url('admin/theme-builder')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="theme" value="<?= e($tbTheme) ?>">
                    <input type="hidden" name="file" value="<?= e($tbFile) ?>">
                    <?php $tbBuiltin = themebuilder_is_builtin($tbTheme); ?>
                    <p class="hint<?= $tbContent === null ? ' tb-missing-hint' : '' ?>"><?= e($tbTheme) ?> / <?= e($tbFile) ?><?= $tbContent === null ? ' — ' . e(t('themebuilder_new_file')) : '' ?><?= $tbBuiltin ? ' — ' . e(t('themebuilder_readonly_hint')) : '' ?></p>
                    <div class="tb-editor-wrap">
                        <pre class="tb-highlight" aria-hidden="true"><code></code></pre>
                        <textarea class="tb-editor" name="content" rows="18" wrap="off" spellcheck="false" data-tb-highlight="<?= substr(strtolower($tbFile), -4) === '.css' ? 'css' : 'php' ?>" placeholder="<?= e($tbContent === null ? t('themebuilder_new_file') : '') ?>"<?= $tbBuiltin ? ' readonly' : '' ?>><?= e($tbContent ?? '') ?></textarea>
                    </div>
                    <?php if (!$tbBuiltin): ?><p><button type="submit" class="btn-secondary"><?= e(t('themebuilder_save')) ?></button></p><?php endif; ?>
                    <p class="hint"><?= e(t('themebuilder_save_hint')) ?></p>
                </form>
    <script>
    /* Theme-Werkstatt: leichtes Syntax-Highlighting als Overlay ueber dem
       Textfeld (Textarea bleibt das Eingabefeld und schickt den Rohtext ab).
       Nur PHP- und CSS-Dateien, keine externe Bibliothek. */
    (function () {
        var ta = document.querySelector('[data-tb-highlight]');
        if (!ta) return;
        var pre = document.querySelector('.tb-highlight code');
        var wrap = ta.closest('.tb-editor-wrap');
        if (!pre || !wrap) return;
        var lang = ta.getAttribute('data-tb-highlight') === 'css' ? 'css' : 'php';
        /* Nur die Hoehe merken (localStorage): einmal gezogen, bleibt sie - auch
           nach Speichern, Seitenwechsel und Browser-Neustart. Die Breite bleibt
           immer volle Breite (resize: vertical) - eine gespeicherte kleine
           Breite wuerde sich sonst selbst einklemmen und kein Wachsen mehr erlauben. */
        var sizeKey = 'ww-tb-editor-height';
        var restoredSize = false;
        try {
            localStorage.removeItem('ww-tb-editor-size');
            var savedH = parseInt(localStorage.getItem(sizeKey) || '', 10);
            if (savedH >= 120) { ta.style.height = savedH + 'px'; restoredSize = true; }
        } catch (e) {}
        function syncWrap() {
            if (ta.offsetHeight > 0) wrap.style.height = ta.offsetHeight + 'px';
        }
        function saveSize() {
            syncWrap();
            if (ta.offsetHeight > 0) { try { localStorage.setItem(sizeKey, String(Math.round(ta.offsetHeight))); } catch (e) {} }
        }
        if (typeof ResizeObserver !== 'undefined') {
            var sizeObserver = new ResizeObserver(function () { syncWrap(); if (restoredSize) { restoredSize = false; return; } saveSize(); });
            sizeObserver.observe(ta);
        } else {
            window.addEventListener('resize', saveSize);
        }
        window.addEventListener('beforeunload', saveSize);
        function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
        function span(cls, text) { return '<span class="hl-' + cls + '">' + esc(text) + '</span>'; }
        var KEYWORDS = {};
        ('function return if elseif else foreach as while do for echo print include include_once require require_once new class extends implements public private protected static const final abstract try catch finally throw switch case default break continue global isset empty unset list array true false null and or xor instanceof fn use namespace declare endfor endforeach endif endwhile endswitch void int string bool float mixed iterable callable self parent clone goto').split(' ').forEach(function (w) { KEYWORDS[w] = 1; });
        function highlightPhp(code) {
            var out = '', i = 0, inPhp = false, rest, m;
            while (i < code.length) {
                if (!inPhp) {
                    var j = code.indexOf('<?', i);
                    if (j === -1) { out += esc(code.slice(i)); break; }
                    out += esc(code.slice(i, j));
                    var tagEnd = j + 2;
                    if (code.charAt(j + 2) === '=') tagEnd = j + 3;
                    else if (code.slice(j, j + 5).toLowerCase() === '<?php') tagEnd = j + 5;
                    out += span('tag', code.slice(j, tagEnd));
                    i = tagEnd; inPhp = true; continue;
                }
                rest = code.slice(i);
                if (rest.slice(0, 2) === '?>') { out += span('tag', '?>'); i += 2; inPhp = false; continue; }
                m = rest.match(/^\/\/[^\n]*|^#[^\n]*|^\/\*[\s\S]*?\*\//);
                if (m) { out += span('com', m[0]); i += m[0].length; continue; }
                m = rest.match(/^'(?:\\.|[^'\\])*'|^"(?:\\.|[^"\\])*"/);
                if (m) { out += span('str', m[0]); i += m[0].length; continue; }
                m = rest.match(/^\$[A-Za-z_][A-Za-z0-9_]*/);
                if (m) { out += span('var', m[0]); i += m[0].length; continue; }
                m = rest.match(/^\d+(?:\.\d+)?/);
                if (m) { out += span('num', m[0]); i += m[0].length; continue; }
                m = rest.match(/^[A-Za-z_][A-Za-z0-9_]*/);
                if (m) {
                    var word = m[0];
                    var after = rest.slice(word.length).match(/^\s*\(/);
                    if (KEYWORDS[word]) out += span('kw', word);
                    else if (after) out += span('fn', word);
                    else out += esc(word);
                    i += word.length; continue;
                }
                out += esc(code.charAt(i)); i++;
            }
            return out;
        }
        function highlightCss(code) {
            var out = '', i = 0, depth = 0, rest, m;
            while (i < code.length) {
                rest = code.slice(i);
                m = rest.match(/^\/\*[\s\S]*?\*\//);
                if (m) { out += span('com', m[0]); i += m[0].length; continue; }
                m = rest.match(/^'(?:\\.|[^'\\])*'|^"(?:\\.|[^"\\])*"/);
                if (m) { out += span('str', m[0]); i += m[0].length; continue; }
                m = rest.match(/^@[A-Za-z-]+/);
                if (m) { out += span('at', m[0]); i += m[0].length; continue; }
                m = rest.match(/^#[0-9a-fA-F]{3,8}\b/);
                if (m && depth > 0) { out += span('num', m[0]); i += m[0].length; continue; }
                var ch = code.charAt(i);
                if (ch === '{') { depth++; out += esc(ch); i++; continue; }
                if (ch === '}') { if (depth > 0) depth--; out += esc(ch); i++; continue; }
                m = rest.match(/^-?\d+(?:\.\d+)?(?:[a-z%]+)?/i);
                if (m && depth > 0) { out += span('num', m[0]); i += m[0].length; continue; }
                m = rest.match(/^-{0,2}[A-Za-z_][A-Za-z0-9_-]*/);
                if (m) {
                    var word = m[0];
                    var tail = rest.slice(word.length);
                    if (depth > 0 && /^\s*:/.test(tail)) out += span('prop', word);
                    else if (depth === 0) out += span('sel', word);
                    else if (/^\s*\(/.test(tail)) out += span('fn', word);
                    else if (word === 'important') out += span('kw', word);
                    else out += esc(word);
                    i += word.length; continue;
                }
                out += esc(ch); i++;
            }
            return out;
        }
        function sync() {
            var box = pre.parentNode;
            box.scrollTop = ta.scrollTop;
            box.scrollLeft = ta.scrollLeft;
        }
        function render() {
            var html = lang === 'css' ? highlightCss(ta.value) : highlightPhp(ta.value);
            pre.innerHTML = html + (ta.value.slice(-1) === '\n' ? ' ' : '');
            sync();
        }
        ta.addEventListener('input', render);
        ta.addEventListener('scroll', sync);
        ta.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') return;
            e.preventDefault();
            ta.setRangeText('\t', ta.selectionStart, ta.selectionEnd, 'end');
            render();
        });
        wrap.classList.add('tb-hl-on');
        render();
    })();
    </script>            <?php endif; ?>
        </fieldset>
    </section>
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
            var actionsBar = document.querySelector('[data-page-actions]');
            if (actionsBar) {
                actionsBar.classList.toggle('tb-hidden-bar', name === 'themebuilder');
            }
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

        // Sprachen-Tab: Standardsprache automatisch aktiv halten und gegen
        // Deaktivierung sperren; Statustext (Aktiv/Inaktiv) live aktualisieren.
        var defaultLangSelect = document.getElementById('settings_default_lang');
        var langRows = Array.prototype.slice.call(document.querySelectorAll('[data-lang-row]'));
        if (defaultLangSelect && langRows.length) {
            var defaultHint = <?= json_encode(t('default_language_hint'), JSON_UNESCAPED_UNICODE) ?>;
            var syncLanguages = function () {
                var def = defaultLangSelect.value;
                langRows.forEach(function (row) {
                    var code = row.getAttribute('data-lang-row');
                    var isDef = code === def;
                    var cb = row.querySelector('[data-lang-checkbox]');
                    var label = row.querySelector('[data-lang-switch-label]');
                    var badge = row.querySelector('[data-lang-default-badge]');
                    var stateText = row.querySelector('[data-lang-state-text]');
                    row.classList.toggle('is-default', isDef);
                    if (badge) badge.hidden = !isDef;
                    if (cb) {
                        if (isDef) cb.checked = true;
                        cb.disabled = isDef;
                    }
                    if (label) {
                        label.classList.toggle('is-disabled', isDef);
                        label.title = isDef ? defaultHint : '';
                    }
                    if (stateText && cb) {
                        stateText.textContent = cb.checked
                            ? stateText.getAttribute('data-active')
                            : stateText.getAttribute('data-inactive');
                    }
                });
            };
            defaultLangSelect.addEventListener('change', syncLanguages);
            langRows.forEach(function (row) {
                var cb = row.querySelector('[data-lang-checkbox]');
                if (cb) cb.addEventListener('change', syncLanguages);
            });
            syncLanguages();
        }

        var initial = '';
        var rawHash = (window.location.hash || '').replace(/^#(?:tab-|panel-)?/, '').split('/')[0];
        var hash = rawHash === 'tb-edit' ? 'themebuilder' : rawHash;
        if (hash) initial = hash;
        if (rawHash === 'tb-edit' || /[?&]tb_(theme|file)=/.test(window.location.search)) initial = 'themebuilder';
        if (!initial) {
            try { initial = sessionStorage.getItem(storageKey) || ''; } catch (e) {}
        }
        activate(initial || tabs[0].getAttribute('data-settings-tab'), rawHash === 'tb-edit');
        if (rawHash === 'tb-edit') {
            var tbAnchor = document.getElementById('tb-edit');
            if (tbAnchor) { try { tbAnchor.scrollIntoView(); } catch (e) {} }
        }
    })();
    </script>

    <script>
    (function () {
        var bgImage = document.querySelector('.sw-bg-bild');
        var isDark = document.body.classList.contains('dark-mode');
        document.querySelectorAll('[data-bg-opacity]').forEach(function (input) {
            var output = input.closest('.bg-opacity').querySelector('[data-bg-opacity-output]');
            function render() {
                var value = Math.max(0, Math.min(100, parseInt(input.value, 10) || 0));
                if (output) output.textContent = value + ' %';
                if (bgImage && input.getAttribute('data-mode') === (isDark ? 'dark' : 'light')) {
                    bgImage.style.opacity = String(value / 100);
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
                    if (target === 'site_logo') {
                        var clearBtn = document.querySelector('[data-logo-clear]');
                        if (clearBtn) clearBtn.hidden = false;
                        var logoToggle = document.getElementById('site_logo_enabled');
                        if (logoToggle && !logoToggle.checked) logoToggle.checked = true;
                    }
                };
                var formData = new FormData();
                formData.append('file', input.files[0]);
                formData.append('csrf', csrf);
                xhr.send(formData);
            });
        });
        var logoClearBtn = document.querySelector('[data-logo-clear]');
        var logoField = document.getElementById('site_logo');
        if (logoClearBtn && logoField) {
            logoClearBtn.addEventListener('click', function () {
                logoField.value = '';
                var preview = document.querySelector('.bg-preview[data-target="site_logo"]');
                if (preview) {
                    preview.src = '';
                    preview.style.display = 'none';
                }
                logoClearBtn.hidden = true;
            });
        }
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
        var exportButton = document.getElementById('export_custom_palette');
        var importInput = document.getElementById('import_custom_palette');
        var ioStatus = document.getElementById('custom_io_status');
        var textureRange = document.querySelector('[data-texture-strength]');
        var textureOut = document.querySelector('[data-texture-strength-output]');
        var labels = <?= json_encode(available_palettes(), $jsonFlags) ?>;
        var builtInIds = <?= json_encode(array_keys(built_in_palettes()), $jsonFlags) ?>;
        var keys = <?= json_encode(array_keys(custom_color_keys()), $jsonFlags) ?>;
        var alphaKeys = <?= json_encode(custom_color_alpha_keys(), $jsonFlags) ?>;
        var custom = <?= json_encode($customForJs, $jsonFlags) ?>;
        var dark = <?= json_encode(current_dark_mode()) ?>;
        var paletteText = <?= json_encode(t('palette'), $jsonFlags) ?>;
        var lightText = <?= json_encode(t('light'), $jsonFlags) ?>;
        var darkText = <?= json_encode(t('dark'), $jsonFlags) ?>;
        var contrastGoodText = <?= json_encode(t('custom_contrast_good'), $jsonFlags) ?>;
        var contrastMediumText = <?= json_encode(t('custom_contrast_medium'), $jsonFlags) ?>;
        var contrastLowText = <?= json_encode(t('custom_contrast_low'), $jsonFlags) ?>;
        var inheritedBadgeText = <?= json_encode(t('custom_inherited_badge'), $jsonFlags) ?>;
        var inheritedSummaryText = <?= json_encode(t('custom_inherited_summary'), $jsonFlags) ?>;
        var inheritedNoneText = <?= json_encode(t('custom_inherited_none'), $jsonFlags) ?>;
        var contrastLabels = {
            text: <?= json_encode(t('custom_contrast_check_text'), $jsonFlags) ?>,
            link: <?= json_encode(t('custom_contrast_check_link'), $jsonFlags) ?>,
            button: <?= json_encode(t('custom_contrast_check_button'), $jsonFlags) ?>,
            headerText: <?= json_encode(t('custom_contrast_check_header_text'), $jsonFlags) ?>,
            headerLink: <?= json_encode(t('custom_contrast_check_header_link'), $jsonFlags) ?>,
            headerHover: <?= json_encode(t('custom_contrast_check_header_hover'), $jsonFlags) ?>,
            headerActive: <?= json_encode(t('custom_contrast_check_header_active'), $jsonFlags) ?>
        };
        var exportOkText = <?= json_encode(t('custom_palette_exported'), $jsonFlags) ?>;
        var importOkText = <?= json_encode(t('custom_palette_imported'), $jsonFlags) ?>;
        var importErrText = <?= json_encode(t('custom_palette_import_error'), $jsonFlags) ?>;
        var info = document.querySelector('.admin-theme-info');
        var inputs = Array.prototype.slice.call(document.querySelectorAll('input[type="color"][name^="custom_"]'));
        var hexInputs = Array.prototype.slice.call(document.querySelectorAll('input[type="text"][data-hex-group]'));
        var transparentBoxes = Array.prototype.slice.call(document.querySelectorAll('input[type="checkbox"][data-transparent-group]'));
        var alphaInputs = Array.prototype.slice.call(document.querySelectorAll('input[type="range"][data-alpha-group]'));
        var resetOneButtons = Array.prototype.slice.call(document.querySelectorAll('button[data-reset-group]'));
        var weightSelects = Array.prototype.slice.call(document.querySelectorAll('select[data-weight-group]'));
        var weightCssMap = { medium: '500', semibold: '600', bold: '700' };
        var headerFontCssMap = <?= json_encode(header_font_family_options(), $jsonFlags) ?>;
        var headerFontBaseMap = {"": {"base": 100}, "arial": {"base": 100}, "georgia": {"base": 100}, "verdana": {"base": 100}, "courier": {"base": 100}, "cinzel": {"base": 110}, "marcellus": {"base": 105}, "cormorant": {"base": 110}, "italiana": {"base": 115}, "greatvibes": {"base": 150}, "metalmania": {"base": 100}};
        var headerFontSelects = Array.prototype.slice.call(document.querySelectorAll('select[data-header-font-group]'));
        var headerSizeInputs = Array.prototype.slice.call(document.querySelectorAll('input[data-header-font-size-group]'));
        var headerSpacingInputs = Array.prototype.slice.call(document.querySelectorAll('input[data-header-letter-spacing-group]'));
        var shadowColorInputs = Array.prototype.slice.call(document.querySelectorAll('input[data-shadow-color-group]'));
        var shadowHexInputs = Array.prototype.slice.call(document.querySelectorAll('input[data-shadow-hex-group]'));
        var shadowRangeInputs = Array.prototype.slice.call(document.querySelectorAll('input[data-shadow-range-group]'));
        var shadowInsetBoxes = Array.prototype.slice.call(document.querySelectorAll('input[data-shadow-inset-group]'));
        var shadowBottomBoxes = Array.prototype.slice.call(document.querySelectorAll('input[data-shadow-bottom-group]'));
        var shadowResetButtons = Array.prototype.slice.call(document.querySelectorAll('button[data-shadow-reset]'));


        function showIoStatus(msg, isError) {
            if (!ioStatus) return;
            ioStatus.textContent = msg;
            ioStatus.classList.toggle('is-error', !!isError);
            ioStatus.hidden = !msg;
        }

        function parseName(name) {
            var match = name.match(/^custom_(light|dark)\[([a-z_]+)\]$/);
            return match ? { mode: match[1], key: match[2] } : null;
        }

        function groupName(mode) { return mode.indexOf('custom_') === 0 ? mode : 'custom_' + mode; }
        function shortMode(group) { return group.replace(/^custom_/, ''); }

        function boxFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('input[type="checkbox"][data-transparent-group="' + g + '"][data-transparent-key="' + key + '"]');
        }

        function alphaFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('input[type="range"][data-alpha-group="' + g + '"][data-alpha-key="' + key + '"]');
        }

        function hexFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('input[type="text"][data-hex-group="' + g + '"][data-hex-key="' + key + '"]');
        }

        function overrideInputFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('input[type="hidden"][data-override-input="' + g + ':' + key + '"]');
        }

        function itemFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('[data-color-item][data-item-mode="' + g + '"][data-item-key="' + key + '"]');
        }

        function resetBtnFor(mode, key) {
            var g = groupName(mode);
            return document.querySelector('button[data-reset-group="' + g + '"][data-reset-key="' + key + '"]');
        }

        function setItemOverrideState(mode, key, isOverride, isTransparent) {
            var ov = overrideInputFor(mode, key);
            if (ov) ov.value = (isOverride && !isTransparent) ? '1' : '0';
            var item = itemFor(mode, key);
            if (item) {
                item.classList.toggle('is-override', !!isOverride);
                item.classList.toggle('is-inherited', !isOverride);
            }
            var rb = resetBtnFor(mode, key);
            if (rb) rb.hidden = !isOverride;
            updateInheritedSummary();
        }

        function setAlphaLabel(range) {
            if (!range) return;
            var wrap = range.closest('.custom-color-alpha');
            var label = wrap ? wrap.querySelector('[data-alpha-value]') : null;
            if (label) label.textContent = range.value + ' %';
        }

        function formatValue(hex, alpha) {
            hex = cssHex(hex) || hex;
            alpha = Math.max(0, Math.min(100, parseInt(alpha, 10) || 0));
            if (alpha <= 0) return 'transparent';
            if (alpha >= 100) return hex;
            var m = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/.exec(hex);
            if (!m) return hex;
            return 'rgba(' + parseInt(m[1], 16) + ', ' + parseInt(m[2], 16) + ', ' + parseInt(m[3], 16) + ', ' + (alpha / 100).toFixed(2) + ')';
        }

        function splitValue(value) {
            value = (value || '').trim().toLowerCase();
            if (!value) return { hex: '', alpha: 100, transparent: false };
            if (value === 'transparent') return { hex: '', alpha: 0, transparent: true };
            var hx = cssHex(value);
            var rgb = value.match(/rgba\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)[,\s]+([0-9]*\.?[0-9]+)\s*\)/);
            if (rgb) {
                var a = Math.max(0, Math.min(1, parseFloat(rgb[4])));
                var pct = Math.round(a * 100);
                return { hex: hx, alpha: pct, transparent: pct <= 0 };
            }
            return { hex: hx, alpha: 100, transparent: false };
        }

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
            document.body.style.removeProperty('--header-font-family');
            document.body.style.removeProperty('--header-link-faux-shadow');
            document.body.style.removeProperty('--header-shadow');
            document.body.style.removeProperty('--header-shadow-clip');
        }

        // Header-Schatten: Werte wie im Server (Blur 16 px, Spread 0, Deckkraft 0 = aus).
        function shadowVal(mode, key, def) {
            var g = custom[mode] || {};
            return (Object.prototype.hasOwnProperty.call(g, key) && g[key] !== '' && g[key] !== null) ? g[key] : def;
        }

        function shadowCss(mode) {
            var opacity = Math.max(0, Math.min(100, parseInt(shadowVal(mode, 'header_shadow_opacity', 0), 10) || 0));
            if (opacity <= 0) return '';
            var color = cssHex(shadowVal(mode, 'header_shadow_color', '#000000')) || '#000000';
            var blur = Math.max(0, Math.min(80, parseInt(shadowVal(mode, 'header_shadow_blur', 16), 10) || 0));
            var spread = Math.max(-40, Math.min(80, parseInt(shadowVal(mode, 'header_shadow_spread', 0), 10) || 0));
            var inset = String(shadowVal(mode, 'header_shadow_inset', '')) === '1';
            var m = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/.exec(color);
            var rgba = m ? 'rgba(' + parseInt(m[1], 16) + ', ' + parseInt(m[2], 16) + ', ' + parseInt(m[3], 16) + ', ' + (opacity / 100).toFixed(2) + ')' : color;
            return (inset ? 'inset ' : '') + '0 0 ' + blur + 'px ' + spread + 'px ' + rgba;
        }

        // "Nur unten" schneidet den Schatten per clip-path am Header-Rand ab;
        // bei Inset-Schatten liegt er innen und bleibt rundum sichtbar.
        function shadowClipCss(mode) {
            var opacity = Math.max(0, Math.min(100, parseInt(shadowVal(mode, 'header_shadow_opacity', 0), 10) || 0));
            if (opacity <= 0) return '';
            if (String(shadowVal(mode, 'header_shadow_inset', '')) === '1') return '';
            return String(shadowVal(mode, 'header_shadow_bottom', '')) === '1' ? 'inset(0 0 -100vh 0 round var(--header-shadow-clip-radius, 0px) var(--header-shadow-clip-radius, 0px) 0 0)' : '';
        }

        function applyShadowVar(mode) {
            if (select.value !== 'eigene' || ((mode === 'dark') !== dark)) return;
            var css = shadowCss(mode);
            if (css) {
                document.body.style.setProperty('--header-shadow', css);
            } else {
                document.body.style.removeProperty('--header-shadow');
            }
            var clip = shadowClipCss(mode);
            if (clip) {
                document.body.style.setProperty('--header-shadow-clip', clip);
            } else {
                document.body.style.removeProperty('--header-shadow-clip');
            }
        }

        // Bei Inset ist "Nur unten" wirkungslos: Kästchen sperren und leeren.
        function syncShadowFlags(mode) {
            var inset = String(shadowVal(mode, 'header_shadow_inset', '')) === '1';
            shadowBottomBoxes.forEach(function (box) {
                if (shortMode(box.getAttribute('data-shadow-bottom-group') || '') !== mode) return;
                if (inset) {
                    box.checked = false;
                    box.disabled = true;
                    if (custom[mode]) delete custom[mode].header_shadow_bottom;
                } else {
                    box.disabled = false;
                }
            });
        }

        function syncShadowItem(mode) {
            var item = document.querySelector('[data-shadow-item][data-shadow-mode="custom_' + mode + '"]');
            if (!item) return;
            var opacity = parseInt(shadowVal(mode, 'header_shadow_opacity', 0), 10) || 0;
            item.classList.toggle('is-override', opacity > 0);
            item.classList.toggle('is-inherited', opacity <= 0);
            var btn = item.querySelector('[data-shadow-reset]');
            if (btn) btn.hidden = opacity <= 0;
        }

        function updateShadowOutputs(mode) {
            shadowRangeInputs.forEach(function (inp) {
                if (shortMode(inp.getAttribute('data-shadow-range-group') || '') !== mode) return;
                var key = inp.getAttribute('data-shadow-range-key') || '';
                var out = document.querySelector('[data-shadow-output="custom_' + mode + ':' + key + '"]');
                if (out) out.textContent = inp.value + (key === 'header_shadow_opacity' ? ' %' : ' px');
            });
        }

        function setShadowInputs(mode) {
            var group = 'custom_' + mode;
            var color = cssHex(shadowVal(mode, 'header_shadow_color', '#000000')) || '#000000';
            var blur = Math.max(0, Math.min(80, parseInt(shadowVal(mode, 'header_shadow_blur', 16), 10) || 0));
            var spread = Math.max(-40, Math.min(80, parseInt(shadowVal(mode, 'header_shadow_spread', 0), 10) || 0));
            var opacity = Math.max(0, Math.min(100, parseInt(shadowVal(mode, 'header_shadow_opacity', 0), 10) || 0));
            var inset = String(shadowVal(mode, 'header_shadow_inset', '')) === '1';
            var cInp = document.querySelector('input[data-shadow-color-group="' + group + '"]');
            var hx = document.querySelector('input[data-shadow-hex-group="' + group + '"]');
            if (cInp) cInp.value = color;
            if (hx) { hx.value = color; hx.classList.remove('is-invalid'); }
            shadowRangeInputs.forEach(function (inp) {
                if (shortMode(inp.getAttribute('data-shadow-range-group') || '') !== mode) return;
                var key = inp.getAttribute('data-shadow-range-key');
                if (key === 'header_shadow_blur') inp.value = String(blur);
                else if (key === 'header_shadow_spread') inp.value = String(spread);
                else if (key === 'header_shadow_opacity') inp.value = String(opacity);
            });
            shadowInsetBoxes.forEach(function (box) {
                if (shortMode(box.getAttribute('data-shadow-inset-group') || '') === mode) box.checked = inset;
            });
            shadowBottomBoxes.forEach(function (box) {
                if (shortMode(box.getAttribute('data-shadow-bottom-group') || '') === mode) {
                    box.checked = String(shadowVal(mode, 'header_shadow_bottom', '')) === '1';
                }
            });
            syncShadowFlags(mode);
            updateShadowOutputs(mode);
            syncShadowItem(mode);
        }

        function applyVar(key, value) {
            document.body.style.setProperty(varName(key), value);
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
            var val = cssHex(getComputedStyle(document.body).getPropertyValue(varName(key)));
            if (!val && key === 'link_color') {
                val = cssHex(getComputedStyle(document.body).getPropertyValue('--accent-color'));
            }
            return val;
        }

        // Helligkeit & Kontrast nach WCAG 2.1
        function hexToRgb(hex) {
            hex = cssHex(hex);
            if (!hex) return null;
            return [
                parseInt(hex.slice(1, 3), 16),
                parseInt(hex.slice(3, 5), 16),
                parseInt(hex.slice(5, 7), 16)
            ];
        }
        function luminance(hex) {
            var rgb = hexToRgb(hex);
            if (!rgb) return 0;
            var srgb = rgb.map(function (v) {
                v = v / 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * srgb[0] + 0.7152 * srgb[1] + 0.0722 * srgb[2];
        }
        function contrastRatio(c1, c2) {
            var l1 = luminance(c1);
            var l2 = luminance(c2);
            var hi = Math.max(l1, l2);
            var lo = Math.min(l1, l2);
            return (hi + 0.05) / (lo + 0.05);
        }

        function compositeOver(raw, bgHex) {
            var bg = hexToRgb(bgHex) || [255, 255, 255];
            var v = (raw || '').trim().toLowerCase();
            if (!v || v === 'transparent') return bgHex;
            var sp = splitValue(v);
            if (!sp.hex) return bgHex;
            var a = sp.transparent ? 0 : Math.max(0, Math.min(1, sp.alpha / 100));
            if (a >= 1) return sp.hex;
            var fg = hexToRgb(sp.hex);
            if (!fg) return bgHex;
            var out = [0, 1, 2].map(function (i) {
                return Math.round(fg[i] * a + bg[i] * (1 - a));
            });
            return '#' + out.map(function (n) {
                return ('0' + n.toString(16)).slice(-2);
            }).join('');
        }

        function resolveModeRaw(mode, key, baseCache) {
            var grp = custom[mode] || {};
            var raw = grp[key];
            if (raw) return raw;
            if (key === 'header_bg') return resolveModeRaw(mode, 'bg_secondary', baseCache);
            if (key === 'header_text') return resolveModeRaw(mode, 'text_primary', baseCache);
            if (key === 'header_link') return resolveModeRaw(mode, 'text_secondary', baseCache);
            if (key === 'header_link_hover') return resolveModeRaw(mode, 'accent_color', baseCache);
            if (key === 'header_link_active') return resolveModeRaw(mode, 'accent_color', baseCache);
            if (key === 'link_color') return resolveModeRaw(mode, 'accent_color', baseCache);
            return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : '';
        }

        function resolveModeColor(mode, key, baseCache) {
            var grp = custom[mode] || {};
            var raw = grp[key];
            if (raw && raw !== 'transparent') {
                var sp = splitValue(raw);
                if (sp.hex) return sp.hex;
            }
            if (raw === 'transparent' && key === 'bg_primary') {
                return resolveModeColor(mode, 'bg_base', baseCache);
            }
            if (key === 'link_color') {
                return resolveModeColor(mode, 'accent_color', baseCache);
            }
            if (key === 'header_bg') {
                return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : resolveModeColor(mode, 'bg_secondary', baseCache);
            }
            if (key === 'header_text') {
                return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : resolveModeColor(mode, 'text_primary', baseCache);
            }
            if (key === 'header_link') {
                return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : resolveModeColor(mode, 'text_secondary', baseCache);
            }
            if (key === 'header_link_hover' || key === 'header_link_active') {
                return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : resolveModeColor(mode, 'accent_color', baseCache);
            }
            return (baseCache[mode] && baseCache[mode][key]) ? baseCache[mode][key] : '#888888';
        }

        function updateInheritedSummary() {
            var baseName = labels[base()] || base();
            ['light', 'dark'].forEach(function (mode) {
                var groupKey = 'custom_' + mode;
                var el = document.querySelector('[data-inherited-summary="' + groupKey + '"]');
                if (!el) return;
                var items = document.querySelectorAll('.custom-color-item[data-item-mode="' + groupKey + '"]');
                var total = items.length;
                var inherited = 0;
                items.forEach(function (item) {
                    if (item.classList.contains('is-inherited')) inherited++;
                });
                if (inherited === 0) {
                    el.textContent = inheritedNoneText.replace('{total}', String(total));
                } else {
                    el.textContent = inheritedSummaryText
                        .replace('{count}', String(inherited))
                        .replace('{total}', String(total))
                        .replace('{base}', baseName);
                }
            });
        }

        var cachedBaseName = '';
        var cachedBaseColors = { light: {}, dark: {} };

        function getBaseColors() {
            var b = base();
            if (cachedBaseName !== b) {
                cachedBaseColors = readWorld(b);
                cachedBaseName = b;
            }
            return cachedBaseColors;
        }

        function updatePreviews() {
            var bc = getBaseColors();
            ['light', 'dark'].forEach(function (mode) {
                var surface = document.querySelector('[data-preview-surface="' + mode + '"]');
                var badge = document.querySelector('[data-contrast-mode="' + mode + '"]');
                if (!surface) return;
                var grp = custom[mode] || {};
                var bgBase = resolveModeColor(mode, 'bg_base', bc);
                var bgPrimary = grp.bg_primary ? grp.bg_primary : resolveModeColor(mode, 'bg_primary', bc);
                var bgSec = grp.bg_secondary ? grp.bg_secondary : resolveModeColor(mode, 'bg_secondary', bc);
                var border = grp.border_color ? grp.border_color : resolveModeColor(mode, 'border_color', bc);
                var text = resolveModeColor(mode, 'text_primary', bc);
                var accent = grp.accent_color ? grp.accent_color : resolveModeColor(mode, 'accent_color', bc);
                var onAccent = resolveModeColor(mode, 'on_accent', bc);
                var link = resolveModeColor(mode, 'link_color', bc);
                var codeBg = grp.code_bg ? grp.code_bg : resolveModeColor(mode, 'code_bg', bc);
                var ok = resolveModeColor(mode, 'success_color', bc);
                var err = resolveModeColor(mode, 'danger_color', bc);

                surface.style.setProperty('--pv-bg-base', bgBase);
                surface.style.setProperty('--pv-bg-primary', bgPrimary);
                surface.style.setProperty('--pv-bg-secondary', bgSec);
                surface.style.setProperty('--pv-border', border);
                surface.style.setProperty('--pv-text', text);
                surface.style.setProperty('--pv-accent', accent);
                surface.style.setProperty('--pv-on-accent', onAccent);
                surface.style.setProperty('--pv-link', link);
                surface.style.setProperty('--pv-code-bg', codeBg);
                surface.style.setProperty('--pv-ok', ok);
                surface.style.setProperty('--pv-err', err);

                if (badge) {
                    var pageHex = compositeOver(resolveModeRaw(mode, 'bg_primary', bc), bgBase);
                    var panelHex = compositeOver(resolveModeRaw(mode, 'bg_secondary', bc), pageHex);
                    var accentHex = compositeOver(resolveModeRaw(mode, 'accent_color', bc), panelHex);
                    var headerBgHex = compositeOver(resolveModeRaw(mode, 'header_bg', bc), pageHex);
                    var headerNavRaw = (custom[mode] && custom[mode].header_nav_bg) ? custom[mode].header_nav_bg : '';
                    var headerNavHex = headerNavRaw ? compositeOver(headerNavRaw, headerBgHex) : headerBgHex;
                    var hoverBgHex = compositeOver(resolveModeRaw(mode, 'bg_hover', bc), headerNavHex);
                    var activeBgHex = compositeOver(resolveModeRaw(mode, 'bg_active', bc), headerNavHex);

                    var hText = resolveModeColor(mode, 'header_text', bc);
                    var hLink = resolveModeColor(mode, 'header_link', bc);
                    var hHover = resolveModeColor(mode, 'header_link_hover', bc);
                    var hActive = resolveModeColor(mode, 'header_link_active', bc);

                    var pairs = [
                        { label: contrastLabels.text, ratio: contrastRatio(text, panelHex) },
                        { label: contrastLabels.link, ratio: contrastRatio(link, panelHex) },
                        { label: contrastLabels.button, ratio: contrastRatio(onAccent, accentHex) },
                        { label: contrastLabels.headerText, ratio: contrastRatio(hText, headerBgHex) },
                        { label: contrastLabels.headerLink, ratio: contrastRatio(hLink, headerNavHex) },
                        { label: contrastLabels.headerHover, ratio: contrastRatio(hHover, hoverBgHex) },
                        { label: contrastLabels.headerActive, ratio: contrastRatio(hActive, activeBgHex) }
                    ];
                    var worstPair = pairs[0];
                    pairs.forEach(function (p) {
                        if (p.ratio < worstPair.ratio) worstPair = p;
                    });
                    var worst = worstPair.ratio;
                    var level = worst >= 4.5 ? 'good' : (worst >= 3.0 ? 'medium' : 'low');
                    var label = worst >= 4.5 ? contrastGoodText : (worst >= 3.0 ? contrastMediumText : contrastLowText);
                    badge.className = 'custom-preview-contrast is-' + level;
                    badge.textContent = label + ' (' + worst.toFixed(1) + ':1)';
                    badge.title = pairs.map(function (p) {
                        return p.label + ': ' + p.ratio.toFixed(2) + ':1';
                    }).join(' · ');

                    var warnEl = document.querySelector('[data-contrast-warn="' + mode + '"]');
                    if (warnEl) {
                        var failing = pairs.filter(function (p) { return p.ratio < 4.5; });
                        if (failing.length === 0) {
                            warnEl.hidden = true;
                            warnEl.textContent = '';
                            warnEl.className = 'custom-preview-warn';
                        } else {
                            warnEl.hidden = false;
                            warnEl.className = 'custom-preview-warn' + (worst < 3.0 ? ' is-low' : '');
                            warnEl.textContent = '⚠ ' + failing.map(function (p) {
                                return p.label + ' ' + p.ratio.toFixed(1) + ':1';
                            }).join(' · ');
                        }
                    }
                }
            });
        }

        // Felder ohne eigene Farbe zeigen den Wert der gerade aktiven Vorlage.
        // Transparent gestellte Felder behalten ihre zuletzt gewaehlte Farbe.
        function syncInputsFromBase() {
            var bc = getBaseColors();
            var baseName = labels[base()] || base();
            var badgeTitle = inheritedBadgeText.replace('{base}', baseName);
            headerSizeInputs.forEach(function (inp) {
                var mode = shortMode(inp.getAttribute('data-header-font-size-group') || '');
                var v = (custom[mode] && custom[mode].header_font_size) ? parseInt(custom[mode].header_font_size, 10) : 100;
                inp.value = String(Math.max(80, Math.min(150, isNaN(v) ? 100 : v)));
                var out = inp.closest('.custom-color-item').querySelector('[data-header-font-size-output]'); if (out) out.textContent = headerEffective(mode, inp.value) + ' %';
            });
            headerSpacingInputs.forEach(function (inp) {
                var mode = shortMode(inp.getAttribute('data-header-letter-spacing-group') || '');
                var v = (custom[mode] && custom[mode].header_letter_spacing) ? parseInt(custom[mode].header_letter_spacing, 10) : 0;
                inp.value = String(Math.max(-5, Math.min(30, isNaN(v) ? 0 : v)));
                var out = inp.closest('.custom-color-item').querySelector('[data-header-letter-spacing-output]'); if (out) out.textContent = (parseInt(inp.value,10)/100).toString().replace(/0$/, '') + 'em';
            });
            inputs.forEach(function (input) {
                var match = parseName(input.name);
                if (!match) return;
                var box = boxFor(match.mode, match.key);
                var item = itemFor(match.mode, match.key);
                var src = item ? item.querySelector('[data-source-label]') : null;
                if (input.getAttribute('data-override') === '1' || (box && box.checked)) return;
                var value = (bc[match.mode] && bc[match.mode][match.key]) ? bc[match.mode][match.key] : '';
                if (value) {
                    input.value = value;
                    var hx = hexFor(match.mode, match.key);
                    if (hx) hx.value = value;
                }
                if (src) {
                    src.textContent = '↳ ' + baseName + (value ? ' · ' + value : '');
                    src.title = badgeTitle + (value ? ' (' + value + ')' : '');
                }
            });
            updateInheritedSummary();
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
                    if (key.indexOf('header_shadow_') === 0) return;
                    applyVar(key, group[key]);
                });
                applyShadowVar(dark ? 'dark' : 'light');
            }
            if (textureRange) {
                var tVal = Math.max(25, Math.min(300, parseInt(textureRange.value, 10) || 100));
                document.body.style.setProperty('--textur-staerke', String(tVal / 100));
                if (textureOut) textureOut.textContent = tVal + ' %';
            }

            if (details) {
                details.hidden = (palette !== 'eigene');
                if (palette === 'eigene' && detailsStored !== '0') details.open = true;
            }
            if (info) {
                var name = labels[palette] || palette;
                if (palette === 'eigene') {
                    name += ' (' + (labels[base()] || base()) + ')';
                }
                info.textContent = paletteText + ': ' + name + ' · ' + (dark ? darkText : lightText);
            }
            if (palette === 'eigene') {
                syncInputsFromBase();
                updatePreviews();
            }
        }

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
            if (storedStyle) {
                document.body.setAttribute('style', storedStyle);
            } else {
                document.body.removeAttribute('style');
            }
            return result;
        }

        function fillInputs(values) {
            headerSizeInputs.forEach(function (inp) {
                var mode = shortMode(inp.getAttribute('data-header-font-size-group') || '');
                var v = (values[mode] && values[mode].header_font_size) ? parseInt(values[mode].header_font_size, 10) : 100;
                inp.value = String(Math.max(80, Math.min(150, isNaN(v) ? 100 : v)));
            });
            headerSpacingInputs.forEach(function (inp) {
                var mode = shortMode(inp.getAttribute('data-header-letter-spacing-group') || '');
                var v = (values[mode] && values[mode].header_letter_spacing) ? parseInt(values[mode].header_letter_spacing, 10) : 0;
                inp.value = String(Math.max(-5, Math.min(30, isNaN(v) ? 0 : v)));
            });
            headerFontSelects.forEach(function (sel) {
                var mode = shortMode(sel.getAttribute('data-header-font-group') || '');
                var val = (values[mode] && values[mode].header_font_family) ? values[mode].header_font_family : '';
                sel.value = headerFontCssMap[val] ? val : '';
                sel.style.fontFamily = headerFontCssMap[sel.value] || '';
            });
            inputs.forEach(function (input) {
                var match = parseName(input.name);
                if (!match) return;
                var raw = (values[match.mode] && values[match.mode][match.key]) ? String(values[match.mode][match.key]) : '';
                var box = boxFor(match.mode, match.key);
                var range = alphaFor(match.mode, match.key);
                var hx = hexFor(match.mode, match.key);
                if (!raw) {
                    input.setAttribute('data-override', '0');
                    input.classList.remove('is-transparent');
                    if (box) box.checked = false;
                    if (range) { range.value = '100'; setAlphaLabel(range); }
                    if (hx) hx.value = '';
                    setItemOverrideState(match.mode, match.key, false, false);
                    return;
                }
                var sp = splitValue(raw);
                if (sp.transparent) {
                    if (box) box.checked = true;
                    input.setAttribute('data-override', '0');
                    input.classList.add('is-transparent');
                    if (range) { range.value = '0'; setAlphaLabel(range); }
                    if (hx) hx.value = '';
                    setItemOverrideState(match.mode, match.key, true, true);
                    return;
                }
                if (sp.hex) {
                    input.value = sp.hex;
                    if (hx) hx.value = sp.hex;
                    input.setAttribute('data-override', '1');
                    input.classList.remove('is-transparent');
                    if (box) box.checked = false;
                    if (range) {
                        range.value = String(sp.alpha);
                        range.dataset.lastAlpha = String(sp.alpha);
                        setAlphaLabel(range);
                    }
                    setItemOverrideState(match.mode, match.key, true, false);
                }
            });
            setShadowInputs('light');
            setShadowInputs('dark');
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
                fillInputs(custom);
                apply('eigene');
            });
        }

        if (exportButton) {
            exportButton.addEventListener('click', function () {
                var payload = {
                    format: 'wikiwise-palette-v1',
                    base: base(),
                    texture_strength: textureRange ? (parseInt(textureRange.value, 10) || 100) : 100,
                    light: custom.light || {},
                    dark: custom.dark || {}
                };
                var blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'wikiwise-palette-' + base() + '.json';
                document.body.appendChild(link);
                link.click();
                setTimeout(function () {
                    URL.revokeObjectURL(link.href);
                    link.remove();
                }, 250);
                showIoStatus(exportOkText, false);
            });
        }

        if (importInput) {
            importInput.addEventListener('change', function () {
                var file = importInput.files && importInput.files[0];
                importInput.value = '';
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function () {
                    try {
                        var data = JSON.parse(String(reader.result || ''));
                        if (!data || typeof data !== 'object') throw new Error('invalid');
                        var nextLight = {};
                        var nextDark = {};
                        [['light', nextLight], ['dark', nextDark]].forEach(function (pair) {
                            var src = data[pair[0]];
                            if (!src || typeof src !== 'object') return;
                            keys.forEach(function (key) {
                                var v = src[key];
                                if (typeof v !== 'string') return;
                                v = v.trim().toLowerCase();
                                if (v === 'transparent') {
                                    pair[1][key] = 'transparent';
                                    return;
                                }
                                var sp = splitValue(v);
                                if (!sp.hex) return;
                                if (alphaKeys.indexOf(key) !== -1) {
                                    pair[1][key] = formatValue(sp.hex, sp.alpha);
                                } else {
                                    pair[1][key] = sp.hex;
                                }
                            });
                        });
                        if (typeof data.base === 'string' && builtInIds.indexOf(data.base) !== -1 && baseSelect) {
                            baseSelect.value = data.base;
                            cachedBaseName = '';
                        }
                        if (typeof data.texture_strength === 'number' && textureRange) {
                            var ts = Math.max(25, Math.min(300, Math.round(data.texture_strength)));
                            textureRange.value = String(ts);
                            if (textureOut) textureOut.textContent = ts + ' %';
                        }
                        [['light', nextLight], ['dark', nextDark]].forEach(function (pair) {
                            var src = data[pair[0]];
                            if (!src || typeof src !== 'object') return;
                            var fv = typeof src.header_font_family === 'string' ? src.header_font_family.trim().toLowerCase() : '';
                            if (headerFontCssMap[fv]) pair[1].header_font_family = fv;
                            if (typeof src.header_font_size === 'number') { var sv = Math.max(80, Math.min(150, Math.round(src.header_font_size))); if (sv !== 100) pair[1].header_font_size = sv; }
                            if (typeof src.header_letter_spacing === 'number') { var lv = Math.max(-5, Math.min(30, Math.round(src.header_letter_spacing))); if (lv !== 0) pair[1].header_letter_spacing = lv; }
                            var shOpacity = Math.max(0, Math.min(100, parseInt(src.header_shadow_opacity, 10) || 0));
                            if (shOpacity > 0) {
                                pair[1].header_shadow_color = cssHex(typeof src.header_shadow_color === 'string' ? src.header_shadow_color : '') || '#000000';
                                pair[1].header_shadow_blur = Math.max(0, Math.min(80, parseInt(src.header_shadow_blur, 10) || 0));
                                pair[1].header_shadow_spread = Math.max(-40, Math.min(80, parseInt(src.header_shadow_spread, 10) || 0));
                                pair[1].header_shadow_opacity = shOpacity;
                                if (src.header_shadow_inset === '1' || src.header_shadow_inset === 1 || src.header_shadow_inset === true) {
                                    pair[1].header_shadow_inset = '1';
                                } else if (src.header_shadow_bottom === '1' || src.header_shadow_bottom === 1 || src.header_shadow_bottom === true) {
                                    pair[1].header_shadow_bottom = '1';
                                }
                            }
                        });
                        custom = { light: nextLight, dark: nextDark };
                        fillInputs(custom);
                        select.value = 'eigene';
                        apply('eigene');
                        showIoStatus(importOkText, false);
                    } catch (e) {
                        showIoStatus(importErrText, true);
                    }
                };
                reader.onerror = function () { showIoStatus(importErrText, true); };
                reader.readAsText(file);
            });
        }

        headerFontSelects.forEach(function (sel) {
            sel.addEventListener('change', function () {
                var mode = shortMode(sel.getAttribute('data-header-font-group') || '');
                if (!mode) return;
                if (!custom[mode]) custom[mode] = {};
                var cssVal = headerFontCssMap[sel.value] || '';
                sel.style.fontFamily = cssVal;
                if (sel.value) {
                    custom[mode].header_font_family = sel.value;
                } else {
                    delete custom[mode].header_font_family;
                }
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    if (cssVal) {
                        document.body.style.setProperty('--header-font-family', cssVal);
                    } else {
                        document.body.style.removeProperty('--header-font-family');
                    }
                    var sizeInp = document.querySelector('input[data-header-font-size-group="' + mode + '"]');
                    var eff = headerEffective(mode, sizeInp ? sizeInp.value : 100);
                    if (eff !== 100) {
                        document.body.style.setProperty('--header-font-scale', String(eff / 100));
                    } else {
                        document.body.style.removeProperty('--header-font-scale');
                    }
                }
                refreshHeaderSizeOutput(mode);
            });
        });

        var headerBaseFor = function (mode) {
            var sel = document.querySelector('select[data-header-font-group="' + mode + '"]') || document.querySelector('select[data-header-font-group="custom_' + mode + '"]');
            var fv = sel ? (sel.value || '') : '';
            var entry = (headerFontBaseMap && headerFontBaseMap[fv]) ? headerFontBaseMap[fv] : null;
            var b = entry ? entry.base : 100;
            return Math.max(50, Math.min(250, parseInt(b, 10) || 100));
        };
        var headerEffective = function (mode, sliderVal) {
            var v = Math.max(80, Math.min(150, parseInt(sliderVal, 10) || 100));
            return Math.max(50, headerBaseFor(mode) + (v - 100));
        };
        var refreshHeaderSizeOutput = function (mode) {
            var sel = document.querySelector('input[data-header-font-size-group="' + mode + '"]') || document.querySelector('input[data-header-font-size-group="custom_' + mode + '"]');
            if (!sel) return;
            var out = sel.closest('.custom-color-item') ? sel.closest('.custom-color-item').querySelector('[data-header-font-size-output]') : null;
            if (out) out.textContent = headerEffective(mode, sel.value) + ' %';
        };
        function applyHeaderMetric(mode, varName, cssVal, key, rawVal, defVal) {
            if (!custom[mode]) custom[mode] = {};
            if (rawVal !== defVal) custom[mode][key] = rawVal; else delete custom[mode][key];
            if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                if (cssVal) document.body.style.setProperty(varName, cssVal); else document.body.style.removeProperty(varName);
            }
        }
        headerSizeInputs.forEach(function (inp) {
            inp.addEventListener('input', function () {
                var mode = shortMode(inp.getAttribute('data-header-font-size-group') || '');
                var out = inp.closest('.custom-color-item').querySelector('[data-header-font-size-output]'); if (out) out.textContent = headerEffective(mode, inp.value) + ' %';
                var v = parseInt(inp.value, 10);
                var eff = headerEffective(mode, v);
                applyHeaderMetric(mode, '--header-font-scale', eff === 100 ? '' : String(eff/100), 'header_font_size', v, 100);
            });
        });
        headerSpacingInputs.forEach(function (inp) {
            inp.addEventListener('input', function () {
                var mode = shortMode(inp.getAttribute('data-header-letter-spacing-group') || '');
                var out = inp.closest('.custom-color-item').querySelector('[data-header-letter-spacing-output]'); if (out) out.textContent = (parseInt(inp.value,10)/100).toString() + 'em';
                var v = parseInt(inp.value, 10); applyHeaderMetric(mode, '--header-letter-spacing', v === 0 ? '' : String(v/100) + 'em', 'header_letter_spacing', v, 0);
            });
        });
        if (textureRange) {
            textureRange.addEventListener('input', function () {
                var val = Math.max(25, Math.min(300, parseInt(textureRange.value, 10) || 100));
                if (textureOut) textureOut.textContent = val + ' %';
                document.body.style.setProperty('--textur-staerke', String(val / 100));
            });
        }

        if (baseSelect) {
            baseSelect.addEventListener('change', function () {
                cachedBaseName = '';
                if (select.value === 'eigene') apply('eigene');
            });
        }

        select.addEventListener('change', function () {
            apply(select.value);
        });

        // Einzel-Reset auf Vorlage
        resetOneButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = shortMode(btn.getAttribute('data-reset-group') || '');
                var key = btn.getAttribute('data-reset-key') || '';
                if (!mode || !key) return;
                if (custom[mode]) delete custom[mode][key];
                var input = document.getElementById('cc_custom_' + mode + '_' + key);
                var box = boxFor(mode, key);
                var range = alphaFor(mode, key);
                var hx = hexFor(mode, key);
                if (input) {
                    delete input.dataset.lastHex;
                    input.setAttribute('data-override', '0');
                    input.classList.remove('is-transparent');
                }
                if (box) box.checked = false;
                if (range) {
                    range.value = '100';
                    setAlphaLabel(range);
                }
                if (hx) hx.value = '';
                setItemOverrideState(mode, key, false, false);
                var wSel = document.getElementById('cw_custom_' + mode + '_' + key);
                if (wSel) {
                    wSel.value = '';
                    if (custom[mode]) delete custom[mode][key + '_weight'];
                }
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    document.body.style.removeProperty(varName(key));
                    document.body.style.removeProperty(varName(key) + '-weight');
                }
                syncInputsFromBase();
                updatePreviews();
            });
        });

        weightSelects.forEach(function (wSel) {
            wSel.addEventListener('change', function () {
                var mode = shortMode(wSel.getAttribute('data-weight-group') || '');
                var key = wSel.getAttribute('data-weight-key') || '';
                if (!mode || !key) return;
                if (!custom[mode]) custom[mode] = {};
                var cssVal = weightCssMap[wSel.value] || '';
                if (cssVal) {
                    custom[mode][key + '_weight'] = wSel.value;
                } else {
                    delete custom[mode][key + '_weight'];
                }
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    if (cssVal) {
                        document.body.style.setProperty(varName(key) + '-weight', cssVal);
                    } else {
                        document.body.style.removeProperty(varName(key) + '-weight');
                    }
                }
            });
        });

        // Farb-Aenderungen in "Eigene" sofort anzeigen.
        inputs.forEach(function (input) {
            input.addEventListener('input', function () {
                var match = parseName(input.name);
                if (!match) return;
                var box = boxFor(match.mode, match.key);
                var range = alphaFor(match.mode, match.key);
                var hx = hexFor(match.mode, match.key);
                if (box && box.checked) {
                    box.checked = false;
                    input.classList.remove('is-transparent');
                    if (range) {
                        var last = parseInt(range.dataset.lastAlpha || '100', 10);
                        range.value = last > 0 ? last : '100';
                        setAlphaLabel(range);
                    }
                }
                if (hx) hx.value = input.value.toLowerCase();
                input.dataset.lastHex = input.value.toLowerCase();
                var pct = range ? parseInt(range.value, 10) : 100;
                if (!custom[match.mode]) custom[match.mode] = {};
                custom[match.mode][match.key] = formatValue(input.value, pct);
                input.setAttribute('data-override', '1');
                setItemOverrideState(match.mode, match.key, true, false);
                if (select.value === 'eigene' && ((match.mode === 'dark') === dark)) {
                    applyVar(match.key, custom[match.mode][match.key]);
                }
                updatePreviews();
            });
        });

        // Hex-Eingabefeld neben jedem Farbfeld (copy/paste-freundlich).
        hexInputs.forEach(function (hx) {
            hx.addEventListener('input', function () {
                var mode = shortMode(hx.getAttribute('data-hex-group') || '');
                var key = hx.getAttribute('data-hex-key') || '';
                var raw = hx.value.trim();
                if (raw && raw[0] !== '#') raw = '#' + raw;
                var valid = cssHex(raw);
                hx.classList.toggle('is-invalid', raw !== '' && !valid);
                if (!valid) return;
                var input = document.getElementById('cc_custom_' + mode + '_' + key);
                var box = boxFor(mode, key);
                var range = alphaFor(mode, key);
                if (input) {
                    input.value = valid;
                    input.dataset.lastHex = valid;
                    input.setAttribute('data-override', '1');
                    input.classList.remove('is-transparent');
                }
                if (box && box.checked) {
                    box.checked = false;
                    if (range) {
                        var last = parseInt(range.dataset.lastAlpha || '100', 10);
                        range.value = last > 0 ? last : '100';
                        setAlphaLabel(range);
                    }
                }
                var pct = range ? parseInt(range.value, 10) : 100;
                if (!custom[mode]) custom[mode] = {};
                custom[mode][key] = formatValue(valid, pct);
                setItemOverrideState(mode, key, true, false);
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    applyVar(key, custom[mode][key]);
                }
                updatePreviews();
            });
            hx.addEventListener('blur', function () {
                var raw = hx.value.trim();
                if (raw && raw[0] !== '#') raw = '#' + raw;
                var valid = cssHex(raw);
                if (valid) {
                    hx.value = valid;
                    hx.classList.remove('is-invalid');
                }
            });
        });

        // Deckkraft-Regler: 100 % = deckend, 0 % = transparent.
        alphaInputs.forEach(function (range) {
            var mode = shortMode(range.getAttribute('data-alpha-group') || '');
            var key = range.getAttribute('data-alpha-key') || '';
            var input = document.getElementById('cc_custom_' + mode + '_' + key);
            var box = boxFor(mode, key);
            var hx = hexFor(mode, key);
            if (!input) return;
            range.addEventListener('input', function () {
                var pct = parseInt(range.value, 10);
                if (isNaN(pct)) pct = 100;
                if (!custom[mode]) custom[mode] = {};
                if (pct <= 0) {
                    if (!input.classList.contains('is-transparent')) {
                        input.dataset.lastHex = input.value.toLowerCase();
                    }
                    if (box) box.checked = true;
                    input.setAttribute('data-override', '0');
                    input.classList.add('is-transparent');
                    if (hx) hx.value = '';
                    custom[mode][key] = 'transparent';
                    setItemOverrideState(mode, key, true, true);
                } else {
                    var restoredHex = input.dataset.lastHex || input.value;
                    input.value = restoredHex;
                    range.dataset.lastAlpha = String(pct);
                    if (box && box.checked) box.checked = false;
                    input.classList.remove('is-transparent');
                    input.setAttribute('data-override', '1');
                    if (hx) hx.value = restoredHex.toLowerCase();
                    custom[mode][key] = formatValue(restoredHex, pct);
                    setItemOverrideState(mode, key, true, false);
                }
                setAlphaLabel(range);
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    applyVar(key, custom[mode][key]);
                }
                updatePreviews();
            });
        });

        // Haekchen neben einem Farbfeld setzt die Farbe auf transparent.
        transparentBoxes.forEach(function (box) {
            var mode = shortMode(box.getAttribute('data-transparent-group') || '');
            var key = box.getAttribute('data-transparent-key') || '';
            var input = document.getElementById('cc_custom_' + mode + '_' + key);
            var hx = hexFor(mode, key);
            if (!input) return;
            box.addEventListener('change', function () {
                if (!custom[mode]) custom[mode] = {};
                var range = alphaFor(mode, key);
                if (box.checked) {
                    if (!input.classList.contains('is-transparent')) {
                        input.dataset.lastHex = input.value.toLowerCase();
                    }
                    if (range) {
                        if (parseInt(range.value, 10) > 0) range.dataset.lastAlpha = range.value;
                        range.value = '0';
                        setAlphaLabel(range);
                    }
                    custom[mode][key] = 'transparent';
                    input.setAttribute('data-override', '0');
                    input.classList.add('is-transparent');
                    if (hx) hx.value = '';
                    setItemOverrideState(mode, key, true, true);
                } else {
                    var restoredHex = input.dataset.lastHex || input.value;
                    input.value = restoredHex;
                    if (range) {
                        var last = parseInt(range.dataset.lastAlpha || '100', 10);
                        range.value = last > 0 ? last : '100';
                        setAlphaLabel(range);
                    }
                    input.setAttribute('data-override', '1');
                    input.classList.remove('is-transparent');
                    if (hx) hx.value = restoredHex.toLowerCase();
                    custom[mode][key] = formatValue(restoredHex, range ? parseInt(range.value, 10) : 100);
                    setItemOverrideState(mode, key, true, false);
                }
                if (select.value === 'eigene' && ((mode === 'dark') === dark)) {
                    applyVar(key, custom[mode][key]);
                }
                updatePreviews();
            });
        });

        // Header-Schatten: Farbe, Blur, Spread, Deckkraft, Inset sofort anzeigen.
        function setShadowValue(mode, key, value) {
            if (!custom[mode]) custom[mode] = {};
            if (value === '' || value === null || value === undefined) {
                delete custom[mode][key];
            } else {
                custom[mode][key] = String(value);
            }
        }

        shadowColorInputs.forEach(function (input) {
            input.addEventListener('input', function () {
                var mode = shortMode(input.getAttribute('data-shadow-color-group') || '');
                if (!mode) return;
                var group = 'custom_' + mode;
                var hx = document.querySelector('input[data-shadow-hex-group="' + group + '"]');
                if (hx) { hx.value = input.value.toLowerCase(); hx.classList.remove('is-invalid'); }
                setShadowValue(mode, 'header_shadow_color', input.value.toLowerCase());
                syncShadowItem(mode);
                applyShadowVar(mode);
            });
        });

        shadowHexInputs.forEach(function (hx) {
            hx.addEventListener('input', function () {
                var mode = shortMode(hx.getAttribute('data-shadow-hex-group') || '');
                if (!mode) return;
                var raw = hx.value.trim();
                if (raw && raw[0] !== '#') raw = '#' + raw;
                var valid = cssHex(raw);
                hx.classList.toggle('is-invalid', raw !== '' && !valid);
                if (!valid) return;
                var group = 'custom_' + mode;
                var colorInp = document.querySelector('input[data-shadow-color-group="' + group + '"]');
                if (colorInp) colorInp.value = valid;
                setShadowValue(mode, 'header_shadow_color', valid);
                syncShadowItem(mode);
                applyShadowVar(mode);
            });
            hx.addEventListener('blur', function () {
                var raw = hx.value.trim();
                if (raw && raw[0] !== '#') raw = '#' + raw;
                var valid = cssHex(raw);
                if (valid) { hx.value = valid; hx.classList.remove('is-invalid'); }
            });
        });

        shadowRangeInputs.forEach(function (range) {
            range.addEventListener('input', function () {
                var mode = shortMode(range.getAttribute('data-shadow-range-group') || '');
                var key = range.getAttribute('data-shadow-range-key') || '';
                if (!mode || !key) return;
                setShadowValue(mode, key, parseInt(range.value, 10) || 0);
                updateShadowOutputs(mode);
                syncShadowItem(mode);
                applyShadowVar(mode);
            });
        });

        shadowInsetBoxes.forEach(function (box) {
            box.addEventListener('change', function () {
                var mode = shortMode(box.getAttribute('data-shadow-inset-group') || '');
                if (!mode) return;
                setShadowValue(mode, 'header_shadow_inset', box.checked ? '1' : '');
                syncShadowFlags(mode);
                syncShadowItem(mode);
                applyShadowVar(mode);
            });
        });

        shadowBottomBoxes.forEach(function (box) {
            box.addEventListener('change', function () {
                var mode = shortMode(box.getAttribute('data-shadow-bottom-group') || '');
                if (!mode) return;
                setShadowValue(mode, 'header_shadow_bottom', box.checked ? '1' : '');
                syncShadowItem(mode);
                applyShadowVar(mode);
            });
        });

        shadowResetButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = shortMode(btn.getAttribute('data-shadow-reset') || '');
                if (!mode) return;
                if (custom[mode]) {
                    ['header_shadow_color', 'header_shadow_blur', 'header_shadow_spread', 'header_shadow_opacity', 'header_shadow_inset', 'header_shadow_bottom'].forEach(function (key) {
                        delete custom[mode][key];
                    });
                }
                setShadowInputs(mode);
                applyShadowVar(mode);
            });
        });

        setShadowInputs('light');
        setShadowInputs('dark');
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

    <script>
    (function () {
        var river = document.getElementById('river_enabled');
        var tags = document.getElementById('tags_enabled');
        if (!river || !tags) return;
        var label = tags.closest('.switch-label');
        var sync = function () {
            tags.disabled = !river.checked;
            if (label) label.classList.toggle('is-disabled', !river.checked);
        };
        river.addEventListener('change', sync);
        sync();
    })();
    </script>

    <script>
    (function () {
        var pageWidth = document.querySelector('[name="page_width"]');
        var siteWidth = document.querySelector('[name="site_width"]');
        if (!pageWidth || !siteWidth) return;
        var pageMin = function () {
            var value = parseInt(pageWidth.value, 10);
            if (isNaN(value)) value = 320;
            return Math.max(320, Math.min(2400, value));
        };
        var sync = function (raise) {
            var min = pageMin();
            siteWidth.min = String(min);
            if (raise) {
                var current = parseInt(siteWidth.value, 10);
                if (isNaN(current) || current < min) siteWidth.value = String(min);
            }
        };
        pageWidth.addEventListener('input', function () { sync(true); });
        pageWidth.addEventListener('change', function () { sync(true); });
        siteWidth.addEventListener('change', function () { sync(true); });
        sync(false);
    })();
    </script>
<script>
(function () {
    var bar = document.querySelector('[data-page-actions]');
    var pin = document.querySelector('[data-page-actions-pin]');
    if (!bar || !pin) return;
    var storageKey = bar.getAttribute('data-actions-storage') || 'ww_settings_actions_sticky';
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
    var previewWrap = document.querySelector('[data-preview-sticky]');
    var previewPin = document.querySelector('[data-preview-pin]');
    var previewKey = previewWrap ? (previewWrap.getAttribute('data-preview-storage') || 'ww_custom_preview_sticky') : '';
    function updatePreviewOffset() {
        if (!previewWrap) return;
        if (bar.classList.contains('is-sticky') && bar.offsetHeight > 0) {
            previewWrap.style.setProperty('--preview-sticky-top', (bar.offsetHeight + 14) + 'px');
        } else {
            previewWrap.style.setProperty('--preview-sticky-top', '.5rem');
        }
    }
    function applyPreview(sticky) {
        if (!previewWrap || !previewPin) return;
        previewWrap.classList.toggle('is-sticky', sticky);
        previewPin.checked = sticky;
        updatePreviewOffset();
    }
    apply(initial);
    pin.addEventListener('change', function () {
        apply(pin.checked);
        updatePreviewOffset();
        try { window.localStorage.setItem(storageKey, pin.checked ? '1' : '0'); } catch (e) {}
    });
    if (previewWrap && previewPin) {
        var previewInitial = false;
        try {
            if (window.localStorage.getItem(previewKey) === '1') previewInitial = true;
        } catch (e) {}
        applyPreview(previewInitial);
        previewPin.addEventListener('change', function () {
            var sticky = !!previewPin.checked;
            applyPreview(sticky);
            try { window.localStorage.setItem(previewKey, sticky ? '1' : '0'); } catch (e) {}
        });
        window.addEventListener('resize', updatePreviewOffset);
    }
    var modeSwitch = document.querySelector('[data-custom-mode-switch]');
    if (modeSwitch) {
        var modeButtons = Array.prototype.slice.call(modeSwitch.querySelectorAll('[data-mode-filter]'));
        var modeFieldsets = Array.prototype.slice.call(document.querySelectorAll('[data-mode-fieldset]'));
        var modeCards = Array.prototype.slice.call(document.querySelectorAll('[data-preview-mode]'));
        var bgModeCards = Array.prototype.slice.call(document.querySelectorAll('[data-bg-mode]'));
        var previewGrid = document.querySelector('.custom-preview-grid');
        var applyModeFilter = function (mode) {
            modeButtons.forEach(function (btn) {
                var active = btn.getAttribute('data-mode-filter') === mode;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            modeFieldsets.forEach(function (fs) {
                var fm = fs.getAttribute('data-mode-fieldset');
                fs.hidden = (mode !== 'both' && fm !== mode);
            });
            modeCards.forEach(function (card) {
                var cm = card.getAttribute('data-preview-mode');
                card.hidden = (mode !== 'both' && cm !== mode);
            });
            bgModeCards.forEach(function (card) {
                var bm = card.getAttribute('data-bg-mode');
                card.hidden = (mode !== 'both' && bm !== mode);
            });
            if (previewGrid) {
                previewGrid.classList.toggle('is-single', mode !== 'both');
            }
            updatePreviewOffset();
        };
        var initialMode = document.body.classList.contains('dark-mode') ? 'dark' : 'light';
        modeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyModeFilter(btn.getAttribute('data-mode-filter') || 'both');
            });
        });
        applyModeFilter(initialMode);
    }
})();
</script>
