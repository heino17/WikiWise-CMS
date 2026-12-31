<?php
declare(strict_types=1);

/**
 * TOTP (RFC 6238) – der 6-stellige Code aus Authenticator-Apps.
 *
 * Bewusst schlank und nur mit PHP-Bordmitteln gebaut (hash_hmac + base32
 * von Hand), damit das CMS ohne Composer und ohne Erweiterungen laeuft.
 * Das Geheimnis liegt als Base32 im Benutzerkonto (users.json); wer die
 * Datei lesen kann, kann ohnehin auch die gehashten Passwoerter lesen –
 * es gibt in PHP keinen Schluesselbund, der das verhindern wuerde.
 */

/** Erzeugt ein neues Base32-Geheimnis (20 Bytes = 160 Bit, 32 Zeichen). */
function totp_new_secret(): string
{
    return totp_base32_encode(random_bytes(20));
}

/** Bytes -> Base32 (RFC 4648, Alphabet A-Z2-7, ohne Fuellzeichen). */
function totp_base32_encode(string $bytes): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    $len = strlen($bytes);
    for ($i = 0; $i < $len; $i++) {
        $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $chunk = str_pad($chunk, 5, '0');
        $out .= $alphabet[bindec($chunk)];
    }
    return $out;
}

/** Base32 -> Bytes; null bei ungueltigem Eingang. */
function totp_base32_decode(string $secret): ?string
{
    $secret = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '');
    if ($secret === '') {
        return null;
    }
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    $len = strlen($secret);
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos($alphabet, $secret[$i]);
        if ($pos === false) {
            return null;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $chunk) {
        if (strlen($chunk) < 8) {
            break;
        }
        $out .= chr(bindec($chunk));
    }
    return $out === '' ? null : $out;
}

/** Zeitgestempel -> TOTP-Code (30s-Schritt, 6 Stellen). */
function totp_code_at(string $secret, int $timestamp): string
{
    $key = totp_base32_decode($secret);
    if ($key === null || $key === '') {
        return '';
    }
    $counter = (int)floor($timestamp / 30);
    $msg = pack('J', $counter);
    $hash = hash_hmac('sha1', $msg, $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $value = ((ord($hash[$offset]) & 0x7f) << 24)
        | (ord($hash[$offset + 1]) << 16)
        | (ord($hash[$offset + 2]) << 8)
        | ord($hash[$offset + 3]);
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Aktueller Code fuer ein Geheimnis. */
function totp_current_code(string $secret): string
{
    return totp_code_at($secret, time());
}

/**
 * Prueft einen eingegebenen Code gegen das aktuelle und die beiden
 * Nachbar-Zeitfenster (±1 Schritt = ±30 s Uhren-Toleranz). Leerzeichen
 * und Bindestriche im Eingabefeld sind erlaubt (Apps zeigen oft 123 456).
 */
function totp_verify(string $secret, string $code, ?int $timestamp = null): bool
{
    $code = preg_replace('/[\s\-]/', '', trim($code)) ?? '';
    if (!preg_match('/^\d{6}$/', $code)) {
        return false;
    }
    $t = $timestamp ?? time();
    foreach ([-30, 0, 30] as $delta) {
        if (hash_equals(totp_code_at($secret, $t + $delta), $code)) {
            return true;
        }
    }
    return false;
}

/** Gruppenformat fuer die Anzeige: XXXX XXXX ... */
function totp_secret_display(string $secret): string
{
    $clean = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '');
    return trim(chunk_split($clean, 4, ' '));
}

/**
 * otpauth-URI fuer QR-Codes (RFC 4226/6238-Appendizes):
 * otpauth://totp/Issuer:Account?secret=...&issuer=...
 */
function totp_otpauth_uri(string $secret, string $account, string $issuer): string
{
    $label = rawurlencode($issuer) . ':' . rawurlencode($account);
    return 'otpauth://totp/' . $label
        . '?secret=' . strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '')
        . '&issuer=' . rawurlencode($issuer)
        . '&algorithm=SHA1&digits=6&period=30';
}

/**
 * QR-Code als SVG (string) zu einem Text – reine PHP-Bordmittel ueber die
 * mitgelieferte QR-Bibliothek in app/qr/ (Nayuki-Port, MIT, siehe NOTICE).
 * Leerer String, wenn etwas fehlschlaegt; die Einrichtung geht dann ueber
 * das von Hand einzugebende Geheimnis.
 */
function totp_qr_svg(string $text): string
{
    if (!is_file(APP_DIR . '/qr/QrCode.php')) {
        return '';
    }
    try {
        require_once APP_DIR . '/qr/Ecl.php';
        require_once APP_DIR . '/qr/Mode.php';
        require_once APP_DIR . '/qr/QrSegment.php';
        require_once APP_DIR . '/qr/QrCode.php';
        require_once APP_DIR . '/qr/Exceptions/FormatterException.php';
        require_once APP_DIR . '/qr/Output/Formatter.php';
        require_once APP_DIR . '/qr/Output/Svg.php';
        $qr = \KrivArt\QrCode\QrCode::encodeText($text, new \KrivArt\QrCode\Ecl(\KrivArt\QrCode\Ecl::MEDIUM));
        $svg = new \KrivArt\QrCode\Output\Svg($qr, 512, 512, 4);
        $out = $svg->output();
        return is_string($out) ? $out : '';
    } catch (\Throwable $e) {
        return '';
    }
}
