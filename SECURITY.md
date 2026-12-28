# Sicherheit

Stand: 2026-12-29

## TinyMCE 6.8.5

WikiWise bündelt TinyMCE **6.8.5** lokal. Das Bundle entspricht dem offiziellen
npm-Paket, enthält aber die in
[`assets/tinymce/PATCHES.md`](assets/tinymce/PATCHES.md) dokumentierten lokalen
Sicherheits-Patches. Die 6.x-Reihe ist sicherheitstechnisch abgekündigt: 6.8.6
(2025-05-29) enthält nur eine Änderung an der `Notices`-Datei, keine
Sicherheitsfixes. Für die folgenden bekannten Lücken gibt es keinen offiziellen
6.x-Patch:

| Lücke | Bedeutung für WikiWise |
|---|---|
| CVE-2026-47760 / GHSA-mh5m-5hw4-5c69 | XSS über verschachtelte SVG-Elemente; serverseitig entfernt, Client-Fix nicht backportiert |
| CVE-2026-47759 / GHSA-q742-qvgc-gc2f | Stored XSS über `data-mce-src`, `data-mce-href`, `data-mce-style`; lokal gepatcht |
| CVE-2026-47761 / GHSA-vg35-5wq7-3x7w | Stored XSS im Media-Plugin über `data-mce-object`; lokal entschärft, serverseitig zusätzlich bereinigt |
| CVE-2026-116675 / GHSA-mf2p-h6hf-fcwm | Stored XSS über `data-mce-object`-Serialisierung; Media-Tags und Attribute lokal begrenzt, serverseitig bereinigt |
| CVE-2026-47762 / GHSA-v98h-vmpc-fpqv | Stored XSS über gefälschte `mce:protected`-Kommentare; lokal gepatcht |
| CVE-2024-29203 / GHSA-438c-3975-5x3f | Iframe-XSS; `sandbox_iframes` ist jetzt aktiv |
| CVE-2024-29881 / GHSA-5359-pvf2-pw78 | Externe SVGs über `object`/`embed`; `convert_unsafe_embeds` ist jetzt aktiv |
| GHSA-hr8p-3p6h-9fw3 (2026-12-03) | Stored XSS über Iframe-URLs mit eingebetteter `data:`-URI; lokal gepatcht (TINY-15344) |
| GHSA-4pv6-c8h9-q8v6 (2026-12-03) | Media-Plugin umging `sandbox_iframes`/`convert_unsafe_embeds` (Video/Audio-Platzhalter); lokal gepatcht (TINY-15349) + serverseitig `sandbox` und Host-Allowlist |
| GHSA-4fq4-f4jg-3vmx (2026-12-03) | `sandbox_iframes_exclusions`-Bypass (ab 7.0.0); die Option existiert in 6.8.5 nicht, Iframe-Hosts werden serverseitig geprüft |

Zusätzlich enthält 6.8.5 eine veraltete DOMPurify-Version (3.1.7). Ein
isolierter Austausch ist im kompilierten Bundle nicht praktikabel.

## Umgesetzte Schutzmassnahmen

1. **Serverseitige HTML-Allowlist** (`app/sanitize.php`)
   Seiteninhalte werden beim Schreiben und beim Lesen bereinigt. Entfernt
   werden unter anderem `script`, `style`, `object`, `embed`, `svg`,
   Formularelemente, Event-Handler, `data-mce-*`-Attribute, Kommentare und
   gefährliche URL-Schemata. CSS wird auf unkritische Eigenschaften begrenzt.
   Iframes sind nur von bekannten Video-Hosts erlaubt und werden zusätzlich
   mit `sandbox` und `referrerpolicy` ausgeliefert. Eigene Hosts können über
   den Filter `page_html_iframe_hosts` ergänzt werden.

2. **TinyMCE-Härtung**
   `sandbox_iframes`, `convert_unsafe_embeds`, `xss_sanitization` und eine
   restriktive `invalid_elements`-Liste sind im Seitenformular aktiviert. Über
   `admin_editor_config` lassen sie sich bei Bedarf gezielt anpassen. Fünf
   kleine Upstream-Fixes wurden lokal nachgezogen; Details und Grenzen stehen
   in [`assets/tinymce/PATCHES.md`](assets/tinymce/PATCHES.md).

3. **Upload-Schutz**
   Aktive Formate (PHP, HTML, JavaScript, SVG und ähnliche) sind im
   allgemeinen Dateimanager gesperrt; `data/uploads/.htaccess` verhindert
   zusätzlich die Ausführung aktiver Dateien.

4. **Markdown-Import** (`app/markdown.php`)
   Der Import escaped rohes HTML, statt es zu übernehmen. Links und Bilder
   sind auf `http(s)`, `mailto`, `tel` und relative Ziele beschränkt. Das
   erzeugte HTML läuft anschließend durch dieselbe serverseitige Allowlist
   wie regulär gespeicherte Seiten.

## Verbleibendes Risiko

Die serverseitige Allowlist verhindert, dass bekannte TinyMCE-Bypässe als
Stored XSS auf der öffentlichen Seite landen. Sie ersetzt aber keinen
vollständigen Editor-Patch: Ein XSS kann weiterhin im Admin-Editor ausgelöst
werden, wenn eine vertrauenswürdige Person bösartigen Inhalt einfügt. Das
Media-Plugin bleibt für die Video-Unterstützung aktiv.

Ein vollständiger Fix ist ein Upgrade auf eine gepflegte TinyMCE-Version
(aktuell 8.12.0, Stand 2026-12-29; die Dezember-Meldungen sind in
8.11.1 behoben). Ab TinyMCE 7 steht die Community-Version unter GPL-2.0-or-later
oder einer kommerziellen Lizenz; 6.8.5 ist noch MIT-lizenziert. Das Upgrade
wurde deshalb bewusst nicht vorgenommen, zumal es API- und
Konfigurationsänderungen erfordern würde.

## Prüfung

- PHP-Syntax und JS-Syntax werden vor dem Deploy geprüft.
- Die Allowlist wird mit Normal-, Video-, Iframe-, Accordion- und
  Angriffs-Payloads getestet.
- Nach dem Deploy werden Editor, Medienbibliothek, interne Links und die
  öffentliche Ausgabe in Deutsch und Englisch geprüft.
