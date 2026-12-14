<?php
declare(strict_types=1);

/**
 * Dauerhafte Weiterleitungen (301).
 *
 * Wird eine Seite umbenannt, merkt sich die Installation die alte Adresse.
 * Wer noch den alten Link hat, landet weiterhin richtig statt auf der
 * 404-Seite. Abgelegt wird das in data/redirects.json – eine flache Liste
 * "alte-adresse" => {to, created}.
 */

/** Gespeicherte Weiterleitungen, aufgeraeumt (kein Selbstbezug, keine Leichen). */
function read_redirects(): array
{
    $data = read_json('redirects.json', []);
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    foreach ($data as $from => $info) {
        $from = strtolower(trim((string)$from));
        if ($from === '' || !is_array($info) || !valid_slug($from)) {
            continue;
        }
        $to = strtolower(trim((string)($info['to'] ?? '')));
        if ($to === '' || $to === $from || !valid_slug($to)) {
            continue;
        }
        $out[$from] = ['to' => $to, 'created' => (string)($info['created'] ?? '')];
    }
    return $out;
}

function write_redirects(array $map): bool
{
    return write_json('redirects.json', $map);
}

/**
 * Alte Adresse merken. Zeigten schon andere Eintraege auf die alte Adresse,
 * werden sie gleich auf das neue Ziel umgebogen – so entstehen keine Ketten
 * (a -> b -> c), die Suchmaschinen nur langsam abbauen.
 */
function redirect_remember(string $from, string $to): void
{
    $from = strtolower(trim($from));
    $to = strtolower(trim($to));
    if ($from === '' || $to === '' || $from === $to || !valid_slug($from) || !valid_slug($to)) {
        return;
    }
    $map = read_redirects();
    unset($map[$to]);
    foreach ($map as $source => $info) {
        if ((string)($info['to'] ?? '') === $from) {
            $map[$source]['to'] = $to;
        }
    }
    $map[$from] = ['to' => $to, 'created' => now_iso()];
    write_redirects($map);
}

/**
 * Beim Loeschen einer Seite: Eintraege, die von ihr weg oder auf sie zeigen,
 * werden entfernt. Sonst schickte die Weiterleitung Besucher ins Nichts.
 */
function redirect_forget_page(string $slug): void
{
    $slug = strtolower(trim($slug));
    if ($slug === '') {
        return;
    }
    $map = read_redirects();
    $before = count($map);
    unset($map[$slug]);
    foreach ($map as $source => $info) {
        if ((string)($info['to'] ?? '') === $slug) {
            unset($map[$source]);
        }
    }
    if (count($map) !== $before) {
        write_redirects($map);
    }
}

/**
 * Ziel einer alten Adresse oder null. Ketter wird aufgeloest; zeigt das Ende
 * auf keine veroeffentlichte Seite, bleibt es beim 404 – eine Weiterleitung
 * auf die Fehlerseite hilft niemandem.
 */
function redirect_target(string $slug): ?string
{
    $slug = strtolower(trim($slug));
    if ($slug === '') {
        return null;
    }
    $map = read_redirects();
    if (!isset($map[$slug])) {
        return null;
    }
    $pages = read_pages();
    $seen = [$slug => true];
    $current = (string)$map[$slug]['to'];
    for ($hop = 0; $hop < 10; $hop++) {
        if (isset($seen[$current])) {
            return null; // Ringschluss
        }
        $seen[$current] = true;
        $page = $pages[$current] ?? null;
        if (is_array($page)) {
            return page_is_published($page) ? $current : null;
        }
        if (!isset($map[$current])) {
            return null;
        }
        $current = (string)$map[$current]['to'];
    }
    return null;
}

/**
 * Prueft die alte Adresse und schickt bei Bedarf 301 auf die neue. Gibt true
 * zurueck, wenn weitergeleitet wurde (dann ist die Anfrage beendet).
 * Die Anfrage-Parameter wandern mit, damit z. B. ?ref=… nicht verloren geht.
 */
function send_page_redirect(string $slug): bool
{
    $target = redirect_target($slug);
    if ($target === null) {
        return false;
    }
    $query = (string)($_SERVER['QUERY_STRING'] ?? '');
    $location = url($target) . ($query !== '' ? '?' . $query : '');
    http_response_code(301);
    header('Location: ' . $location);
    header('Cache-Control: public, max-age=86400');
    exit;
}
