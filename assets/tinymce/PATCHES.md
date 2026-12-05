# Lokale TinyMCE-Patches

Basis: offizielles TinyMCE **6.8.5** (npm, 2024-10-10). Die Dateien bleiben
lizenziert unter der MIT-Lizenz des Upstream-Projekts. Änderungen werden bei
einem späteren Upgrade nicht automatisch übernommen.

## Angewendet

### 1. `data-mce-*`-Attribute nicht mehr als Quelle für `src`/`href`/`style`

Dateien: `tinymce.js`, `tinymce.min.js`

Im Parser werden eingehende `data-mce-src`, `data-mce-href` und
`data-mce-style` entfernt, bevor die normalen Attribute verarbeitet werden.
Damit können gefälschte interne Attribute keine geprüften URLs oder Styles
überschreiben. Entspricht dem Upstream-Fix für CVE-2026-47759 / TINY-14333
(7.9.3 / 8.5.1).

### 2. Gefälschte `mce:protected`-Kommentare verwerfen

Dateien: `tinymce.js`, `tinymce.min.js`

WikiWise nutzt die TinyMCE-Option `protect` nicht. Kommentare mit dem Präfix
`mce:protected ` werden deshalb nicht mehr als Rohtext wiederhergestellt,
sondern entfernt. Das entspricht der Schutzrichtung von CVE-2026-47762 /
TINY-14353 (7.9.3 / 8.5.1). Wer `protect` künftig einsetzen will, muss den
Upstream-Fix vollständig übernehmen.

### 3. Media-Plugin: nur bekannte Medien-Elemente und sichere Attribute

Dateien: `plugins/media/plugin.js`, `plugins/media/plugin.min.js`

`data-mce-object` wird auf `iframe`, `video`, `audio`, `object` und `embed`
begrenzt. Attribute aus `data-mce-p-*` werden nicht übernommen, wenn sie
Event-Handler (`on*`), `srcdoc`, `formaction`, `xlink:href` oder aktive
URL-/CSS-Schemata (`javascript:`, `vbscript:`, `data:`, `expression(`)
enthalten. Das reduziert die Angriffsfläche von CVE-2026-47761 / TINY-14357
(7.9.3 / 8.5.1). Der spätere Upstream-Fix für CVE-2026-116675 (8.9.3) nutzt
ein inertes Dokument, um Elemente erst nach der Bereinigung zu erzeugen. In
6.8.5 wird an dieser Stelle nur ein AST-Knoten gebaut; die lokale Begrenzung
auf bekannte Medien-Tags und sichere Attribute deckt die gemeldeten Vektoren
ab. Zusätzlich entfernt die serverseitige Allowlist gespeicherte
Platzhalter-Attribute.

### 4. `data:` nur noch am Anfang einer URL als Data-URI erkennen

Dateien: `tinymce.js`, `tinymce.min.js`

Die Erkennung von Data-URIs ist auf `^data:` verankert. Zusätzlich verarbeitet
der Base64-Bildfilter nur noch echte `<img>`-Elemente. Damit kann ein
`iframe`-`src` wie `https://www.youtube.com/data:text/html;base64,...` nicht
mehr als Data-URI missverstanden und in eine `blob:`-URL umgeschrieben werden.
Entspricht TINY-15344 (8.11.1).

### 5. Media-Plugin wendet Iframe-/Embed-Optionen erneut an

Dateien: `plugins/media/plugin.js`, `plugins/media/plugin.min.js`

Beim erneuten Parsen von Medieninhalt (Vorschau und gespeicherte
`data-mce-html`-Inhalte) werden `sandbox_iframes` und
`convert_unsafe_embeds` mitgegeben. Dadurch gilt die Härtung auch für
Iframes innerhalb von `video`/`audio` und für wiederhergestellte
Medien-Platzhalter. Entspricht TINY-15349 (8.11.1).
`sandbox_iframes_exclusions` existiert in 6.8.5 nicht und wird nicht gesetzt.

## Bewusst nicht übernommen

- **CVE-2026-47760 / TINY-11332** (verschachtelte SVGs): Der Fix in 7.1.0 ist
  eine umfangreiche Sanitizer-Änderung. SVG wird serverseitig vollständig
  entfernt und im Editor über `invalid_elements` gesperrt.
- **DOMPurify-Update**: Der Sanitizer ist in `tinymce.js` und
  `tinymce.min.js` eingebettet; ein isolierter Austausch ist nicht wartbar.
- **TINY-15348** (URL-Konvertierung und `sandbox_iframes_exclusions`): Die
  Exclusions-Option gibt es in 6.8.5 nicht. Backslashes und Steuerzeichen in
  URLs werden serverseitig abgelehnt; Iframes werden unabhängig vom Host
  geprüft und mit `sandbox` ausgeliefert.

## Prüfung nach Änderungen

```sh
node --check assets/tinymce/tinymce.js
node --check assets/tinymce/tinymce.min.js
node --check assets/tinymce/plugins/media/plugin.js
node --check assets/tinymce/plugins/media/plugin.min.js
```

Zusätzlich im Editor prüfen: Video einfügen/bearbeiten, YouTube-Iframe,
Bild mit Link, Accordion, Speichern und erneutes Laden.
