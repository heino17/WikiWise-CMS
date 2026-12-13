<?php
declare(strict_types=1);

/**
 * Vorschau-Links fuer Entwuerfe.
 *
 * Jede Seite kann einen zufaelligen Schluessel bekommen. Wer den Link kennt,
 * sieht die Seite auch dann, wenn sie noch Entwurf ist – ohne Anmeldung. Der
 * Schluessel liegt bewusst nicht in pages.json: So wandert er nicht in
 * Seiten-Exporte oder Demo-Archive, und "neu erzeugen" trifft nur diesen einen
 * Link.
 *
 * Datei: data/preview.json
 *   { "slug": { "token": "…", "created": "2026-12-13T10:00:00+00:00" } }
 */

/** Alle Schluessel als slug => [token, created]. */
function read_preview_tokens(): array
{
    // read_json()/write_json() ergaenzen den data/-Pfad selbst – hier nur der Dateiname.
    $data = read_json('preview.json', []);
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    foreach ($data as $slug => $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $token = (string)($entry['token'] ?? '');
        if ($token === '') {
            continue;
        }
        $out[(string)$slug] = [
            'token' => $token,
            'created' => (string)($entry['created'] ?? ''),
        ];
    }
    return $out;
}

function write_preview_tokens(array $tokens): bool
{
    return write_json('preview.json', $tokens);
}

/** Vorhandenen Schluessel einer Seite liefern, ohne einen neuen anzulegen. */
function preview_token(string $slug): string
{
    if ($slug === '') {
        return '';
    }
    $tokens = read_preview_tokens();
    return (string)($tokens[$slug]['token'] ?? '');
}

/**
 * Schluessel einer Seite liefern und beim ersten Aufruf anlegen. Der Wert
 * bleibt danach stabil, damit ein einmal verschickter Link gueltig bleibt.
 */
function preview_token_ensure(string $slug): string
{
    if ($slug === '') {
        return '';
    }
    $tokens = read_preview_tokens();
    $existing = (string)($tokens[$slug]['token'] ?? '');
    if ($existing !== '') {
        return $existing;
    }
    $token = bin2hex(random_bytes(16));
    $tokens[$slug] = ['token' => $token, 'created' => now_iso()];
    write_preview_tokens($tokens);
    return $token;
}

/** Neuen Schluessel erzeugen; der alte Link verliert damit seine Gueltigkeit. */
function preview_token_rotate(string $slug): string
{
    if ($slug === '') {
        return '';
    }
    $tokens = read_preview_tokens();
    $token = bin2hex(random_bytes(16));
    $tokens[$slug] = ['token' => $token, 'created' => now_iso()];
    write_preview_tokens($tokens);
    return $token;
}

/** Schluessel einer geloeschten Seite entfernen (Hygiene, kein Zwang). */
function preview_token_forget(string $slug): void
{
    if ($slug === '') {
        return;
    }
    $tokens = read_preview_tokens();
    if (!isset($tokens[$slug])) {
        return;
    }
    unset($tokens[$slug]);
    write_preview_tokens($tokens);
}

/** Schluessel pruefen. Zeitunabhaengiger Vergleich, leere Werte sind nie gueltig. */
function preview_token_matches(string $slug, string $given): bool
{
    if ($slug === '' || $given === '') {
        return false;
    }
    $expected = preview_token($slug);
    if ($expected === '') {
        return false;
    }
    return hash_equals($expected, $given);
}

/** Vollstaendiger Vorschau-Link einer Seite. */
function preview_url(string $slug): string
{
    $token = preview_token($slug);
    if ($token === '') {
        return '';
    }
    return url('vorschau/' . rawurlencode($slug) . '?t=' . rawurlencode($token));
}
