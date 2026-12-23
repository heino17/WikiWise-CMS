<?php
declare(strict_types=1);

/**
 * Besucherstatistik – cookiefrei und ohne externe Dienste.
 *
 * Gezaehlt werden nur echte Seitenaufrufe veroeffentlichter Seiten:
 * - kein eigenes Statistik-Cookie, keine IP-Adresse, keine externe Abfrage
 * - hoechstens ein Aufruf je Browser-Sitzung (Merker in der bestehenden
 *   PHP-Session, damit die eigene Entwicklung/der eigene Besuch die Zahlen
 *   nicht bei jedem Klick in die Hoehe treiben)
 * - angemeldete Nutzer und offensichtliche Bots bleiben draussen
 * - nur GET-Anfragen, keine Vorschau, keine Vorab-Abrufe (Prefetch)
 *
 * Gespeichert wird eine kleine JSON-Datei (data/stats.json) mit der Zahl
 * der Aufrufe je Tag und Seite. Aeltere Tage fallen automatisch heraus.
 */

const WW_STATS_RETENTION_DAYS = 365;

function stats_enabled(?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    return !isset($settings['stats_enabled']) || !empty($settings['stats_enabled']);
}

/**
 * Liest die Statistik ein und raeumt kaputte Eintraege weg. Fehlt die
 * Datei, kommt eine leere Statistik zurueck.
 */
function stats_read(): array
{
    $data = read_json('stats.json', []);
    if (!is_array($data)) {
        $data = [];
    }
    $rawDays = is_array($data['days'] ?? null) ? $data['days'] : [];
    $days = [];
    foreach ($rawDays as $day => $entry) {
        $day = (string)$day;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !is_array($entry)) {
            continue;
        }
        $pages = [];
        if (is_array($entry['pages'] ?? null)) {
            foreach ($entry['pages'] as $slug => $count) {
                $slug = (string)$slug;
                $count = (int)$count;
                if ($slug !== '' && $count > 0) {
                    $pages[$slug] = $count;
                }
            }
        }
        $views = max((int)($entry['views'] ?? 0), array_sum($pages));
        $days[$day] = ['views' => $views, 'pages' => $pages];
    }
    ksort($days);
    $total = (int)($data['total'] ?? 0);
    if ($total <= 0) {
        foreach ($days as $entry) {
            $total += (int)$entry['views'];
        }
    }
    return ['total' => $total, 'days' => $days];
}

/** Offensichtliche Bots und Kommandozeilen-Abrufe nicht mitzaehlen. */
function stats_is_bot(): bool
{
    $ua = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if ($ua === '') {
        return true;
    }
    return (bool)preg_match(
        '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|python|curl|wget|httpclient|headless|monitor|uptime|pingdom|ahrefs|semrush/i',
        $ua
    );
}

/** Browser-Vorababrufe (Prefetch/Prerender) sind keine echten Seitenaufrufe. */
function stats_is_prefetch(): bool
{
    $purpose = strtolower((string)($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ' ' . (string)($_SERVER['HTTP_PURPOSE'] ?? ''));
    if ($purpose !== '' && (strpos($purpose, 'prefetch') !== false || strpos($purpose, 'prerender') !== false)) {
        return true;
    }
    return strtolower((string)($_SERVER['HTTP_X_PURPOSE'] ?? '')) === 'preview';
}

/** Einen Seitenaufruf zaehlen. Fehler duerfen die Seite niemals stoeren. */
function stats_record_view(string $slug, ?array $settings = null): void
{
    $settings = $settings ?? read_settings();
    if (!stats_enabled($settings)) {
        return;
    }
    if (is_logged_in()) {
        return;
    }
    if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
        return;
    }
    $slug = trim($slug);
    if ($slug === '' || !valid_slug($slug)) {
        return;
    }
    if (stats_is_bot() || stats_is_prefetch()) {
        return;
    }
    // Pro Browser-Sitzung hoechstens einen Aufruf zaehlen. Der Merker liegt
    // nur in der bestehenden PHP-Session (weder Cookie noch IP in stats.json).
    if (!empty($_SESSION['stats_counted'])) {
        return;
    }
    $data = stats_read();
    $today = date('Y-m-d');
    if (!isset($data['days'][$today]) || !is_array($data['days'][$today])) {
        $data['days'][$today] = ['views' => 0, 'pages' => []];
    }
    $data['days'][$today]['views'] = (int)($data['days'][$today]['views'] ?? 0) + 1;
    if (!isset($data['days'][$today]['pages']) || !is_array($data['days'][$today]['pages'])) {
        $data['days'][$today]['pages'] = [];
    }
    $data['days'][$today]['pages'][$slug] = (int)($data['days'][$today]['pages'][$slug] ?? 0) + 1;
    $data['total'] = (int)($data['total'] ?? 0) + 1;
    // Aeltere Tage fallen heraus, damit die Datei nicht unbegrenzt waechst.
    $cutoff = date('Y-m-d', strtotime('-' . WW_STATS_RETENTION_DAYS . ' days'));
    foreach ($data['days'] as $day => $entry) {
        if ((string)$day < $cutoff) {
            unset($data['days'][$day]);
        }
    }
    ksort($data['days']);
    // Schreibfehler (z. B. fehlende Rechte) bewusst still schlucken.
    if (@write_json('stats.json', $data)) {
        $_SESSION['stats_counted'] = 1;
    }
}

function stats_clear(): bool
{
    return write_json('stats.json', ['total' => 0, 'days' => []]);
}

/** Aufrufe eines einzelnen Tages: 0 = heute, 1 = gestern ... */
function stats_day_views(array $data, int $daysAgo = 0): int
{
    $key = date('Y-m-d', strtotime('-' . max(0, $daysAgo) . ' days'));
    return (int)($data['days'][$key]['views'] ?? 0);
}

/** Verlauf der letzten $days Tage in aufsteigender Reihenfolge (heute zuletzt). */
function stats_chart(array $data, int $days = 30): array
{
    $days = max(1, $days);
    $dayMap = is_array($data['days'] ?? null) ? $data['days'] : [];
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $key = date('Y-m-d', strtotime('-' . $i . ' days'));
        $out[] = [
            'date' => $key,
            'views' => (int)($dayMap[$key]['views'] ?? 0),
        ];
    }
    return $out;
}

/** Summe der letzten $days Tage (heute mitgezaehlt). */
function stats_recent_views(array $data, int $days = 7): int
{
    $sum = 0;
    foreach (stats_chart($data, $days) as $row) {
        $sum += (int)$row['views'];
    }
    return $sum;
}

/** Beliebteste Seiten der letzten $days Tage: slug => Aufrufe, absteigend. */
function stats_top_pages(array $data, int $days = 30, int $limit = 10): array
{
    $days = max(1, $days);
    $since = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    $totals = [];
    foreach (($data['days'] ?? []) as $day => $entry) {
        if ((string)$day < $since || !is_array($entry)) {
            continue;
        }
        foreach (($entry['pages'] ?? []) as $slug => $count) {
            $slug = (string)$slug;
            $count = (int)$count;
            if ($slug === '' || $count <= 0) {
                continue;
            }
            $totals[$slug] = (int)($totals[$slug] ?? 0) + $count;
        }
    }
    arsort($totals);
    if ($limit > 0) {
        $totals = array_slice($totals, 0, $limit, true);
    }
    return $totals;
}
