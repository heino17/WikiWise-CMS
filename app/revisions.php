<?php
declare(strict_types=1);

/**
 * Fruehere Fassungen von Seiten (data/revisions.json).
 *
 * Bei jedem Speichern wird die bis dahin gueltige Fassung abgelegt, bevor die
 * neue geschrieben wird. Gespeichert wird eine vollstaendige Kopie der Seite
 * (derselbe Aufbau wie ein Eintrag in pages.json) samt Zeit, Benutzer und
 * Titel – so laesst sich jede Version ohne Nachbau wiederherstellen.
 *
 * Je Seite bleiben die letzten 20 Fassungen stehen (Filter
 * page_revisions_limit). Die Datei gehoert zum Inhalt und ist deshalb – anders
 * als Laufzeitdaten – Teil der Sicherungen.
 */

const WW_REVISIONS_PER_PAGE = 20;

/**
 * Wie viele Fassungen je Seite aufbewahrt werden (0–500, global in den
 * Einstellungen unter "revisions_limit", per Filter page_revisions_limit
 * aenderbar). 0 schaltet das Speichern von Versionen ab.
 */
function revisions_limit(): int
{
    $limit = WW_REVISIONS_PER_PAGE;
    if (function_exists('read_settings')) {
        $settings = read_settings();
        if (array_key_exists('revisions_limit', $settings)) {
            $limit = (int)$settings['revisions_limit'];
        }
    }
    if (function_exists('apply_filters')) {
        $limit = apply_filters('page_revisions_limit', $limit);
    }
    $limit = (int)$limit;
    if ($limit < 0) {
        $limit = 0;
    }
    if ($limit > 500) {
        $limit = 500;
    }
    return $limit;
}

/** Aktuelle Anzahl aller gespeicherten Fassungen und die Dateigroesse. */
function revisions_usage(): array
{
    $count = 0;
    foreach (revisions_read() as $list) {
        $count += is_array($list) ? count($list) : 0;
    }
    $path = function_exists('data_path') ? data_path('revisions.json') : '';
    $bytes = ($path !== '' && is_file($path)) ? (int)filesize($path) : 0;
    return ['count' => $count, 'bytes' => $bytes];
}

/**
 * Alle Seiten auf hoechstens $limit Fassungen kuerzen. Wird beim Aendern der
 * Einstellung aufgerufen, damit eine Verringerung (auch 0 = aus) sofort wirkt.
 * Liefert die Anzahl entfernter Fassungen.
 */
function revisions_trim(int $limit): int
{
    $limit = max(0, min(500, $limit));
    $all = revisions_read();
    $changed = false;
    $removed = 0;
    foreach ($all as $slug => $list) {
        if (!is_array($list)) {
            unset($all[$slug]);
            $changed = true;
            continue;
        }
        if ($limit === 0) {
            $removed += count($list);
            unset($all[$slug]);
            $changed = true;
            continue;
        }
        if (count($list) > $limit) {
            $removed += count($list) - $limit;
            $all[$slug] = array_slice($list, 0, $limit);
            $changed = true;
        }
    }
    if ($changed) {
        revisions_write($all);
    }
    return $removed;
}

/** Alle Fassungen aus data/revisions.json: slug => Liste (neueste zuerst). */
function revisions_read(): array
{
    $data = read_json('revisions.json', []);
    if (!is_array($data)) {
        return [];
    }
    $clean = [];
    foreach ($data as $slug => $list) {
        $slug = (string)$slug;
        if ($slug === '' || !is_array($list)) {
            continue;
        }
        $items = [];
        foreach ($list as $entry) {
            if (!is_array($entry) || !is_array($entry['page'] ?? null)) {
                continue;
            }
            $items[] = $entry;
        }
        if ($items !== []) {
            $clean[$slug] = $items;
        }
    }
    return $clean;
}

function revisions_write(array $all): bool
{
    if ($all === []) {
        // Leeres Objekt statt Liste: revisions.json bleibt eine Zuordnung
        // slug => Fassungen, auch wenn gerade nichts darin steht.
        $all = new stdClass();
    }
    return write_json('revisions.json', $all);
}

/** Fassungen einer Seite, neueste zuerst. */
function revisions_for(string $slug): array
{
    $all = revisions_read();
    $list = $all[$slug] ?? [];
    return is_array($list) ? $list : [];
}

/** Anzahl gespeicherter Fassungen einer Seite. */
function revisions_count(string $slug): int
{
    return count(revisions_for($slug));
}

/**
 * Hat sich zwischen alter und neuer Fassung wirklich etwas geaendert?
 * Der Zeitstempel 'updated' zaehlt nicht: Ein Speichern ohne Aenderung soll
 * keine doppelte Version anlegen.
 */
function revisions_changed(array $old, array $new): bool
{
    unset($old['updated'], $new['updated']);
    return $old != $new;
}

/**
 * Eine Fassung ablegen (die bisherige Seite eines Slugs).
 *
 * $user ist der Benutzername; fehlt er, wird der angemeldete Benutzer genommen.
 */
function revisions_record(string $slug, array $page, ?string $user = null): bool
{
    $slug = trim($slug);
    if ($slug === '' || $page === []) {
        return false;
    }
    if ($user === null) {
        $current = function_exists('current_user') ? current_user() : null;
        $user = is_array($current) ? (string)($current['username'] ?? '') : '';
    }
    $limit = revisions_limit();
    if ($limit === 0) {
        return false;
    }
    $stored = normalize_page($page);
    $stored['slug'] = $slug;

    $all = revisions_read();
    $list = isset($all[$slug]) && is_array($all[$slug]) ? $all[$slug] : [];
    $id = bin2hex(random_bytes(6));
    $tries = 0;
    while ($tries < 5) {
        $exists = false;
        foreach ($list as $entry) {
            if ((string)($entry['id'] ?? '') === $id) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            break;
        }
        $id = bin2hex(random_bytes(6));
        $tries++;
    }
    $entry = [
        'id' => $id,
        'time' => now_iso(),
        'user' => trim((string)$user),
        'title' => (string)($stored['title'] ?? $slug),
        'status' => (string)($stored['status'] ?? 'draft'),
        'lang' => (string)($stored['lang'] ?? ''),
        'page' => $stored,
    ];
    array_unshift($list, $entry);
    if (count($list) > $limit) {
        $list = array_slice($list, 0, $limit);
    }
    $all[$slug] = array_values($list);
    return revisions_write($all);
}

/** Fassungen mitnehmen, wenn eine Seite einen neuen Slug bekommt. */
function revisions_move(string $from, string $to): void
{
    $from = trim($from);
    $to = trim($to);
    if ($from === '' || $to === '' || $from === $to) {
        return;
    }
    $all = revisions_read();
    $source = isset($all[$from]) && is_array($all[$from]) ? $all[$from] : [];
    if ($source === []) {
        return;
    }
    unset($all[$from]);
    $target = isset($all[$to]) && is_array($all[$to]) ? $all[$to] : [];
    $merged = array_merge($source, $target);
    // Neueste zuerst; gleiche Zeiten behalten die bisherige Reihenfolge.
    usort($merged, static function (array $a, array $b): int {
        return strcmp((string)($b['time'] ?? ''), (string)($a['time'] ?? ''));
    });
    $limit = revisions_limit();
    if (count($merged) > $limit) {
        $merged = array_slice($merged, 0, $limit);
    }
    $all[$to] = array_values($merged);
    revisions_write($all);
}

/** Fassungen einer Seite entfernen (beim Loeschen der Seite). */
function revisions_forget(string $slug): void
{
    $slug = trim($slug);
    if ($slug === '') {
        return;
    }
    $all = revisions_read();
    if (!isset($all[$slug])) {
        return;
    }
    unset($all[$slug]);
    revisions_write($all);
}

/** Eine einzelne Fassung anhand ihrer Kennung finden. */
function revisions_find(string $slug, string $id): ?array
{
    $slug = trim($slug);
    $id = trim($id);
    if ($slug === '' || $id === '') {
        return null;
    }
    foreach (revisions_for($slug) as $entry) {
        if ((string)($entry['id'] ?? '') === $id) {
            return $entry;
        }
    }
    return null;
}

/**
 * Aus einer alten Fassung wieder eine gueltige Seite machen.
 *
 * Der Slug bleibt der aktuelle (die Fassung wandert beim Umbenennen mit).
 * Bei Systemseiten bleiben die gesperrten Felder (Sprache, Status,
 * Menuepunkte, Uebersetzungen, Reihenfolge) unveraendert, damit eine
 * Wiederherstellung sie nicht aus dem Tritt bringt.
 */
function revisions_prepare_restore(array $snapshot, array $current, string $slug): array
{
    $restored = normalize_page($snapshot);
    $restored['slug'] = $slug;
    if ((string)($restored['created'] ?? '') === '') {
        $restored['created'] = (string)($current['created'] ?? now_iso());
    }
    if ((string)($current['system'] ?? '') !== '') {
        $locked = [
            'lang', 'status', 'show_in_header', 'show_in_sidebar', 'show_in_footer',
            'translations', 'parent', 'order', 'system',
        ];
        foreach ($locked as $key) {
            if (array_key_exists($key, $current)) {
                $restored[$key] = $current[$key];
            }
        }
        $restored = normalize_page($restored);
        $restored['slug'] = $slug;
    }
    $restored['updated'] = now_iso();
    return $restored;
}
