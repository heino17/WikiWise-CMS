<?php
declare(strict_types=1);

function current_lang(): string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    return (string)($settings['default_lang'] ?? 'de');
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
