<?php
declare(strict_types=1);

/**
 * Mehrsprachigkeit: Übersetzungs-Übersicht und Sprach-Fallback.
 *
 * Seiten verknuepfen ihre Uebersetzungen ueber `translations` (lang => slug).
 * Da Redakteure Verknuepfungen manchmal nur auf einer Seite pflegen, wertet
 * dieses Modul alle Verbindungen beidseitig (als Komponenten eines Graphen)
 * aus. So landet jede Seite sicher in ihrer Uebersetzungsgruppe – auch bei
 * acht oder mehr Sprachen.
 */

/** Standardsprache der Website aus settings.json. */
function translation_default_lang(): string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    $lang = (string)($settings['default_lang'] ?? 'de');
    return $lang !== '' ? $lang : 'de';
}

/** Ist der Sprach-Fallback im Frontend aktiviert? */
function translation_fallback_enabled(): bool
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    return !empty($settings['lang_fallback']);
}

/**
 * Ersatzsprache fuer den Sprach-Fallback: die in den Einstellungen gewaehlte
 * (`lang_fallback_lang`). Ist dort nichts gewaehlt (leer), greift automatisch
 * Englisch, sofern es aktiviert ist – die meisten Menschen lesen eher
 * Englisch als die Standardsprache. Eine gewaehlte Ersatzsprache hat immer
 * Vorrang; nur eine aktivierte, installierte Sprache wird akzeptiert.
 */
function translation_fallback_lang(): string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    $available = function_exists('available_langs') ? available_langs() : [];
    $lang = (string)($settings['lang_fallback_lang'] ?? '');
    if ($lang !== '' && in_array($lang, $available, true)) {
        return $lang;
    }
    return in_array('en', $available, true) ? 'en' : '';
}

/**
 * Fallback-Kette fuer eine Zielsprache: zuerst die Ersatzsprache (gewaehlt
 * oder automatisch Englisch), dann die Standardsprache. Zielsprache und
 * Unbekannte fliegen heraus.
 */
function translation_fallback_chain(string $targetLang): array
{
    $chain = [];
    $fallbackLang = translation_fallback_lang();
    if ($fallbackLang !== '' && $fallbackLang !== $targetLang) {
        $chain[] = $fallbackLang;
    }
    $defaultLang = translation_default_lang();
    if ($defaultLang !== $targetLang && !in_array($defaultLang, $chain, true)) {
        $chain[] = $defaultLang;
    }
    return $chain;
}

/**
 * Findet ueber die Fallback-Kette eine veroeffentlichte Fassung derselben
 * Seite (Ersatzsprache zuerst, dann Standardsprache). Null wenn keine da ist.
 */
function translation_fallback_target(array $pages, string $fromSlug, string $targetLang): ?string
{
    foreach (translation_fallback_chain($targetLang) as $code) {
        $slug = translation_target_for_lang($pages, $fromSlug, $code);
        if ($slug !== null) {
            return $slug;
        }
    }
    return null;
}

/**
 * Alle aktiven Sprachen (Standardsprache zuerst), ergaenzt um weitere in
 * pages.json verwendete Sprachcodes.
 */
function translation_all_langs(?array $pages = null): array
{
    $default = translation_default_lang();
    $langs = function_exists('available_langs') ? available_langs() : ['de', 'en'];
    if ($pages === null && function_exists('read_pages')) {
        $pages = read_pages();
    }
    if (is_array($pages)) {
        foreach ($pages as $p) {
            if (!is_array($p)) {
                continue;
            }
            $pl = (string)($p['lang'] ?? '');
            if ($pl !== '' && !in_array($pl, $langs, true)) {
                $langs[] = $pl;
            }
        }
    }
    // Standardsprache immer an den Anfang setzen.
    $ordered = [];
    if (in_array($default, $langs, true)) {
        $ordered[] = $default;
    }
    foreach ($langs as $code) {
        if (!in_array($code, $ordered, true)) {
            $ordered[] = $code;
        }
    }
    return $ordered;
}

/**
 * Gruppiert alle Seiten beidseitig ueber `translations` zu Uebersetzungsgruppen.
 *
 * Jede Gruppe enthaelt:
 * - primary: Leitseite (bevorzugt Standardsprache)
 * - by_lang: Map [lang => page]
 * - published_count, total_count, complete
 */
function translation_groups(?array $pages = null, ?array $langs = null): array
{
    if ($pages === null) {
        $pages = read_pages();
    }
    if (!is_array($pages) || $pages === []) {
        return [];
    }
    if ($langs === null) {
        $langs = translation_all_langs($pages);
    }
    $defaultLang = translation_default_lang();

    // Union-Find ueber alle vorhandenen Slugs.
    $parent = [];
    foreach ($pages as $slug => $p) {
        if (is_array($p)) {
            $parent[(string)$slug] = (string)$slug;
        }
    }
    $find = static function (string $x) use (&$parent): string {
        while ($parent[$x] !== $x) {
            $parent[$x] = $parent[$parent[$x]];
            $x = $parent[$x];
        }
        return $x;
    };
    $union = static function (string $a, string $b) use (&$parent, $find): void {
        if (!isset($parent[$a]) || !isset($parent[$b])) {
            return;
        }
        $ra = $find($a);
        $rb = $find($b);
        if ($ra !== $rb) {
            $parent[$rb] = $ra;
        }
    };

    foreach ($pages as $slug => $p) {
        if (!is_array($p) || !is_array($p['translations'] ?? null)) {
            continue;
        }
        foreach ($p['translations'] as $tslug) {
            $tslug = (string)$tslug;
            if ($tslug !== '' && isset($parent[$tslug])) {
                $union((string)$slug, $tslug);
            }
        }
    }

    // Komponenten einsammeln.
    $components = [];
    foreach ($parent as $slug => $_) {
        $root = $find($slug);
        $p = $pages[$slug];
        $p['slug'] = (string)($p['slug'] ?? $slug);
        $components[$root][] = $p;
    }

    $groups = [];
    foreach ($components as $members) {
        $byLang = [];
        foreach ($members as $p) {
            $pl = (string)($p['lang'] ?? $defaultLang);
            if (!isset($byLang[$pl])) {
                $byLang[$pl] = $p;
            } elseif (!page_is_published($byLang[$pl]) && page_is_published($p)) {
                $byLang[$pl] = $p;
            }
        }

        // Leitseite waehlen: Standardsprache > erste veroeffentlichte > erste ueberhaupt.
        $primary = $byLang[$defaultLang] ?? null;
        if ($primary === null) {
            foreach ($members as $m) {
                if (page_is_published($m)) {
                    $primary = $m;
                    break;
                }
            }
        }
        if ($primary === null) {
            $primary = $members[0];
        }

        $publishedCount = 0;
        $presentCount = 0;
        $missingLangs = [];
        $draftLangs = [];
        foreach ($langs as $code) {
            if (!isset($byLang[$code])) {
                $missingLangs[] = $code;
            } else {
                $presentCount++;
                if (page_is_published($byLang[$code])) {
                    $publishedCount++;
                } else {
                    $draftLangs[] = $code;
                }
            }
        }

        $groups[] = [
            'id' => (string)($primary['slug'] ?? ''),
            'primary' => $primary,
            'by_lang' => $byLang,
            'published_count' => $publishedCount,
            'present_count' => $presentCount,
            'total_langs' => count($langs),
            'missing_langs' => $missingLangs,
            'draft_langs' => $draftLangs,
            'complete' => ($publishedCount >= count($langs)),
        ];
    }

    usort($groups, static function (array $a, array $b): int {
        $oa = (int)($a['primary']['order'] ?? 0);
        $ob = (int)($b['primary']['order'] ?? 0);
        if ($oa !== $ob) {
            return $oa <=> $ob;
        }
        return strcasecmp((string)($a['primary']['title'] ?? ''), (string)($b['primary']['title'] ?? ''));
    });

    return $groups;
}

/** Fortschritts-Statistik je Sprache fuer die Uebersichts-Karten. */
function translation_lang_stats(array $groups, array $langs): array
{
    $defaultLang = translation_default_lang();
    $total = count($groups);
    $stats = [];
    foreach ($langs as $code) {
        $published = 0;
        $draft = 0;
        $missing = 0;
        foreach ($groups as $g) {
            if (!isset($g['by_lang'][$code])) {
                $missing++;
            } elseif (page_is_published($g['by_lang'][$code])) {
                $published++;
            } else {
                $draft++;
            }
        }
        $percent = $total > 0 ? (int)round(($published / $total) * 100) : 100;
        $stats[$code] = [
            'code' => $code,
            'label' => function_exists('lang_label') ? lang_label($code) : strtoupper($code),
            'is_default' => ($code === $defaultLang),
            'total' => $total,
            'published' => $published,
            'draft' => $draft,
            'missing' => $missing,
            'incomplete' => $missing + $draft,
            'percent' => $percent,
        ];
    }
    return $stats;
}

/**
 * Findet eine veroeffentlichte Uebersetzung einer Seite in der Zielsprache
 * (auch wenn die Verknuepfung nur in der Gegenrichtung eingetragen ist).
 */
function translation_target_for_lang(array $pages, string $fromSlug, string $targetLang): ?string
{
    if ($fromSlug === '' || !isset($pages[$fromSlug]) || !is_array($pages[$fromSlug])) {
        return null;
    }
    $fromPage = $pages[$fromSlug];
    if ((string)($fromPage['lang'] ?? '') === $targetLang && page_is_published($fromPage)) {
        return $fromSlug;
    }
    $direct = (string)($fromPage['translations'][$targetLang] ?? '');
    if ($direct !== '' && isset($pages[$direct]) && is_array($pages[$direct])
        && (string)($pages[$direct]['lang'] ?? '') === $targetLang
        && page_is_published($pages[$direct])) {
        return $direct;
    }
    // Gegenrichtung pruefen.
    foreach ($pages as $slug => $p) {
        if (!is_array($p) || (string)($p['lang'] ?? '') !== $targetLang || !page_is_published($p)) {
            continue;
        }
        if (is_array($p['translations'] ?? null) && in_array($fromSlug, $p['translations'], true)) {
            return (string)$slug;
        }
    }
    return null;
}

/**
 * Ermittelt die Anzeigesprache fuer das Frontend-Layout.
 * Bei aktivem Sprach-Fallback bleibt die gewaehlte Besuchersprache erhalten,
 * auch wenn die aktuelle Seite noch in der Standardsprache angezeigt wird.
 */
function translation_display_lang(string $riverLang, $page): string
{
    if ($riverLang !== '') {
        return $riverLang;
    }
    $visitorLang = current_lang();
    if (is_array($page)) {
        $pageLang = (string)($page['lang'] ?? $visitorLang);
        if (translation_fallback_enabled() && $pageLang !== $visitorLang) {
            return $visitorLang;
        }
        return $pageLang;
    }
    return $visitorLang;
}

/**
 * Gibt einen dezenten Hinweis-Balken aus, wenn eine Seite per Sprach-Fallback
 * in einer anderen Sprache als der Besuchersprache angezeigt wird.
 */
function translation_fallback_banner($page, bool $previewMode = false): string
{
    if ($previewMode || !is_array($page) || !translation_fallback_enabled()) {
        return '';
    }
    $displayLang = (string)($GLOBALS['WW_CURRENT_LANG'] ?? current_lang());
    $pageLang = (string)($page['lang'] ?? $displayLang);
    if ($displayLang === '' || $pageLang === '' || $displayLang === $pageLang) {
        return '';
    }
    $targetName = function_exists('lang_label') ? lang_label($displayLang) : strtoupper($displayLang);
    $sourceName = function_exists('lang_label') ? lang_label($pageLang) : strtoupper($pageLang);
    $text = sprintf(t('lang_fallback_notice', $displayLang), $targetName, $sourceName);
    return '<div class="ww-fallback-notice" role="note">' . e($text) . '</div>';
}

/**
 * Ergaenzt ein Menue (header/sidebar/footer) bei aktivem Sprach-Fallback um
 * veroeffentlichte Seiten der Ersatz-/Standardsprache, die in der Zielsprache noch
 * keine eigene veroeffentlichte Uebersetzung haben.
 */
function translation_menu_fallback_pages(string $area, string $lang, array $existingItems, array $allPages, array $labels): array
{
    if (!translation_fallback_enabled()) {
        return $existingItems;
    }
    $chain = translation_fallback_chain($lang);
    if ($chain === []) {
        return $existingItems;
    }

    $key = 'show_in_' . $area;
    $groups = translation_groups($allPages);

    // Slugs aller bereits in der Zielsprache vorhandenen Menuepunkte merken.
    $existingSlugs = [];
    foreach ($existingItems as $item) {
        $existingSlugs[(string)($item['slug'] ?? '')] = true;
    }

    $added = [];
    foreach ($groups as $g) {
        // Gibt es in der Zielsprache bereits eine veroeffentlichte Fassung?
        if (isset($g['by_lang'][$lang]) && page_is_published($g['by_lang'][$lang])) {
            continue;
        }
        // Ansonsten die erste Fassung entlang der Fallback-Kette nehmen
        // (Ersatzsprache zuerst, dann Standardsprache).
        $fallback = null;
        $fallbackLang = '';
        foreach ($chain as $code) {
            if (isset($g['by_lang'][$code])) {
                $fallback = $g['by_lang'][$code];
                $fallbackLang = $code;
                break;
            }
        }
        if (!is_array($fallback) || !page_is_published($fallback) || empty($fallback[$key])) {
            continue;
        }
        $slug = (string)($fallback['slug'] ?? '');
        if ($slug === '' || isset($existingSlugs[$slug])) {
            continue;
        }
        if (isset($labels[$slug])) {
            $fallback['menu_label'] = $labels[$slug];
        }
        $fallback['is_fallback'] = true;
        $fallback['fallback_lang'] = $fallbackLang;
        $added[] = $fallback;
    }

    if ($added === []) {
        return $existingItems;
    }

    // Eltern-Beziehungen der Fallback-Seiten: zeigt ein Parent auf eine Seite,
    // die weder direkt noch als Fallback im Menue liegt, wird er auf die
    // Zielsprachen-Uebersetzung umgebogen (falls vorhanden) oder auf Top-Level.
    $merged = array_merge($existingItems, $added);
    $presentSlugs = [];
    foreach ($merged as $item) {
        $presentSlugs[(string)($item['slug'] ?? '')] = true;
    }
    foreach ($merged as &$item) {
        if (empty($item['is_fallback'])) {
            continue;
        }
        $parent = (string)($item['parent'] ?? '');
        if ($parent !== '' && !isset($presentSlugs[$parent])) {
            $translatedParent = translation_target_for_lang($allPages, $parent, $lang);
            $item['parent'] = ($translatedParent !== null && isset($presentSlugs[$translatedParent]))
                ? $translatedParent
                : '';
        }
    }
    unset($item);

    return $merged;
}
