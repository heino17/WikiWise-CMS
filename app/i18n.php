<?php
declare(strict_types=1);

function current_lang(): string
{
    $available = function_exists('available_langs') ? available_langs() : ['de', 'en'];
    if (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $available, true)) {
        return (string)$_SESSION['lang'];
    }
    if (isset($_COOKIE['ww_lang']) && in_array($_COOKIE['ww_lang'], $available, true)) {
        return (string)$_COOKIE['ww_lang'];
    }
    $settings = function_exists('read_settings') ? read_settings() : [];
    $lang = (string)($settings['default_lang'] ?? 'de');
    if (!in_array($lang, $available, true)) {
        $lang = (string)($available[0] ?? 'de');
    }
    return $lang;
}

function t(string $key, ?string $lang = null): string
{
    static $cache = [];
    $lang = $lang ?: current_lang();
    if (!isset($cache[$lang])) {
        $file = ROOT . '/lang/' . $lang . '.php';
        $cache[$lang] = is_file($file) ? (require $file) : [];
        if (!is_array($cache[$lang])) {
            $cache[$lang] = [];
        }
    }
    return (string)($cache[$lang][$key] ?? $key);
}
