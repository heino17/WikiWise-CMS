<?php
declare(strict_types=1);

/**
 * Mailversand ohne externe Abhaengigkeiten.
 *
 * Es gibt keinen Schluesselbund in PHP: Was die Anwendung lesen kann, kann
 * jeder mit Dateizugriff auch lesen. Deshalb liegen die Zugangsdaten in einer
 * eigenen Datei `data/mail.json` (Rechte 0600), die weder in Snapshots noch in
 * Demo-Exporten landet. Wer das Passwort ganz aus dem Projektordner halten
 * will, setzt stattdessen die Umgebungsvariable WW_SMTP_PASSWORD.
 */

function mail_config_defaults(): array
{
    return [
        'mode' => 'smtp',       // smtp | mail | none
        'host' => '',
        'port' => 587,
        'secure' => 'tls',      // tls (STARTTLS) | ssl (SMTPS) | none
        'user' => '',
        'pass' => '',
        'from' => '',
        'from_name' => '',
        'verify' => true,       // TLS-Zertifikat pruefen
    ];
}

function mail_config_file(): string
{
    return data_path('mail.json');
}

/**
 * Versand-Konfiguration. Das Passwort aus der Umgebung hat Vorrang, damit es
 * auf Wunsch gar nicht im Projektordner liegt.
 */
function mail_config(): array
{
    $raw = read_json('mail.json', []);
    $cfg = array_merge(mail_config_defaults(), is_array($raw) ? $raw : []);

    $env = getenv('WW_SMTP_PASSWORD');
    if (is_string($env) && $env !== '') {
        $cfg['pass'] = $env;
        $cfg['pass_from_env'] = true;
    }

    if (!in_array((string)$cfg['mode'], ['smtp', 'mail', 'none'], true)) {
        $cfg['mode'] = 'smtp';
    }
    if (!in_array((string)$cfg['secure'], ['tls', 'ssl', 'none'], true)) {
        $cfg['secure'] = 'tls';
    }
    $cfg['port'] = max(1, min(65535, (int)$cfg['port']));
    $cfg['host'] = trim((string)$cfg['host']);
    $cfg['user'] = trim((string)$cfg['user']);
    $cfg['from'] = trim((string)$cfg['from']);
    $cfg['from_name'] = trim((string)$cfg['from_name']);
    $cfg['verify'] = !empty($cfg['verify']);
    $cfg['pass'] = (string)$cfg['pass'];
    return $cfg;
}

/**
 * Speichert die Versand-Konfiguration. Das Passwort wird nie zurueck ins
 * Formular gespielt; ein leeres Feld bedeutet "unveraendert lassen".
 */
function mail_config_write(array $cfg): bool
{
    // Bewusst die Datei lesen und nicht mail_config(): Der Wert aus
    // WW_SMTP_PASSWORD darf nie in mail.json landen. Ein leeres Passwortfeld
    // laesst nur das bereits gespeicherte Datei-Passwort stehen.
    $previousRaw = read_json('mail.json', []);
    $previousPass = is_array($previousRaw) ? (string)($previousRaw['pass'] ?? '') : '';
    $data = [
        'mode' => in_array((string)($cfg['mode'] ?? ''), ['smtp', 'mail', 'none'], true) ? (string)$cfg['mode'] : 'smtp',
        'host' => trim((string)($cfg['host'] ?? '')),
        'port' => max(1, min(65535, (int)($cfg['port'] ?? 587))),
        'secure' => in_array((string)($cfg['secure'] ?? ''), ['tls', 'ssl', 'none'], true) ? (string)$cfg['secure'] : 'tls',
        'user' => trim((string)($cfg['user'] ?? '')),
        'pass' => array_key_exists('pass', $cfg) && (string)$cfg['pass'] !== ''
            ? (string)$cfg['pass']
            : $previousPass,
        'from' => trim((string)($cfg['from'] ?? '')),
        'from_name' => trim((string)($cfg['from_name'] ?? '')),
        'verify' => !empty($cfg['verify']),
    ];
    if (isset($cfg['pass_clear']) && $cfg['pass_clear']) {
        $data['pass'] = '';
    }
    $ok = write_json('mail.json', $data);
    if ($ok) {
        // Passwort nur fuer den Eigentuemer lesbar.
        @chmod(mail_config_file(), 0600);
    }
    return $ok;
}

/** Absenderadresse; ohne eigene Angabe die SMTP-Anmeldung, sonst noreply@host. */
function mail_from_address(array $cfg = []): string
{
    $cfg = $cfg === [] ? mail_config() : $cfg;
    $from = trim((string)($cfg['from'] ?? ''));
    if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return $from;
    }
    $user = trim((string)($cfg['user'] ?? ''));
    if ($user !== '' && filter_var($user, FILTER_VALIDATE_EMAIL)) {
        return $user;
    }
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/:\d+$/', '', $host) ?: 'localhost';
    $host = preg_replace('/[^a-z0-9.\-]/i', '', $host) ?: 'localhost';
    return 'noreply@' . $host;
}

/** Ist ueberhaupt ein Versand eingerichtet? */
function mail_ready(array $cfg = []): bool
{
    $cfg = $cfg === [] ? mail_config() : $cfg;
    if ((string)$cfg['mode'] === 'none') {
        return false;
    }
    if ((string)$cfg['mode'] === 'mail') {
        return $cfg['from'] !== '' || $cfg['user'] !== '';
    }
    return $cfg['host'] !== '' && $cfg['from'] !== '';
}

/** Kopfzeilen sind keine Textzeilen: CR/LF wuerden zusaetzliche Header erlauben. */
function mail_header_safe(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
}

/** Nicht-ASCII nach RFC 2047 kodieren, damit Umlaute in Kopfzeilen ankommen. */
function mail_encode_header(string $value): string
{
    $value = mail_header_safe($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('/[\x80-\xFF]/', $value)) {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
    return $value;
}

function mail_crlf(string $text): string
{
    return preg_replace("/\r\n|\r|\n/", "\r\n", $text) ?? $text;
}

/**
 * Baut die Nachricht (nur Text, UTF-8, base64). Der Absender bleibt immer die
 * eigene Domain – sonst scheitern SPF/DMARC und die Mail landet im Spam.
 */
function mail_build_message(array $cfg, string $to, string $subject, string $text, array $extraHeaders = []): string
{
    $from = mail_from_address($cfg);
    $fromName = mail_header_safe((string)($cfg['from_name'] ?? ''));
    $fromHeader = $fromName !== ''
        ? mail_encode_header($fromName) . ' <' . $from . '>'
        : $from;

    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/:\d+$/', '', $host) ?: 'localhost';
    $host = preg_replace('/[^a-z0-9.\-]/i', '', $host) ?: 'localhost';

    $headers = [
        'Date: ' . date('r'),
        'From: ' . $fromHeader,
        'To: <' . mail_header_safe($to) . '>',
        'Subject: ' . mail_encode_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $host . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'X-Mailer: WikiWise CMS ' . (defined('WIKIWISE_VERSION') ? WIKIWISE_VERSION : ''),
    ];
    foreach ($extraHeaders as $name => $value) {
        $name = mail_header_safe((string)$name);
        $value = mail_header_safe((string)$value);
        if ($name !== '' && $value !== '') {
            $headers[] = $name . ': ' . $value;
        }
    }

    $body = chunk_split(base64_encode(mail_crlf($text)), 76, "\r\n");
    return implode("\r\n", $headers) . "\r\n\r\n" . $body;
}

/**
 * Versendet eine Textmail. Liefert ['ok' => bool, 'error' => string].
 * Fehlertexte sind technisch und fuer die Admin-Anzeige gedacht; sie enthalten
 * nie das Passwort.
 */
function mail_send(string $to, string $subject, string $text, array $extraHeaders = []): array
{
    $to = mail_header_safe($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'invalid_recipient'];
    }
    $cfg = mail_config();

    if ((string)$cfg['mode'] === 'none') {
        return ['ok' => false, 'error' => 'disabled'];
    }

    if ((string)$cfg['mode'] === 'mail') {
        $message = mail_build_message($cfg, $to, $subject, $text, $extraHeaders);
        // mail() erwartet Kopfzeilen und Rumpf getrennt.
        $parts = explode("\r\n\r\n", $message, 2);
        $headers = $parts[0] . "\r\n";
        $body = $parts[1] ?? '';
        $ok = @mail($to, mail_encode_header($subject), $body, $headers);
        return $ok ? ['ok' => true, 'error' => ''] : ['ok' => false, 'error' => 'php_mail_failed'];
    }

    return smtp_send($cfg, $to, $subject, $text, $extraHeaders);
}

/**
 * Kleiner SMTP-Client: STARTTLS oder SMTPS, AUTH LOGIN/PLAIN.
 * Bewusst schlank – kein Composer, keine Bibliothek, dafuer nachvollziehbar.
 */
function smtp_send(array $cfg, string $to, string $subject, string $text, array $extraHeaders = []): array
{
    $host = (string)$cfg['host'];
    $port = (int)$cfg['port'];
    $secure = (string)$cfg['secure'];
    if ($host === '' || $port < 1) {
        return ['ok' => false, 'error' => 'not_configured'];
    }

    $verify = !empty($cfg['verify']);
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => $verify,
            'verify_peer_name' => $verify,
            'allow_self_signed' => !$verify,
            'SNI_enabled' => true,
        ],
    ]);

    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if ($fp === false) {
        return ['ok' => false, 'error' => 'connect: ' . ($errstr !== '' ? $errstr : 'failed') . ' (' . $errno . ')'];
    }
    stream_set_timeout($fp, 15);

    $read = static function () use ($fp): array {
        $code = 0;
        $lines = [];
        while (!feof($fp)) {
            $line = fgets($fp, 2048);
            if ($line === false) {
                break;
            }
            $lines[] = rtrim($line, "\r\n");
            $code = (int)substr($line, 0, 3);
            // "250-" heisst: es folgen weitere Zeilen.
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        return [$code, implode(' ', $lines)];
    };
    $cmd = static function (string $command) use ($fp, $read): array {
        @fwrite($fp, $command . "\r\n");
        return $read();
    };
    $fail = static function (string $step, array $reply) use ($fp): array {
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return ['ok' => false, 'error' => $step . ': ' . ($reply[1] !== '' ? $reply[1] : 'no response')];
    };

    $greeting = $read();
    if ((int)$greeting[0] !== 220) {
        fclose($fp);
        return ['ok' => false, 'error' => 'greeting: ' . $greeting[1]];
    }

    $hostname = (string)(gethostname() ?: 'localhost');
    $hostname = preg_replace('/[^a-z0-9.\-]/i', '', $hostname) ?: 'localhost';
    $ehlo = $cmd('EHLO ' . $hostname);
    $capabilities = (string)$ehlo[1];
    if ((int)$ehlo[0] !== 250) {
        $helo = $cmd('HELO ' . $hostname);
        $capabilities = (string)$helo[1];
        if ((int)$helo[0] !== 250) {
            return $fail('helo', $helo);
        }
    }

    if ($secure === 'tls') {
        $start = $cmd('STARTTLS');
        if ((int)$start[0] !== 220) {
            return $fail('starttls', $start);
        }
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
            fclose($fp);
            return ['ok' => false, 'error' => 'tls: ' . (function_exists('openssl_error_string') && openssl_error_string()
                ? (string)openssl_error_string()
                : 'handshake failed')];
        }
        $ehlo = $cmd('EHLO ' . $hostname);
        $capabilities = (string)$ehlo[1];
        if ((int)$ehlo[0] !== 250) {
            return $fail('ehlo', $ehlo);
        }
    }

    $user = (string)$cfg['user'];
    $pass = (string)$cfg['pass'];
    if ($user !== '') {
        $authLine = '';
        if (preg_match('/AUTH[ =][^\r\n]*/i', $capabilities, $m)) {
            $authLine = strtoupper($m[0]);
        }
        $usePlain = $authLine !== '' && strpos($authLine, 'PLAIN') !== false && strpos($authLine, 'LOGIN') === false;
        if ($usePlain) {
            $reply = $cmd('AUTH PLAIN ' . base64_encode("\0" . $user . "\0" . $pass));
            if ((int)$reply[0] !== 235) {
                return $fail('auth', $reply);
            }
        } else {
            $reply = $cmd('AUTH LOGIN');
            if ((int)$reply[0] !== 334) {
                return $fail('auth', $reply);
            }
            $reply = $cmd(base64_encode($user));
            if ((int)$reply[0] !== 334) {
                return $fail('auth', $reply);
            }
            $reply = $cmd(base64_encode($pass));
            if ((int)$reply[0] !== 235) {
                return $fail('auth', $reply);
            }
        }
    }

    $from = mail_from_address($cfg);
    $reply = $cmd('MAIL FROM:<' . $from . '>');
    if ((int)$reply[0] !== 250) {
        return $fail('mail_from', $reply);
    }
    $reply = $cmd('RCPT TO:<' . $to . '>');
    if ((int)$reply[0] !== 250 && (int)$reply[0] !== 251) {
        return $fail('rcpt_to', $reply);
    }
    $reply = $cmd('DATA');
    if ((int)$reply[0] !== 354) {
        return $fail('data', $reply);
    }

    $message = mail_build_message($cfg, $to, $subject, $text, $extraHeaders);
    $message = str_replace("\r\n.", "\r\n..", $message);
    @fwrite($fp, $message . "\r\n.\r\n");
    $reply = $read();
    if ((int)$reply[0] !== 250) {
        return $fail('send', $reply);
    }

    @fwrite($fp, "QUIT\r\n");
    $read();
    fclose($fp);

    return ['ok' => true, 'error' => ''];
}

/** Testmail an die eingerichtete Empfaengeradresse. */
function mail_send_test(string $to): array
{
    $cfg = mail_config();
    $site = function_exists('read_settings') ? (string)(read_settings()['site_title'] ?? 'WikiWise CMS') : 'WikiWise CMS';
    $subject = sprintf('Testmail von %s', $site);
    $body = "Diese Testmail kommt von WikiWise CMS.\n\n"
        . 'Zeit: ' . date('d.m.Y H:i:s') . "\n"
        . 'Art: ' . $cfg['mode'] . ($cfg['mode'] === 'smtp' ? ' (' . $cfg['secure'] . ', ' . $cfg['host'] . ':' . $cfg['port'] . ')' : '') . "\n"
        . 'Absender: ' . mail_from_address($cfg) . "\n\n"
        . "Wenn diese Mail angekommen ist, funktioniert der Versand.\n";
    return mail_send($to, $subject, $body);
}
