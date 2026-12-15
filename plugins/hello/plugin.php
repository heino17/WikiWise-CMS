<?php
declare(strict_types=1);

// Beispiel-Plugin: demonstriert Hooks/Filter.
add_filter('site_footer_text', function (string $text): string {
    return $text . ' · Powered by OpenCode & Freecode';
}, 10);

add_action('page_saved', function (string $slug): void {
    // Hier könnte ein Plugin z. B. einen Cache leeren.
    error_log('WikiWise: Seite gespeichert: ' . $slug);
});
