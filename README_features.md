# WikiWise CMS – Funktionen & Bedienung

Diese Datei beschreibt den **tatsächlichen Funktionsumfang** und die **Bedienung** des CMS, wie er im Code umgesetzt ist. Sie ergänzt `README.md` (Überblick/Installation) und `SECURITY.md` (Sicherheitsmodell). Die englische Fassung steht in [`README_features.en.md`](README_features.en.md) (Überblick: [`README.en.md`](README.en.md)).

- **Stand:** Dezember 2026
- **Version:** 1.109.16
- **System:** dateibasiertes PHP-CMS ohne Datenbank
- **Alle Daten** liegen in `data/` (JSON + Uploads). Eine Ordnerkopie ist ein vollständiges Backup.

---

## Inhalt

1. [Grundprinzip & Datenhaltung](#1-grundprinzip--datenhaltung)
2. [Installation & erster Login](#2-installation--erster-login)
3. [Anmeldung, Rollen, Kontosperre](#3-anmeldung-rollen-kontosperre)
4. [Admin-Dashboard](#4-admin-dashboard)
5. [Seitenverwaltung](#5-seitenverwaltung)
6. [Seiten-Editor (TinyMCE)](#6-seiten-editor-tinymce)
7. [Schlagworte](#7-schlagworte)
8. [Seitenstruktur & Menüs](#8-seitenstruktur--menüs)
9. [Dateien (Upload-Ordner)](#9-dateien-upload-ordner)
10. [Einstellungen](#10-einstellungen)
11. [Farbwelten, Hell/Dunkel, Hintergründe](#11-farbwelten-helldunkel-hintergründe)
12. [Sprachen & Mehrsprachigkeit](#12-sprachen--mehrsprachigkeit)
13. [Fluss-Ansicht](#13-fluss-ansicht)
14. [Frontend-Bedienung](#14-frontend-bedienung)
15. [Themes](#15-themes)
16. [Cookie-Hinweis](#16-cookie-hinweis)
17. [Sicherung & Wiederherstellung](#17-sicherung--wiederherstellung)
18. [Offline-Modus](#18-offline-modus)
19. [Markdown-Import & -Export](#19-markdown-import---export)
20. [Plugins, Hooks & Filter](#20-plugins-hooks--filter)
21. [Sicherheitsverhalten (Kurzfassung)](#21-sicherheitsverhalten-kurzfassung)
22. [Barrierefreiheit](#22-barrierefreiheit)
23. [Kontaktformular & Postfach](#23-kontaktformular--postfach)
24. [Suchmaschinen, Sitemap & Weiterleitungen](#24-suchmaschinen-sitemap--weiterleitungen)
25. [Voraussetzungen & Grenzen](#25-voraussetzungen--grenzen)

---

## 1. Grundprinzip & Datenhaltung

- Kein Datenbank-Server: Seiten, Benutzer, Menüs, Einstellungen liegen als JSON-Dateien in `data/`.
- Schreibvorgänge sind atomar (temporäre Datei + `flock` + `rename`), damit bei parallelen Zugriffen keine halben Dateien entstehen.
- `data/` ist per `.htaccess` gesperrt – **außer** `data/uploads/` (öffentlich lesbar).
- Kaputte JSON-Dateien werden beim Lesen erkannt und vor dem Überschreiben als `.kaputt`-Kopie unter `data/corrupt/` gesichert (höchstens 20 Kopien je Datei, eigener `.htaccess`-Schutz); siehe Abschnitt 17.
- Alle Ausgaben werden escaped (`e()`), Seiteninhalte zusätzlich serverseitig bereinigt (HTML-Allowlist).

| Datei / Ordner | Inhalt |
|---|---|
| `data/pages.json` | Alle Seiten inkl. Inhalt, Status, Sprache, Tags, Struktur |
| `data/users.json` | Benutzer mit Passwort-Hash, Rolle, E-Mail, Sperrstatus |
| `data/menus.json` | Menü-Zuordnung und Labels (Header/Sidebar/Footer) |
| `data/settings.json` | Globale Einstellungen |
| `data/ratelimit.json` | Fehlversuche beim Login pro IP-Kennung (Laufzeitdaten, IP nur als Hash) |
| `data/login-log.json` | Anmeldeversuche der letzten 30 Tage (Laufzeitdaten, IP nur als Hash) |
| `data/stats.json` | Besucherstatistik: Aufrufe je Tag und Seite der letzten 365 Tage (Laufzeitdaten, ohne Statistik-Cookies/IPs, höchstens ein Aufruf pro Browser-Sitzung) |
| `data/revisions.json` | Frühere Fassungen der Seiten (je Seite die letzten 20, vollständige Kopie) |
| `data/uploads/` | Medien & Dateien (mit schützender `.htaccess`) |
| `data/snapshots/` | Server-Snapshots (ZIP, per `.htaccess` gesperrt) |
| `data/corrupt/` | Automatische `.kaputt`-Kopien beschädigter JSON-Dateien (per `.htaccess` gesperrt, nicht in Sicherungen) |
| `data/readme-cache/` | Zwischengespeicherte README-Kopien vom GitHub-Rückfall (nicht in Sicherungen) |
| `demos/` | Mitgelieferte Demo-Archive (`*.zip`), erscheinen als Auswahlliste; Details in `demos/README.md` |

---

## 2. Installation & erster Login

1. Projektordner in den Webroot kopieren (z. B. `/cms-wikiwise/`).
2. URL im Browser öffnen. Solange **kein Benutzer** existiert, leitet das System automatisch auf den Installer (`/admin/install`) um – jeder andere Pfad ebenfalls.
3. Installer-Formular ausfüllen:
   - **Seitentitel** (Standard: „WikiWise CMS“)
   - **Benutzername** (Pflicht)
   - **E-Mail** (optional)
   - **Passwort** + **Passwort wiederholen** (mind. 8 Zeichen, müssen übereinstimmen)
   - optional: **Demo** unter „Mit Demo-Inhalten starten“ – aus `demos/` wählen oder eine Datei hochladen (siehe Abschnitt 17)
4. Nach dem Absenden wird der erste **Admin** angelegt und automatisch:
   - eine Startseite `home` (Titel „Startseite“, Sprache Deutsch, **veröffentlicht**, im Header-Menü als „Start“),
   - ein Header-Menü mit dieser Seite,
   - die Einstellungen mit dem gewählten Seitentitel gespeichert.
   - Wurde eine Demo-Datei hochgeladen, ersetzt sie Seiten, Menüs, Marke und Aussehen; der frische Stand wird vorher als Snapshot gesichert.
5. Weiterleitung zum Login unter `/admin/login`. Die Meldung nennt, ob die Demo übernommen wurde.

> Der Installer ist nur erreichbar, solange `users.json` leer ist. Danach greift der normale Login.

**Sprache schon vor dem Login:** Der Sprachumschalter unten in der Sidebar ist auch auf Installer und Login-Seite aktiv. Ein Wechsel gilt sofort für die Oberfläche (alle installierten Sprachen) und bleibt erhalten; die aktuelle Seite wird neu geladen.

**Schreibrechte auf `data/`**
Der Webserver (meist Benutzer `www-data`) muss in `data/` Dateien anlegen dürfen. Nach dem Kopieren des Ordners gehört `data/` oft noch dem eigenen Benutzer; dann bricht die Installation mit einer entsprechenden Meldung ab. Beheben:

```bash
chgrp -R www-data data
chmod -R g+w data
```

Der Installer prüft die Schreibbarkeit vorab und nennt diese Ursache im Klartext, statt nur „Benutzer konnte nicht angelegt werden“ zu melden.

---

## 3. Anmeldung, Rollen, Kontosperre

**Login** (`/admin/login`)
- Benutzername + Passwort, CSRF-geschützt.
- **Rate-Limit:** max. 5 Fehlversuche pro IP in 15 Minuten; danach „Zu viele Versuche“. Gezählt werden nur Fehlversuche, eine erfolgreiche Anmeldung setzt den Zähler zurück.
- Gesperrte Konten werden mit eigener Meldung abgewiesen.
- Nach erfolgreichem Login Begrüßungs-Flash und Weiterleitung ins Dashboard.
- **Zwei-Faktor-Anmeldung (2FA, seit 1.105.0)** – optional pro Benutzer unter *Sicherheit → Zwei-Faktor-Anmeldung* (jede angemeldete Person, auch Editoren). Nach dem Passwort folgt dann ein Code-Schritt (`/admin/login/2fa`); erst mit gültigem Code entsteht die Sitzung. Methoden: **Authenticator-App** (TOTP, QR-Code + manuelles Geheimnis, 30-Sekunden-Codes) und/oder **E-Mail-Code** (6-stellig, 10 Minuten gültig, nur gehasht gespeichert; Versand über die vorhandene Mail-Einrichtung). Beide dürfen gleichzeitig aktiv sein. Dazu kommen 8 einmalige **Notfall-Codes** (werden beim Einrichten einmal angezeigt, nur gehasht gespeichert) für den Fall Handy weg. Falsche Codes zählen ins Login-Rate-Limit und ins Anmeldeprotokoll; nach 5 Fehlversuchen im Zwischenschritt muss man sich neu mit Passwort anmelden. Mit aktiver 2FA greift „Angemeldet bleiben“ **nicht** automatisch durch. Admins können in der Benutzerliste per *2FA zurücksetzen* alles einer Person löschen (Notausgang bei Geräteverlust).
- **Anmeldeprotokoll:** Jeder Versuch landet mit Zeitpunkt, versuchtem Namen, Ergebnis (`Angemeldet`, `Fehlversuch`, `Konto gesperrt`, `Abgewiesen`) und Browser in `data/login-log.json`; die IP steht nur als Hash darin. Die Datei hält 30 Tage bzw. höchstens 500 Einträge und gehört nicht in Sicherungen.
- **Seite „Sicherheit“** (`/admin/security`, nur Admins): Kennzahlen der letzten 24 Stunden, letzte Anmeldung, gerade gesperrte Zugänge mit Restzeit und das Protokoll; „Protokoll leeren“ räumt es mit Rückfrage auf. Dazu der Abschnitt **Datenintegrität** mit Prüfstatus aller `data/*.json`, Liste beschädigter Dateien (Name, Größe, Änderungszeit, Fehler) und den gesicherten `.kaputt`-Fassungen; „Erneut prüfen“ startet die Prüfung neu.

**Logout** (`/admin/logout`) beendet die Sitzung, startet eine frische anonyme Session (damit die Abmelde-Meldung erscheint) und leitet auf die Startseite.

**Rollen**
- **admin:** alles – Seiten, Menüs, Benutzer, Dateien, Einstellungen, Sicherung.
- **editor:** Seiten anlegen/bearbeiten/löschen, Schlagworte, Markdown-Import/-Export. **Kein** Zugriff auf Menüs, Benutzer, Dateien, Einstellungen, Sicherung (dort 403).

**Sperren**
- Nur Admins dürfen andere Benutzer sperren/entsperren.
- **Administratoren sind nie sperrbar** (Schalter ist deaktiviert, „Geschützt“).
- Eine Sperre wirkt **sofort**, auch für bereits laufende Sitzungen (Prüfung bei jedem Admin-Request).
- Der eigene Account kann nicht gelöscht werden; der **letzte Admin** kann nicht gelöscht werden.

**Passwortregeln:** mind. 8 Zeichen (Installer und Benutzerformular). Beim Bearbeiten ist ein leeres Passwortfeld „unverändert“.

---

## 4. Admin-Dashboard

`/admin` zeigt Karten und (nur für Admins) Serverinformationen.

**Karten**
- **Website-Status:** Online / Offline (Link zu Einstellungen).
- **Aktuelle Startseite:** Titel + Slug, Link „Seite ansehen“.
- **Seiten:** Anzahl, Link zur Seitenliste.
- **Menü-Einträge:** Gesamtzahl + Aufschlüsselung je Sprache.
- **Dateien (/uploads):** Anzahl, Link zur Dateiverwaltung.
- **Server-Snapshots:** Anzahl, Link zur Sicherung.
- **Benutzer:** Anzahl, Link zur Benutzerverwaltung.
- **Postfach** (nur Admin): ungelesene Nachrichten als große Zahl, dazu Gesamtzahl und Spam-Anteil; Link „Postfach öffnen“. Die Karte erscheint, sobald das Kontaktformular aktiv ist oder Nachrichten vorliegen.
- **Karten ordnen & merken (serverseitig):** Per Zieh-Griff (⠿) an jeder Karte lässt sich die Reihenfolge ändern (Maus, Finger oder Stift); Pin und Griff zeigen sich mit der Maus erst bei Hover über der Karte, auf Touch-Geräten sind sie immer sichtbar. Reihenfolge, sichtbare Karten und Offen-Stand werden sofort in `data/dashboard-cards.json` pro Benutzer gespeichert – das Leeren des Browser-Speichers löscht diese Einstellungen nicht mehr. Die Datei ist von Sicherungen ausgenommen.
- **Karten ein-/ausblendbar:** Der Knopf „Karten“ oben rechts klappt die ganze Kartenreihe auf/zu; der Pin-Knopf (📌) an jeder Karte legt fest, ob sie im zugeklappten Zustand sichtbar bleibt oder ausgeblendet wird. Gemerkt wird das serverseitig in `data/dashboard-cards.json` pro Benutzer – ohne JS bleibt alles sichtbar.
- **Gesamtgröße:** Summe aller Dateien im Projektordner (ohne `.git`), dazu Dateizahl sowie Anteile für Uploads, Snapshots und Update-Sicherungen (`data/updates/`); Knopf „↻ Neu messen“. Der Wert wird 10 Minuten zwischengespeichert (`data/install-size.json`) und nach Uploads, Löschungen und Snapshots verworfen – so misst das Dashboard nicht bei jedem Aufruf den ganzen Ordner. Bei unlesbaren Unterordnern erscheint „teilweise (Ordner nicht lesbar)“.
- **Besucherstatistik** (nur Admin): Aufrufe heute als große Zahl, dazu die Summe der letzten 30 Tage; Link „Statistik öffnen“. Angemeldete Nutzer werden nicht gezählt und pro Browser-Sitzung zählt höchstens ein Aufruf, daher ändern eigene Wiederholungsbesuche die Karte kaum noch.
- **Sicherheit** (nur Admin): Fehlversuche der letzten 24 Stunden als große Zahl, dazu die letzte Anmeldung mit Benutzername und „vor 2 Std.“ sowie gerade gesperrte Zugänge; Link „Anmeldungen ansehen“. Sobald es Fehlversuche oder eine Sperre gibt, färben sich Zahl und Rahmen rot (`has-fails`). Die Karte steht hinter „Gesamtgröße“.
- **Integritätswarnung** (alle Admin-Seiten): Ist eine JSON-Datei in `data/` leer, unlesbar oder kein gültiges JSON, erscheint oben ein roter Warnblock mit Dateiname, Größe, Änderungszeit und Ursache sowie Links zu Details und Sicherungen. Auf den Seiten Sicherheit und Sicherung stehen stattdessen die ausführlichen Blöcke.
- **Demo-Inhalte** (nur Admin): Demo-Archiv wählen oder hochladen. Lässt sich unter Einstellungen → Extras ausblenden.

**Server & PHP-Umgebung (nur Admin)**
- PHP-Version und SAPI, geladene `php.ini`
- Upload-Limits: `upload_max_filesize`, `post_max_size`, `max_file_uploads`, effektives Upload-Limit in MB
- `memory_limit`, `max_execution_time`
- Webserver-Software und HTTP/HTTPS-Erkennung (inkl. Reverse-Proxy via `X-Forwarded-Proto`)
- Schreibbarkeit von `data/` und `data/uploads/`, freier Speicherplatz
- Verfügbare Erweiterungen: `zip`, `fileinfo`, `mbstring`, `dom`, `gd` (✓/✗)

Die Admin-Sidebar zeigt: Dashboard, Seiten, (Admin:) Menüs, Benutzer, Dateien, Postfach (mit Zähler), **Besucherstatistik**, Einstellungen, Sicherung, Sicherheit, „Seite ansehen“, Logout, Sprachumschalter und den Hell/Dunkel-Umschalter.

**Seite „Besucherstatistik“** (`/admin/stats`, nur Admins)
- **Datensparsam:** kein eigenes Statistik-Cookie, keine IP-Adresse, keine externe Abfrage. Gespeichert werden nur Tageszahlen je Seite in `data/stats.json`; Einträge älter als 365 Tage fallen automatisch heraus.
- **Gezählt wird** ein echter Seitenaufruf (GET) einer veröffentlichten Seite inklusive Kontaktseite – **höchstens einer pro Browser-Sitzung**: Ein Merker in der bestehenden PHP-Session verhindert, dass Klicks, Neuladen oder Rundgänge durch die eigenen Seiten die Zahlen vervielfachen. Nicht gezählt werden angemeldete Nutzer, offensichtliche Bots, leere Browser-Kennungen, POST-Anfragen, Vorschau-Links und Browser-Vorababrufe (Prefetch/Prerender).
- **Ansicht:** Kennzahlen (Heute, Gestern, letzte 7/30 Tage, Gesamt), Balkenverlauf der letzten 30 Tage und die zehn beliebtesten Seiten der letzten 30 Tage mit Aufrufen heute, Gesamtzahl und Anteilsbalken. Gelöschte Seiten bleiben mit ihrem Slug in der Liste (ohne Link).
- **Zurücksetzen:** „Statistik zurücksetzen“ leert die Datei nach Rückfrage (CSRF-geschützt).
- **Aus-Schalter:** Unter Einstellungen → Extras lässt sich die Zählung abschalten (`stats_enabled`, Standard: an). Bereits aufgezeichnete Werte bleiben erhalten, die Seite zeigt dann einen Hinweis.
- `data/stats.json` gehört zu den Laufzeitdateien und ist von Sicherungen und Demo-Exporten ausgenommen.

Die untere Gruppe sitzt immer am unteren Rand der Sidebar, auch ohne Navigation (Installation, Login). Reihenfolge von oben nach unten: **Farbwelt- und Hell/Dunkel-Umschalter** (mit Abmelden), **Sprachumschalter**, ganz unten die **Versionsnummer**. Lange Navigationslisten scrollen dazwischen.

Die Sidebar ist 180 px breit und damit schmal genug, dass der Inhalt den meisten Platz bekommt. Die Marke oben ist kompakt: Logo höchstens 26 × 30 px, Titel in einer Zeile (zu lange Titel werden mit „…“ gekürzt, der volle Titel erscheint als Tooltip), darunter der Slogan in kleiner Schrift (ca. 10 px, bricht bei Bedarf um). Die Navigationsliste nutzt die volle Breite; für breite Sidebars lässt sich ihre Breite über die CSS-Variable `--admin-nav-width` (Standard: `100%`) begrenzen:
```css
.admin-sidebar { --admin-nav-width: 170px; }
```
Auf dem Phone (bis 670 px) steht die Navigation als festes Zweispalten-Raster mit gleich großen Zellen (statt zufälligem Umbruch nach Textlänge); Marke und Slogan sind dort etwas größer. Zusätzlich ist das ganze Menü (Navigation samt Abmelden, Farbwelt, Sprache und Versionsnummer) dort über den Knopf ☰ rechts neben der Marke **einklappbar**: Es startet eingeklappt (eine gespeicherte Wahl bleibt erhalten), ein Tippen auf einen Menüeintrag klappt es wieder zu, damit der Inhalt sofort sichtbar ist. Am Desktop bleibt alles unverändert sichtbar.

Mit der Tastatur ist der erste Stopp der Sprunglink „Zum Inhalt springen“. Ohne ihn führt der Weg durch alle Navigationspunkte – siehe [Barrierefreiheit](#22-barrierefreiheit).

---

## 5. Seitenverwaltung

`/admin/pages`

### Seitenliste
- Tabelle mit Titel, Slug, Sprach-Flagge, Status, **Geändert**, Menü (Ja/Nein) und Aktionen.
- **Suche** (Titel, Slug, Sprache, Status, Menülabel, Elternseite, Übersetzungen, Datum) und **Sprachfilter**.
- **Elternteil als Entwurf:** Wird eine Seite auf Entwurf gestellt (oder per Zeitplan), folgen ihre Unterseiten vorübergehend mit – sie bleiben in `pages.json` unverändert veröffentlicht, sind aber öffentlich nicht erreichbar und fehlen in Menüs, Suche, Fluss, Feed, Sitemap und Theme-Karten/Pagern. Sobald das oberste Elternteil wieder veröffentlicht ist, sind sie ohne eigenes Umschalten wieder da; fehlende Eltern oder Kreisläufe gelten als ignoriert (eigener Status zählt).
- **Sortierung** per Klick auf die Spaltenköpfe (Titel, Slug, Sprache, Status, Geändert, Menü; auf-/absteigend, ▲/▼); die gewählte Sortierung bleibt für die Sitzung (Tab) erhalten.
- **Deaktivierte Sprachen:** Seiten in Sprachen, die unter Einstellungen → Sprachen ausgeschaltet sind (z. B. zurückgebliebene Kontakt-Systemseiten), erscheinen nicht in der Liste. Wird die Sprache wieder aktiviert, sind sie sofort wieder da.
- Trefferzähler „x / y Seiten“, Leerzustand bei null Treffern.
- Startseite ist mit 🏠 markiert.
- **Unterseiten:** Unter dem Titel steht bei Unterseiten eine gedämpfte Zeile **↳ Elternseite** (Link in den Editor der übergeordneten Seite); Elternseiten tragen ein Abzeichen **▾ n Unterseiten** (direkte Unterseiten).
- **Übersetzungen:** Neben der Sprachflagge stehen kleine Flaggen der eingetragenen Übersetzungen (Tooltip mit Sprachnamen).
- **Menü:** Tooltip nennt, wo die Seite im Menü steht (Header, Sidebar, Footer).
- **Geändert:** Datum und Uhrzeit der letzten Änderung; ein Klick öffnet die Versionsliste der Seite.
- Aktionen je Zeile: **Ansehen** (neuer Tab), **Bearbeiten**, **Löschen** (mit Bestätigung).
- Button **Neue Seite**, und – falls Schlagworte existieren – **Schlagworte bearbeiten**.
- Darunter aufklappbar: **Markdown-Import** und **Markdown-Export** (siehe Abschnitt 19).

### Seite anlegen/bearbeiten
`/admin/pages/new` bzw. `/admin/pages/edit?slug=…`

| Feld | Bedeutung |
|---|---|
| **Titel** | Pflicht. Ohne Slug wird daraus der Slug erzeugt. |
| **Slug (URL)** | URL-Kürzel; leer = aus Titel. Wird normalisiert (klein, Bindestriche). `fluss` ist reserviert. |
| **Übergeordnete Seite** | Slug der Elternseite (Vorschlagsliste, gefiltert nach gewählter Sprache). Leer = oberste Ebene. |
| **Status** | Entwurf / Veröffentlicht. Entwürfe und geplante Seiten sind öffentlich 404, für Angemeldete sichtbar. |
| **Sprache** | Seite gehört zu einer aktiven Sprache. |
| **Seitentitel im Inhalt** | Standard (Einstellungen) / Immer anzeigen / Ausblenden. |
| **Pagination** | Standard (Einstellungen) / Immer anzeigen / Ausblenden, direkt neben „Theme für diese Seite“. „Ausblenden“ nimmt die Seite komplett aus der Vorherige/Nächste-Kette, sodass Nachbarseiten über sie hinwegspringen; „Immer anzeigen“ übersteuert den globalen Schalter (siehe Abschnitt 15). |
| **Übersetzung (je andere Sprache)** | Slug der übersetzten Seite; Vorschlagsliste je Zielsprache. |
| **Schlagworte** | Kommagetrennt; Pillen-Editor mit Vorschlägen (nach Sprache), Enter/Komma übernimmt, × entfernt. Max. 50 Zeichen je Tag, max. 30 je Seite. |
| **Inhalt** | TinyMCE-Editor (siehe Abschnitt 6). |
| **In Menü anzeigen** | Schalter für **Header**, **Sidebar**, **Footer** (steuert die Menüzugehörigkeit). |
| **Veröffentlichen nach Zeitplan** | Direkt unter den Menüschaltern: „Veröffentlichen am“ und „Zurück auf Entwurf am“, beide optional (siehe unten). |
| **Reihenfolge** | Wird über die Seitenstruktur/Drag & Drop gepflegt (verstecktes Feld). |

**Aktionen unten**
- **Speichern** – bleibt im Editor (auch nach Slug-Änderung).
- **Speichern/schließen** – zurück zur Seitenliste.
- **Abbrechen** – zurück zur Liste.
- **Seite duplizieren** (nur bei bestehender Seite) – legt eine Kopie als **Entwurf** an; Inhalt, Sprache, Schlagworte und Elternseite werden übernommen, **Übersetzungen und Menüzuordnungen starten leer**. Bestätigungsdialog.

**Slug-Regeln**
- Doppelter Slug → Fehlermeldung, außer es ist dieselbe Seite.
- Beim Umbenennen werden Übersetzungs-Verweise, die auf den alten Slug zeigten, bereinigt.
- Eine Seite kann nicht ihre eigene Übersetzung sein.
- Neue Seiten ohne Reihenfolge bekommen `max + 10`.

**Vorschau / Bearbeiten im Frontend:** Angemeldete Nutzer sehen Entwürfe und einen Link „Seite bearbeiten“ am Seitenende.

### Veröffentlichen nach Zeitplan
Unter den Menüschaltern liegen zwei freiwillige Zeitfelder. Fehlt eine Angabe, bleibt es beim reinen Status-Schalter.

- **Veröffentlichen am:** Die Seite gilt bis zu diesem Zeitpunkt als **geplant** (`Geplant`) und ist öffentlich 404 – danach erscheint sie von selbst. Ein Datum in der Zukunft setzt den Status automatisch auf „Veröffentlicht“; sonst wäre das Feld wirkungslos.
- **Zurück auf Entwurf am:** Ab diesem Zeitpunkt verschwindet die Seite wieder (404) und die Seitenliste zeigt „Seit … automatisch auf Entwurf gestellt“. Der gespeicherte Status bleibt „Veröffentlicht“ – das Feld lässt sich jederzeit leeren, dann gilt wieder der Schalter.
- **Kein Hintergrunddienst:** Die Prüfung passiert bei jedem Seitenaufruf, Menü, Fluss-Ansicht und Startseiten-Ermittlung inklusive. Es gibt keinen Cronjob, den ein Hoster einrichten müsste.
- **Zeitzone:** Gespeichert wird die Ortszeit des Servers, also genau das, was im Feld steht – kein Umrechnen nach UTC. Welche Zone gilt, steht direkt unter den Feldern („Es gilt die Serverzeit: 13.12.2026, 18:42 (Europe/Berlin)“). Das CMS übernimmt dafür die Zone des Betriebssystems (`/etc/localtime`, `TZ` oder `/etc/timezone`), solange php.ini nicht selbst eine Zone vorgibt; ohne diese Übernahme liefe PHP auf vielen Hostern in UTC und ein Termin „9:00“ würde eine Stunde daneben liegen.
- **Wirkung:** Geplante und zurückgestellte Seiten verschwinden auch aus Menüs, der Seitenstruktur, dem Fluss und dem Demo-Export. Angemeldete Redakteure sehen sie weiterhin.
- **Grenzen:** Beide Zeiten sind unabhängig; ist „Zurück auf Entwurf“ früher als „Veröffentlichen“, bleibt die Seite zu. Ein ungültiger Wert wird verworfen und als Meldung angezeigt, die übrigen Eingaben bleiben gespeichert.

### Vorschau-Link für Entwürfe
Im Editor, zwischen Schlagworten und Inhalt, sitzt eine eigene Box **Vorschau-Link**. Sie gilt nur für die gerade bearbeitete Seite.

- **Vorschau-Link erzeugen** legt einen zufälligen Schlüssel an; der Link lautet `/vorschau/<slug>?t=<schlüssel>`.
- Wer den Link hat, sieht die Seite **auch als Entwurf** – ohne Anmeldung. Das ist der Sinn: Abnahme durch Kollegen, Kunden oder Freunde, bevor veröffentlicht wird.
- Die Seite trägt dann oben ein farbiges Band **Vorschau** mit dem Hinweis, dass sie nicht öffentlich ist. Zusätzlich sendet sie `X-Robots-Tag: noindex` und `Cache-Control: no-store`; Suchmaschinen nehmen sie nicht auf, Zwischenspeicher gibt es keinen.
- **Kopieren** legt den Link in die Zwischenablage (auf `http://` ohne `localhost` markiert der Knopf das Feld, dann Strg+C). **Öffnen** zeigt die Vorschau in einem neuen Tab.
- **Neuen Link erzeugen** ersetzt den Schlüssel – bereits verschickte Links funktionieren danach nicht mehr. **Link entziehen** löscht ihn ganz.
- Beim **Umbenennen** des Slugs wandert der Schlüssel mit; beim **Löschen** der Seite verschwindet er.
- Die Schlüssel liegen in `data/preview.json` (nicht in `pages.json`, damit sie nicht in Seiten-Exporte oder Demo-Archive geraten) und sind von Sicherungen ausgenommen.
- Formulare, etwa die Kontaktseite, verschickt die Vorschau **nicht** – ein Testklick am Entwurf löst keine Mail aus. Ein neuer Entwurf bekommt den Link erst nach dem ersten Speichern.

### Versionen (frühere Fassungen)
Im Editor ganz unten sitzt die Box **Versionen** mit der Anzahl gespeicherter Fassungen und dem Knopf **Versionen ansehen** (`/admin/pages/revisions?slug=…`).

- **Automatisch:** Bei jedem Speichern wird die bis dahin gültige Fassung abgelegt, bevor die neue geschrieben wird (seiteneigene Aufbewahrung ohne Cronjob und ohne manuellen Knopf). Hat sich nichts geändert, entsteht keine Dublette – der Zeitstempel zählt dabei nicht als Änderung.
- **Je Seite bis zu 20 Fassungen** (einstellbar unten auf `/admin/pages`: global 0–500, 0 = aus; per Filter `page_revisions_limit`) mit Datum, Benutzer, Titel, Sprache und Status. Jede Fassung ist eine vollständige Kopie der Seite, damit sie sich ohne Nachbau wiederherstellen lässt. Beim Verringern werden überzählige Fassungen sofort gelöscht.
- **Vorschau** öffnet die gewählte Fassung vor dem Wiederherstellen in einem neuen Tab im normalen Seitenlayout – mit Hinweis-Banner (Datum, Benutzer) und Link zurück zur Versionsliste. Vorschauen werden nicht mitgezählt und tragen `noindex`.
- **Wiederherstellen** (mit Rückfrage) setzt Titel, Inhalt, Beschreibung, Schlagworte, Menüschalter und Zeitplan auf den Stand der gewählten Fassung; der Slug bleibt der aktuelle. Die vorher gültige Fassung wird dabei selbst als Version gesichert – eine Wiederherstellung ist also genauso umkehrbar wie ein normales Speichern. Bei Systemseiten (Startseite, Kontaktseite) bleiben die gesperrten Felder unverändert.
- **Umbenennen:** Fassungen wandern beim Ändern des Slugs mit. **Löschen** entfernt die Fassungen der Seite.
- Gespeichert wird in `data/revisions.json`; die Datei gehört zum Inhalt und ist deshalb – anders als Statistik oder Protokolle – Teil der Sicherungen.

---

## 6. Seiten-Editor (TinyMCE)

Self-hosted **TinyMCE 6.8.5** unter `assets/tinymce/`, keine externen Aufrufe.

- **Sprache** der Editor-Oberfläche folgt der Admin-Sprache; Englisch ist im Core, die übrigen sieben installierten Sprachen nutzen lokale Sprachpakete unter `assets/tinymce/langs/` (`de`, `es`, `fr_FR`, `ja`, `ko_KR`, `ru`, `zh_CN`), sonst gilt Englisch.
- **Skin** folgt dem aktiven Hell/Dunkel-Modus (oxide / oxide-dark).
- **Editor-Höhe merken:** Wie in der Theme-Werkstatt merkt sich der Browser auch hier die einmal gezogene Höhe (localStorage `ww-page-editor-height`) – beim nächsten Seitenformular (neu wie bearbeiten) startet der Editor mit dieser Höhe. Nur die Höhe, nie die Breite. Das Feld „Inhalt“ ist per `scroll-margin-top` gegen die fixierte Aktionsleiste oben angedockt, damit Label und Editor-Anfang beim Anspringen nicht unter ihr verschwinden; „Speichern & bleiben“ liefert gleich den Anker `#content-field` mit, und eine kleine Nachkorrektur setzt das Label nach dem TinyMCE-Start wieder exakt unter die klebende Leiste. Ein Schalter direkt neben „Inhalt“ („Anker: nach Speichern zum Inhalt springen“, mit Tooltip) schaltet diesen Rücksprung aus – die Wahl merkt sich der Browser und reist als verstecktes Feld mit, damit der Redirect den Anker nur bei „an“ anhängt; so landet z. B. ein reines Entwurf→Veröffentlicht-Speichern wieder oben.
- **Adress-Cloaking:** Markierten Text im Editor mit dem 🔒-Knopf (Unicode-Zeichen statt SVG-Zeichnung) (direkt hinter dem Hinweis-Block-Knopf) zu einem geschützten Adressblock verpacken – gespeichert wird nur ein verschlüsselter Datenblock (`div.ww-cloak` mit `data-ww-cipher`); Name, Anschrift und E-Mail erscheinen erst per JavaScript im Browser (E-Mail automatisch als `mailto:`-Link, Webadressen (http/www.) als Link in einem neuen Fenster (auch in der Editor-Karte sichtbar verlinkt); echte Editor-Links in der Auswahl – auch mit eigenem Text und „neuem Fenster“ – reisen verschlüsselt mit). Ohne JavaScript bleibt ein Hinweis stehen. Im Editor lassen sich Cloak-Karten per Doppelklick direkt bearbeiten (Klick woanders oder Esc schließt; jeder Tastenschlag verschlüsselt neu) – Einfachklick markiert die ganze Karte und lässt sich per Drag an eine andere Stelle ziehen (wie ein Bild), Löschen mit Entf bleibt möglich. Der Schalter **„Adressblock schützen (Cloaking)“** unter Einstellungen → Darstellung schaltet das Entschlüsseln ab (Blöcke bleiben dann als Text sichtbar, werden aber nicht mehr als Code gezeigt).
- **Zwei Toolbar-Zeilen:** Undo/Redo · Formate · Fett/Kursiv/Unterstrichen · Ausrichtung · Listen · Link/Unlink · Bild · Galerie · Media · Tabelle · Hinweis-Block; zweite Zeile Schriftart/-größe, Text-/Hintergrundfarbe, Format entfernen, Suchen/Ersetzen, Sonderzeichen, Emoticons, Datum, Code, Vollbild.
- **Plugins:** lists, link, image, table, media, code, fullscreen, help, wordcount sowie accordion, charmap, emoticons, insertdatetime, searchreplace.

**Medienbibliothek (Bild/Media-Button)**
- Dialog mit allen Bildern/Videos/PDFs aus `data/uploads/` **inklusive Unterordner** (z. B. `gallery/…`, angezeigt mit Pfad; neueste zuerst, max. 200 Einträge).
- Suchfeld; je nach Aufruf (Bild / Media / Datei) werden nur passende Typen angeboten.
- Auswahl fügt die Datei mit Alt/Titel (Bild) bzw. Linktext (Datei) ein.
- **Galerie-Bilder zwischen Ordnern kopieren/verschieben (Kopieren seit 1.104.69, Verschieben seit 1.104.70, Umbenennen seit 1.104.73):** Im Tab **Dateien → Galerien** lassen sich Bilder per Checkbox (einzelne, mehrere oder „alle sichtbaren“) auswählen und über die Kopier-Leiste (zweizeilige Icon-Karte: Zeile 1 „In Ordner kopieren: N Bild(er) ausgewählt“, Zeile 2 Ziel-Dropdown + 📋 Kopieren / ✂️ Verschieben / ❌ Auswahl aufheben) in einen anderen Galerie-Ordner kopieren oder verschieben — beim Kopieren bleibt das Original stehen, beim Verschieben wird es entfernt; sind unter den ausgewählten Bildern verwendete (🔒), fragt ein Popup vorher nach (abbrechen möglich; verwendete bleiben stehen — der Server verweigert ihr Verschieben zusätzlich). Bereits vorhandene Inhalte werden übersprungen, Namenskollisionen bekommen `-2`, `-3`, …; Umlaut-Dateinamen bleiben erhalten. Nicht verwendete Bilder lassen sich zudem direkt in der Zeile umbenennen (✏️ → Inline-Formular; Endung bleibt, Umlaute bleiben; verwendete Bilder 🔒 sind geschützt, vorhandene Namen werden nicht überschrieben).
- **Dateien-Unterordner (seit 1.104.74):** Im Tab **Dateien** lassen sich einfache Unterordner (eine Ebene, z. B. `rechnungen/`) anlegen, umbenennen und löschen; die Liste filtert per Ordner-Dropdown (oder „Alle Ordner“ mit Ordner-Spalte), Uploads landen im gerade angezeigten Ordner. Der Hauptordner bleibt Standard; der Galerie-Bereich (`gallery/`) ist reserviert und zählt hier nicht mit. Umbenennen passt Verweise in Seiten/Einstellungen automatisch an; ein Ordner mit verwendeten Dateien (🔒) kann nicht gelöscht werden.
- **Dateien auswählen, kopieren, verschieben (seit 1.104.75; Umbenennen seit 1.104.79):** Im Tab **Dateien** lassen sich Dateien per Checkbox (einzelne, mehrere oder „alle sichtbaren“) auswählen und über die zweizeilige Icon-Karte (☑-Spalte, Ziel-Dropdown, 📋/✂️/❌) zwischen Hauptordner und Unterordnern kopieren oder verschieben — auch gemischt aus „Alle Ordner“. Gleicher Inhalt wird übersprungen, Kollisionen bekommen `-2`, `-3`, …; verwendete Dateien (🔒) dürfen kopiert, aber nie verschoben werden (vorher Popup). Nicht verwendete Dateien lassen sich zudem wie in der Galerie direkt in der Zeile umbenennen (✏️, Endung bleibt, Umlaute bleiben; verwendete 🔒 geschützt).
- **Galerie-Ordner im Dialog löschen:** Im Galerie-Dialog lässt sich der aktuell gewählte Unterordner (nicht der Basisordner `gallery/`) über die Icon-Knöpfe 📝/🗑️ (mit Tooltips) nach Rückfrage wieder löschen bzw. umbenennen – Löschen inkl. seiner Bilder, sofern keine Seite sie noch verwendet (sonst bleibt der Ordner stehen); Umbenennen aktualisiert eingebundene Bild-URLs automatisch.

**Interne Links**
- Der Link-Dialog bietet veröffentlichte Seiten als Vorschlagsliste, **gruppiert nach Sprache**, aktuelle Sprache zuerst. Absolute Links auf genau diese Installation werden beim Speichern automatisch auf den reinen Slug relativiert (wie Uploads) – ein Ordner-/Domainwechsel bricht sie nicht. Fremde Hosts bleiben unverändert.

**Upload im Editor**
- Upload-Button im Editor lädt über `/admin/upload?ajax=1` hoch (CSRF-geschützt, Fortschrittsanzeige).
- Erlaubt: JPG, PNG, GIF, WebP, PDF, MP4, WebM, OGV, MOV sowie Audio (MP3, M4A/M4B, AAC, AIFF, CAF, WAV, FLAC, OGA, OPUS, WMA).
- Limit: allein `upload_max_filesize` / `post_max_size` aus der `php.ini` – kein eigener Wert im Code. Bei einem Fehler nennt die Meldung die tatsächlich geltende Grenze.
- **Duplikaterkennung:** identische Dateien (SHA-256) werden nicht doppelt abgelegt; der vorhandene Dateiname wird wiederverwendet.
- Dateinamen werden zufällig vergeben (keine Originalnamen im Editor-Upload).

**Bildergalerie (Toolbar-Knopf „Bildergalerie“, direkt hinter „Bild“)**
- Eigener Dialog: Bilder per Dateiauswahl oder Drag & Drop aufnehmen oder aus der Medienbibliothek wählen.
- **Bibliotheksbilder gelten genauso.** Ist ein Bild aus der Medienbibliothek größer als 1920 × 1080, holt der Dialog es einmal, verkleinert es im Browser und legt die kleinere Fassung ab. Innerhalb desselben Dialogs wird diese Kopie wiederverwendet, statt sie erneut anzulegen.
- **Verkleinerung schon im Browser** auf höchstens **1920 × 1080 Pixel**, proportional und ohne Beschnitt; zusätzlich wird die Datei handlich (Ziel unter 900 KB). Ein 14-MB-Kamerafoto landet so mit wenigen hundert Kilobyte in `data/uploads/`.
- **Was schon passt, bleibt unangetastet.** Liegt ein Bild innerhalb dieser Grenzen und ist es keine Drehung aus dem EXIF-Kopf nötig, wird die Datei Byte für Byte übernommen. Animation (GIF), Farbpalette und die Qualität aus dem Browser bleiben erhalten, und es wird nichts doppelt kodiert.
- **Serverseitig dasselbe Limit** als Sicherheitsnetz, sofern PHP die Erweiterung **GD** hat. Ein großes Foto darf also direkt hochgeladen werden – der Server bringt es selbst auf 1920 × 1080. Ohne GD wird das vorverkleinerte Bild unverändert gespeichert; die Antwort meldet das ehrlich (`server_resize: false`).
- Grenzen: die **PHP-Upload-Grenzen** (`upload_max_filesize` / `post_max_size` der jeweiligen Installation), **60 Megapixel** je Bild und die Formate JPG, PNG, WebP, GIF. Alles andere wird mit klarer Meldung abgelehnt; zu viele Bildpunkte werden getrennt gemeldet, weil sie den Speicher belasten, nicht die Leitung.
- Je Bild eine **Beschriftung** (dient zugleich als Alt-Text), Reihenfolge mit ↑/↓, Entfernen mit ×.
- **Darstellung:** Raster mit 2, 3 oder 4 Spalten – oder Slideshow mit Weiterschalten (aus / 4 / 6 / 9 Sekunden). Die letzte Wahl merkt sich der Browser.
- Gespeichert wird **normales HTML** (`div.ww-gallery` mit `figure`, `img`, `figcaption`) – keine zweite Datenquelle. Die Bilder erscheinen im Dateimanager und in jeder Sicherung. Zum Ändern die Galerie **doppelklicken** (oder in sie klicken und den Knopf erneut öffnen).
- **Text darüber und darunter:** einfach in den Absatz vor oder nach der Galerie klicken und losschreiben – die Absätze bleiben erhalten. Im Editor zeigt sich die Galerie dafür als **kompaktes Raster** aus kleinen Vorschaubildern (am Handy zwei Spalten), sodass Text und Galerie zusammen in den Blick passen.
- Die Galerie gilt im Editor als **ein Stück**: Ein Klick hinein wählt sie aus, statt den Cursor zwischen die Bilder zu setzen. Steht sie am Ende der Seite, entsteht hinter ihr automatisch ein leerer Absatz als Schreibplatz; beim Speichern verschwindet er wieder, falls er leer ist. Gespeichert wird also genau das, was auch im Frontend steht.
- Grenzen per Filter `gallery_max_width` und `gallery_max_height` anpassbar.

**Hinweis- und Aufklapp-Blöcke (Toolbar-Knopf „Hinweis-Block“, direkt hinter „Tabelle“)**
- Ein Knopf mit vier Einträgen: **ℹ️ Hinweis** (blau), **💡 Tipp** (grün), **⚠️ Warnung** (orange) und **▸ Aufklapp-Block**.
- Nach dem Einfügen ist der Platzhalter (`Dein Text …` bzw. `Überschrift`) **markiert** – einfach losschreiben, er verschwindet dabei. Beim Aufklapp-Block lässt sich zuerst die Überschrift tippen, der Text darunter kommt in den Kasten.
- Gespeichert wird **reines HTML**: `div.ww-note` mit einer Klasse für die Art (`ww-note-info`, `ww-note-tip`, `ww-note-warning`) bzw. `details.ww-collapse` mit `summary`. Keine zweite Datenquelle, kein Skript nötig – der Inhalt bleibt lesbar, auch wenn ein Theme die Gestaltung nicht kennt.
- Das **Symbol** zeichnet das Stylesheet (über `--ww-note-icon`), es steht nicht im Text. Damit bleibt der Inhalt sauber und die Deko lässt sich je Theme austauschen.
- Steht der Cursor beim Einfügen schon in einem Hinweis- oder Aufklapp-Block, landet der neue Block **daneben** statt darin – so stapeln sich keine Hinweise ineinander.
- **Farben** stehen in `assets/css/site.css` als `--ww-note-accent` und `--ww-note-bg` je Art; `body.dark-mode` hat eigene, hellere Töne. Der Aufklapp-Pfeil dreht sich beim Öffnen (entfällt bei `prefers-reduced-motion`), im Druck erscheint er nicht.
- Gestaltung im Editor (`assets/css/editor.css`) und im Frontend (`assets/css/site.css`) sind bewusst gleich, damit man schon beim Schreiben sieht, was später auf der Seite steht.

**Sicherheits-Härtung im Editor:** `sandbox_iframes`, `convert_unsafe_embeds`, `xss_sanitization` aktiv; `invalid_elements` blockt script/style/svg/form-Elemente usw. Details in `SECURITY.md`.

## 7. Schlagworte

`/admin/tags` (Button auf der Seitenliste, sobald Tags vorhanden sind)

- Zeigt alle vergebenen Schlagworte **alphabetisch** (Umlaute einsortiert wie Grundbuchstaben).
- **Gruppierung ohne Groß-/Kleinschreibung:** „Reise“ und „reise“ erscheinen als ein Eintrag; abweichende Schreibweisen werden als „Schreibweisen: …“ angezeigt.
- Pro Tag: Anzahl und verlinkte Seiten.
- **Suche** über Tag-Namen, Schreibweisen und Seitentitel.
- **Umbenennen**:
  - Neuer Name kann mehrere Tags enthalten (kommagetrennt) → der alte Tag wird durch diese ersetzt.
  - Wird in einen bereits vorhandenen Tag umbenannt, werden beide **ohne Doppelte zusammengeführt**.
  - Alle betroffenen Seiten werden aktualisiert (`updated`-Zeitstempel).
- **Entfernen** löscht den Tag von **allen** Seiten (Bestätigungsdialog mit Anzahl).
- Tags auf einer Seite sind Links ins Frontend: `/fluss?tag=…&from=<seiten-slug>` (Fluss gefiltert, mit Rücksprung zur Seite). Sind Schlagworte oder der Fluss unter Einstellungen → Darstellung ausgeschaltet, verschwinden die Links im Frontend; die Admin-Verwaltung bleibt unverändert.
- Grenzen: max. 50 Zeichen je Tag, max. 30 Tags je Seite; Trenner sind Komma, Semikolon und Zeilenumbruch.

---

## 8. Seitenstruktur & Menüs

`/admin/menus`

### Seitenstruktur (Baum)
- Zeigt alle Seiten als Baum (Tiefensuche, Einrückung nach Ebene). Beschriftet ist jede Zeile mit der **Menü-Beschriftung** aus der Tabelle unten (gespeichertes Menü-Label, sonst `menu_label` der Seite, erst dann der Seitentitel) – z. B. „Was es kann“ statt „CMS README“. Die Tabelle „Menü-Einträge“ selbst bleibt unverändert.
- **Drag & Drop** am Griff `⠿`:
  - obere/dritte Zone einer Zeile = davor/danach auf gleicher Ebene,
  - mittlere Zone = als **Unterseite** der Zielzeile.
  - Der gesamte Unterbaum wandert mit.
- **Tastatur:** `Alt + ↑/↓` verschieben, `Alt + →` einrücken, `Alt + ←` ausrücken; ohne Alt klappen ←/→ Unterbäume ein/aus, und `Enter` oder `Leertaste` auf einer Zeile tut dasselbe wie der Pfeil daneben. Jede Zeile ist **ein** Tab-Stopp; der Aufklapp-Pfeil selbst ist keiner mehr.
- **Autosave:** Jede Änderung wird sofort per `POST /admin/page-tree` gespeichert (CSRF, Statusanzeige „gespeichert/fehlgeschlagen“).
- **Sprachfilter** im Baum (Auswahl wird im Browser gespeichert).
- **Zyklusschutz:** Eine Seite kann nicht in den eigenen Unterbaum verschoben werden; ein Kreis wird serverseitig abgelehnt.
- Der Baum ist auch für angemeldete **Admins im Frontend-Sidebar** sichtbar und dort bearbeitbar (gleiche Autosave-Logik).

> Die Baumreihenfolge ist die globale `order` der Seiten und bestimmt Menü-Reihenfolge, Fluss-Reihenfolge und Sidebar-Reihenfolge.

### Menü-Zuweisung
- Drei Bereiche: **Header**, **Sidebar**, **Footer**.
- Es werden nur **veröffentlichte** Seiten gelistet.
- Je Zeile: Checkbox „Aufnehmen“ + frei editierbares **Label**.
- Die Checkbox entspricht exakt den Menü-Schaltern im Seitenformular; Änderungen werden in beide Richtungen synchronisiert.
- „Speichern“ übernimmt Auswahl und Labels; die Struktur (Eltern/Kinder) kommt aus dem Baum.
- Die Aktionsleiste mit **Speichern** und dem Schalter **Oben anheften** steht oben auf der Seite und bleibt beim Scrollen optional fixiert (Zustand wird im Browser gemerkt).
- **Header und Sidebar** geben Untermenüs verschachtelt aus; das **Footer-Menü** wird flach ausgegeben.
- Menüs sind sprachabhängig: Im Frontend erscheinen nur Seiten der aktuellen Sprache.

---

## 9. Dateien (Upload-Ordner)

`/admin/files` (nur Admin)

### Hochladen
- **Drag-&-Drop-Zone** oder Dateiauswahl; **mehrere Dateien** gleichzeitig.
- Angezeigt wird das **effektive Limit**: `min(upload_max_filesize, post_max_size)`. Eine eigene Obergrenze im Code gibt es nicht – wer mehr erlauben will, ändert nur die `php.ini`.
- Dateinamen werden bereinigt (keine Pfade/Sonderzeichen, max. 120 Zeichen); Kollisionen bekommen einen Zufallssuffix.
- **Duplikate** werden per SHA-256 erkannt und nicht erneut gespeichert.
- **Gesperrt** sind aktive Formate: u. a. PHP/PHTML/PHAR, CGI/Perl/Python/Ruby/Shell, JSP/ASP, EXE/DLL/SO, JS/MJS, HTML/HTM/XHTML, SVG, XML/XSL. Zusätzlich blockt `data/uploads/.htaccess` die Ausführung dieser Typen und setzt `X-Content-Type-Options: nosniff`.
- Die Sperrlisten sind über den Filter `admin_files_config` erweiterbar; `maxSize` begrenzt bei Bedarf zusätzlich (Standard `0` = nur PHP-Limits).

### Liste
- Spalten: Datei (mit Thumbnail bzw. Typ-Icon), Typ (Bild/Video/Audio/PDF/Datei), Größe, Änderungsdatum, Aktionen.
- **Suche** nach Dateinamen, Trefferzähler.
- **Vorschau** öffnet einen Dialog: Bild, Video (mit Steuerung), Audio (eigener Player mit Notenzeichen), PDF (iframe) oder Hinweis bei nicht inline darstellbaren Dateien; Link „In neuem Tab öffnen“.
- **Audio-Formate** werden am Typ erkannt und im Player abgespielt: MP3, M4A/M4B, AAC, AIFF, CAF, WAV, FLAC, OGA, OPUS, WMA – also auch das, was iPhone, iPad und Mac liefern. Die Wiedergabe selbst übernimmt der Browser; exotische Codecs (etwa WMA im Firefox) bleiben je nach Browser stumm.
- **Löschen** mit Bestätigung; Pfad wird serverseitig gegen den Upload-Ordner geprüft.
- **Schutz eingebundener Dateien:** Dateien, die in einem Seiteninhalt oder in den Einstellungen (Logo, helles/dunkles Hintergrundbild) referenziert sind, tragen ein 🔒 mit Verwendungs-Hinweis; Löschen ist blockiert, bis die Referenz entfernt ist. Das gilt auch für Galeriebilder und ganze Galerie-Ordner mit verwendeten Bildern.
- Öffentliche URL: `data/uploads/<dateiname>`.

---

## 10. Einstellungen

`/admin/settings` (nur Admin) – acht Tabs, ein gemeinsames Formular. Die fixierbare Aktionsleiste mit **Speichern** und **Oben anheften** steht oben über den Tabs. Der Tab **Kontakt** wird in Abschnitt 23 beschrieben, **Plugins** in Abschnitt 20.

### Tab „Allgemein“
| Feld | Wirkung |
|---|---|
| **Seitentitel** | Titel im Header, Admin-Sidebar, Browser-Titel, Footer-Copyright. |
| **Slogan** | Optionale Zeile unter dem Titel (max. 160 Zeichen), Frontend + Admin. |
| **Startseiten-Slug** | Seite, die unter `/` ausgeliefert wird; Vorschlagsliste aller Seiten; ungültige Eingabe fällt auf den bisherigen Wert zurück. |
| **Seite offline** | Schalter Online/Offline (siehe Abschnitt 18). |
| **Logo im Header** | Ein/Aus, Datei aus `data/uploads` (Textfeld + Upload + Vorschau + Entfernen), Position links/rechts neben dem Titel, max. Höhe 20–120 px. Wird im Frontend und in der Admin-Sidebar angezeigt; dort ist es auf 26 × 30 px begrenzt. |

### Tab „Darstellung“
| Feld | Wirkung |
|---|---|
| **Gesamtbreite (px)** | 320–3000 px, maximale Breite des Frontend-Rahmens um Header, Inhalt und Footer; mindestens so breit wie die Textspalte. Standard: 1500 px. |
| **Breite Seitenleiste (px)** | 160–480 px, Frontend-Sidebar. |
| **Breite Textspalte (px)** | 320–2400 px, zentrierte Artikelbreite. |
| **Header sticky** | Header bleibt beim Scrollen oben; beim Scrollen legt sich ein milchiger „Frost“ über den Header. Auf dem Phone nicht sticky. |
| **Seitentitel im Seiteninhalt anzeigen** | Globaler Standard; pro Seite übersteuerbar. |
| **Seitenleiste anzeigen** | Global an/aus. Ohne veröffentlichte Sidebar-Menüpunkte (und ohne Admin-Login) erscheint sie nicht. |
| **Beim ersten Besuch geöffnet** | Standard-Zustand für Besucher ohne gespeicherte Wahl; Phone startet immer eingeklappt. |
| **Nach-oben-Knopf anzeigen** | Runder Pfeil unten rechts im Frontend mit Fortschrittsring; erscheint erst nach dem Scrollen (Standard: an). |
| **Suche im Frontend** | Suchfeld im Kopfbereich und die Suchseite `/suche` bzw. `/search`; ausgeschaltet ist beides 404 (Standard: aus). |
| **Beim ersten Besuch geöffnet** (Werkzeugleiste) | Standard-Zustand der Werkzeugleiste am Desktop bei leerem Browser-Speicher (Standard: an = offen). Ausgeschaltet startet sie zugeklappt, der Griff bleibt sichtbar; das Phone startet weiterhin eingeklappt. |
| **Hell/Dunkel-Umschalter** | Zeigt den Sonne-/Mond-Knopf in der Werkzeugleiste (Standard: an). Ausgeschaltet ist der Modus fest auf den Standard-Modus (1. Besuch) gestellt: Alte Cookies/Sitzungen und direkte `/theme/mode`-Links bleiben wirkungslos, der Admin-Umschalter verschwindet ebenfalls, und per `color-scheme` wird die automatische Dunkel-Schaltung des Browsers unterbunden. |
| **Farbwelt-Umschalter** | Zeigt den 🎨-Knopf in der Werkzeugleiste (Standard: an). Ausgeblendet bleibt die gewählte Farbwelt erhalten. |
| **Fluss im Frontend** | Zeigt den Fluss-Knopf im Kopf und die Seite `/fluss`; ausgeschaltet ist `/fluss` 404 und Schlagworte werden im Frontend ausgeblendet (Standard: an). |
| **Schlagworte im Frontend** | Zeigt Schlagwort-Links unter Seiten/Kontakt/Suchtreffern und den Filter im Fluss. Im Admin bleiben Schlagworte immer bearbeitbar. Ohne Fluss ausgegraut und wirkungslos (Standard: an). |
| **RSS-Knopf** | Zeigt den Feed-Knopf in der Werkzeugleiste (Standard: an). Ausgeblendet verschwindet nur der Knopf – `/feed.xml` und die Verweise im Seitenkopf bleiben erreichbar. Ist der Feed unter Extras aus, bleibt der Knopf immer weg. |
| **Theme** | Kein Dropdown mehr unter Darstellung – das aktive Theme wird zentral in der **Theme-Werkstatt** (eigener Tab) umgeschaltet; hier steht nur der aktive Name mit Link dorthin. Seiten mit „Standard-Theme“ folgen dieser Werkstatt-Einstellung sofort, fest gewählte Seiten-Themes bleiben bestehen. |

### Tab „Farben / Hintergrund“
- **Farbwelt:** Pergament, Nord, Wacholder, Sol, Flexoki, Vanille, Wüste, Dämmerung, **Nacht**, **Eigene**.
- **Standard-Modus (1. Besuch):** Hell oder Dunkel. Solange der Hell/Dunkel-Umschalter an ist, gilt der Wert nur für neue Besucher (bis ein eigener Modus im Cookie gespeichert ist); ist der Umschalter aus, gilt er fest für alle.
- **Eigene Farben** (nur bei „Eigene“):
  - Vorlage aus einer eingebauten Welt,
  - „Aus Welt übernehmen“ kopiert alle Farben beider Modi,
  - „Zurücksetzen“ leert alle Overrides; jedes einzelne Farbfeld hat zusätzlich einen eigenen **Einzel-Reset (`↺`)**, um es wieder von der Vorlage erben zu lassen,
  - **JSON exportieren / importieren:** sichert oder lädt eine eigene Farbwelt (inkl. Vorlage und Textur-Stärke) als `.json`-Datei; der Import füllt die Felder zunächst nur zur Vorschau, dauerhaft übernommen wird erst mit „Speichern“,
  - **Live-Vorschaukarten (Hell und Dunkel nebeneinander)** mit automatischer **WCAG-Kontrastprüfung** (Text/Fläche, Link/Fläche, Button-Text/Akzent),
  - je Modus (Hell/Dunkel) **19 Farben** in fünf Gruppen: **Flächen & Rahmen** (Grundfarbe/Basis, Hintergrund, Sekundärfläche, Hover, Aktiv, Rahmen), **Text** (Text, Sekundärtext, gedämpfter Text), **Akzent & Links** (Akzent, Hover, Akzent-Text, Links), **Zustände** (Gefahr, Hover, Erfolg) sowie **Code, Tabellen & Zitate** (Code-Fläche, Tabellenkopf, Zitatlinie); jedes Feld steht als sauber gerahmte Karte mit Farbwähler und direkt editierbarem **Hex-Eingabefeld**,
  - Flächen, Rahmen, Akzente, Zustände sowie Code/Tabellen/Zitatlinie haben einen **Deckkraft-Regler** (0–100 %) und ein Kästchen für **transparent** (0 % entspricht `transparent`; unter 100 % wird `rgba(...)` gespeichert). Die zuletzt gewählte Farbe bleibt beim Wechsel auf 0 % / „Transparent“ erhalten und kehrt beim Zurückregeln sofort wieder zurück,
  - **Header-Schrift** (je Hell/Dunkel, nur bei „Eigene Farbwelt“): dieselbe Auswahl wie im Editor (Systemschrift, Arial, Georgia, Verdana, Courier New plus sechs selbst gehostete OFL-Schriften: Cinzel, Marcellus, Cormorant Garamond, Italiana, Great Vibes, Metal Mania) für Site-Titel und Header-Menü (die Seitenleiste übernimmt bei aktiver Option „Header-Menüfarben auch in der Seitenleiste“ nur die Farben, nicht die Schrift); gespeichert als `header_font_family` je Modus, ausgegeben als `--header-font-family`; alle mitgelieferten Themes (docs, handbuch, editorial, minimal, portfolio, tagebuch) folgen diesen Header-Werten wie default (kein festes 16-px-/1rem-Titelmaß mehr, editorial bleibt als Masthead zentriert). Zusätzlich zwei Regler als gestapelte Nachbar-Karte: **Schriftgröße** (80–150 %, `--header-font-scale`) und **Zeichenabstand** (−0,05–0,30 em, `--header-letter-spacing`) – beide mit Live-Vorschau und Export/Import.
  - **Header-Schatten** (je Hell/Dunkel, nur bei „Eigene Farbwelt“, Karte in der Header-Schrift-Gruppe neben Header-Schrift und Schriftgröße/Zeichenabstand): Farbe mit Hex-Feld, **Blur** (0–80 px), **Spread** (−40–80 px), **Deckkraft** (0–100 %, 0 = aus) und **Inset** für einen Schatten nach innen sowie **Nur unten** (schneidet den Schatten per `--header-shadow-clip` an Oberkante und Seiten ab, obere Ecken folgen dem Header-Radius; bei Inset gesperrt); gespeichert als `header_shadow_color`, `header_shadow_blur`, `header_shadow_spread`, `header_shadow_opacity`, `header_shadow_inset`, `header_shadow_bottom` je Modus, ausgegeben als `--header-shadow` (nur bei Deckkraft > 0) und auf `.site-header` (auch sticky) angewendet; Einzel-Reset (`↺`), Live-Vorschau und Export/Import inklusive.
  - **Text-, Link- und Basisfarben** (`text_primary`, `text_secondary`, `text_muted`, `on_accent`, `link_color`, `bg_base`) haben bewusst weder Deckkraft-Regler noch Transparent-Kästchen und bleiben voll deckend; beim Speichern wird `transparent` für diese Felder ebenfalls ignoriert.
- **Hintergrundbild:** je Hell/Dunkel eine eigene Karte (Hell links, Dunkel rechts; auf schmalen Fenstern untereinander) mit Dateiname aus `data/uploads`, Upload, Vorschau und Deckkraft 0–100 % (direkt als Deckkraft des Bildes). Die Hintergrundfarbe liegt mit ihrer eigenen Deckkraft darüber – über der deckenden **Grundfarbe (Basis)** (`--bg-base`), sodass auch 2 % oder 70 % in „Eigene Farben“ sichtbar wirken.
- **Oberflächen-Texturen:** Schraffur im Header, Punktraster in Inhalt & Sidebar (folgen der Farbwelt und dem Modus) plus **Textur-Stärke-Regler** (25–300 %, Standard 100 %) mit Live-Vorschau für alle Farbwelten.
- Änderungen werden im Formular **sofort als Vorschau** angezeigt; dauerhaft erst mit „Speichern“.

### Tab „Sprachen“
- **Standardsprache:** immer aktiv, nicht deaktivierbar.
- **Aktive Sprachen:** Liste aller installierten Sprachen (`lang/<code>.php`); Standardsprache wird automatisch aktiv gehalten.
- **Sprachumschalter im Frontend anzeigen:** bei nur einer aktiven Sprache automatisch ausgeblendet.
- Wird die aktuell in der Session gewählte Sprache deaktiviert, wechselt die Sitzung sofort auf die Standardsprache.

### Tab „Extras“
- **Cookie-Banner aktivieren:** zeigt Cookie-Flyout und Footer-Button (siehe Abschnitt 16).
- **Besucherstatistik** (Ein/Aus, Standard: an): schaltet die datensparsame Zählung der Seitenaufrufe ein oder aus (höchstens ein Aufruf pro Browser-Sitzung). Ausgeschaltet wird nichts gezählt; bereits aufgezeichnete Werte bleiben erhalten.
- **RSS-/Atom-Feed** (Ein/Aus, Standard: an): veröffentlicht die Seiten unter `/feed.xml` (RSS 2.0) und `/atom.xml` (Atom 1.0). Ausgeschaltet antworten beide Adressen mit 404, und der Seitenkopf verlinkt sie nicht mehr.
- **Demo-Daten-Funktion** (Ein/Aus, Standard: an): schaltet Export, Import und die Demo-Bibliothek ab.
  - Ausgeblendet werden die Demo-Karte im Dashboard und der Abschnitt „Demo-Daten“ unter Sicherung.
  - Abgeschaltet wird auch die Bedienung selbst: direkte POSTs an Demo-Export/-Import werden mit dem Hinweis abgelehnt, dass die Funktion aus ist.
  - Dateien in `demos/`, Snapshots und alle Inhalte bleiben unangetastet; ein Demo-Import ändert den Schalter nicht, und eine bestehende `settings.json` ohne den Schlüssel gilt als „an“.
  - Nur Admin.

---

## 11. Farbwelten, Hell/Dunkel, Hintergründe

- **Farbwelt** und **Modus** werden als Session + Cookie gespeichert (`ww_palette`, `ww_dark`), damit sie pro Browser gelten.
- **Frontend-Umschalter:**
  - 🌙/☀️ wechselt Hell/Dunkel,
  - 🎨 schaltet zyklisch zur nächsten Farbwelt.
  - Beide bleiben auf der aktuellen Seite (Parameter `from`).
- **Admin:** Hell/Dunkel-Umschalter unten in der Sidebar; die Farbwelt wird in den Einstellungen gewählt.
- **Eigene Farbwelt:** gespeicherte Farben überschreiben die Basis-Palette; pro Modus getrennt. Fehlende oder per `↺` zurückgesetzte Werte erben von der Vorlage. Einstellbar sind alle 19 festen Farbvariablen inkl. **Grundfarbe (Basis)** (`--bg-base`) und optionaler **Linkfarbe** (`--link-color`, Standard: `var(--accent-color)`); die Textur-Stärke lässt sich separat von 25–300 % regeln (`--textur-staerke`). Alle 10 eingebauten Farbwelten definieren jetzt zudem eine eigene, abgestimmte `--success-color`. So lassen sich auch Seitenleiste, Menü-Links und Links im Fließtext (in allen sieben Themes und im Admin) passend abstimmen.
- **Nacht:** eingebaute Schwarzwelt – im Dunkel-Modus reines Schwarz mit warmem Goldton, im Hell-Modus ein helles Mondweiß mit demselben Goldton.
- Hintergrundbilder werden als `data/uploads/<datei>` eingebunden, oben verankert und formatfüllend (`cover`) dargestellt; die Deckkraft steuert direkt die Transparenz des Bildes, die Hintergrundfarbe liegt darüber (bei eigenen Farben mit wählbarer Deckkraft über der Vorlagenfarbe).

---

## 12. Sprachen & Mehrsprachigkeit

- **Installierte Sprachen** = Dateien in `lang/` (aktuell `de`, `en`, `ru`, `es`, `fr`, `ja`, `ko`, `zh-CN`). Weitere Sprache: `lang/<code>.php` anlegen, dann in den Einstellungen aktivieren.
- **Standardsprache** und **aktive Sprachen** werden in den Einstellungen verwaltet.
- **Seitensprache:** Jede Seite gehört zu genau einer Sprache.
- **Übersetzungen:** Im Seitenformular wird je anderer Sprache der Slug der übersetzten Seite hinterlegt.
- **Sprachumschalter im Frontend** (`/lang/switch?to=…&from=…`):
  1. Existiert für die aktuelle Seite eine **veröffentlichte** Übersetzung in der Zielsprache, wird dorthin gesprungen.
  2. Sonst wird die Startseite der Zielsprache ermittelt: Startseiten-Slug, falls er in der Zielsprache veröffentlicht ist → sonst dessen Übersetzung → sonst die erste veröffentlichte Seite dieser Sprache.
  3. Gibt es in der Zielsprache **keine** Seite, bleibt die Sprache unverändert und es erscheint ein Hinweis.
- **Startseite pro Sprache:** `home_slug_for_lang()` löst `/` dynamisch auf (siehe oben). Die Startseite kann je Sprache eine andere Seite sein. In der Seitenliste (`/admin/pages`) ist die Startseite **jeder** Sprache mit dem 🏠-Badge markiert – ermittelt über `translations[lang]` am hinterlegten Erwachsenen-Slug (`home_slug`), auch wenn sie noch Entwurf ist; der Badge-Tooltip nennt die Sprache.
- **Menüs, Sidebar, Fluss, Tags** werden nach aktueller Sprache gefiltert.
- **Admin-Oberfläche:** Der Sprachumschalter in der Admin-Sidebar wechselt nur die Oberflächensprache (nicht die Seiteninhalte). Er ist auch auf **Installer und Login-Seite** verfügbar und kehrt nach dem Wechsel auf dieselbe Seite zurück (`/lang/switch?to=…&redirect=admin/install`).
- **TinyMCE:** alle installierten Sprachen über lokale Sprachpakete (`assets/tinymce/langs/`; Englisch im Core); fehlt ein Paket, gilt Englisch.

---

## 13. Fluss-Ansicht

`/fluss`

- Zeigt **alle veröffentlichten Seiten der aktuellen Sprache** hintereinander.
- Reihenfolge = **Seitenbaum** (Eltern vor Kindern, Geschwister nach `order`).
- **Überschriften:** Die Menü-Beschriftung statt des Seitentitels (gespeicherte Menü-Labels aus `menus.json`, sonst `menu_label` der Seite, erst dann der Titel) – z. B. „Was es kann“ statt „CMS README“.
- **Schalter:** Einstellungen → Darstellung → „Fluss im Frontend“ (Standard: an). Ausgeschaltet antwortet `/fluss` mit 404 und Schlagworte verschwinden im Frontend.
- **Schlagwortfilter** über Dropdown (alle Tags der Sprache, nur bei eingeschalteten Schlagworten); URL: `/fluss?tag=…`.
- **Drucken**-Button (`window.print()`).
- **Fluss verlassen:** Knopf im Fluss-Kopf führt zurück auf die Seite, von der das Schlagwort angeklickt wurde (`from` an den Tag-Links); ohne `from` zur Startseite der aktuellen Sprache. Der Fluss-Button im Kopf schließt ebenfalls über `from`.
- **Sprachwechsel** bleibt im Fluss und nimmt den Tag-Filter mit, sofern der Tag in der Zielsprache existiert.
- Leerzustände: „Keine Seiten vorhanden“ bzw. „Keine Seite trägt dieses Schlagwort“.

---

## 14. Frontend-Bedienung

Ein „Zum Inhalt springen“-Link ist der erste Tab-Stopp; Details unter [Barrierefreiheit](#22-barrierefreiheit).

### Header
- **Brand:** Logo (optional, links/rechts), Seitentitel, Slogan; verlinkt auf `/`.
- **Favicon:** Der Phönix (`assets/favicon.ico`, 16/32/48/64 px, blickt nach rechts) und ein Apple-Touch-Icon (`assets/apple-touch-icon.png`) werden über `favicon_links()` in allen sieben Site-Themes (auch Vorschau/Offline) und im Admin eingebunden.
- **Header-Menü:** veröffentlichte Seiten mit `show_in_header`, verschachtelt nach Elternseite; Untermenüs öffnen als Dropdown und werden am Fensterrand automatisch verschoben.
- **Werkzeugleiste rechts:**
  - **Fluss-Button** (🌊) – öffnet `/fluss` bzw. schließt ihn,
  - **Hell/Dunkel** (🌙/☀️),
  - **Farbwelt** (🎨, zyklisch),
  - **Sprachumschalter** (Dropdown, nur bei >1 aktiver Sprache und aktivierter Option),
  - **Admin-Link** (nur angemeldet),
  - **Griff** zum Ein-/Ausklappen der Werkzeugleiste (Zustand wird pro Breite gespeichert; Desktop standardmäßig offen – per Schalter „Beim ersten Besuch geöffnet“ auch zu, Phone standardmäßig zu).
- **Schalter:** Hell/Dunkel, Farbwelt, Fluss und Schlagworte lassen sich unter Einstellungen → Darstellung einzeln abschalten (Standard: an). Sind alle Werkzeuge aus (und keine Sprachwahl sichtbar), entfallen Werkzeugleiste und Griff ganz; der Admin-Link bleibt angemeldet sichtbar.

### Suche
- **Schalter:** Einstellungen → Darstellung → „Suche im Frontend“ (Standard: aus). Ohne Schalter gibt es weder Suchfeld noch Suchseite.
- **Suchfeld im Kopfbereich:** schmale Zeile in der Werkzeugleiste rechts; Absenden mit Enter oder 🔍. Auf dem Phone liegt es wie die übrigen Werkzeuge hinter dem Griff.
- **Live-Vorschläge:** Beim Tippen (ab zwei Zeichen) erscheinen unter dem Feld bis zu sechs Treffer mit Menübeschriftung und hervorgehobenem Ausschnitt; Pfeiltasten wählen, Enter öffnet, Escape schließt, „Alle Treffer anzeigen“ führt mit der Gesamtzahl zur Suchseite. Die Vorschläge sind nur eine Zugabe: Ohne JavaScript (oder wenn die Abfrage scheitert) bleibt das Formular bei der normalen Suche. Die Daten kommen als JSON von der Suchseite selbst (`?format=json`), es gibt also keinen zweiten Suchweg.
- **Suchseite:** `/suche` (deutsch) und `/search` (englisch) – beide Pfade sind gleichwertig, der Pfad ist nur Kosmetik. Ist die Suche aus, antworten beide mit 404; existiert eine Seite mit dem Slug `suche` bzw. `search`, wird sie stattdessen angezeigt. Bei eingeschalteter Suche sind diese beiden Slugs reserviert.
- **Was durchsucht wird:** nur veröffentlichte Seiten der aktuellen Sprache (geplante, zurückgestellte und solche unter einem abgeschalteten Elternteil bleiben außen vor) – Titel, Menübeschriftung, Schlagworte und sichtbarer Text. HTML-Tags und Klassennamen zählen nicht mit.
- **Mehrere Wörter:** alle Begriffe müssen vorkommen; Treffer mit nur einem Teil stehen weiter unten. Groß-/Kleinschreibung und Umlaute sind egal, Wortteile genügen (`druck` findet „Drucker“).
- **Reihenfolge:** Titel zuerst, dann Schlagworte, dann Text; bei Gleichstand die Seitenreihenfolge. Höchstens 50 Treffer.
- **Trefferüberschrift:** wie in Menüs und Fluss die Menübeschriftung aus `menus.json` (z. B. „Was es kann“ statt „CMS README“); ohne Menüeintrag bleibt der Seitentitel stehen.
- **Am Ziel markiert:** Der Klick auf einen Treffer nimmt den Suchbegriff als `?q=` mit; auf der Zielseite werden die Begriffe im Artikeltext farbig markiert und die erste Fundstelle angesprungen (nur Inhalt, nicht Kopf/Menü/Fuß; ohne `?q=` keine Veränderung).
- **Ausschnitt:** zeigt die erste Fundstelle markiert; ohne Fund im Text (etwa bei einem reinen Schlagwort-Treffer) den Textanfang.
- **Andere Sprachen:** Findet die aktuelle Sprache nichts, nennt die Seite die Trefferzahlen der anderen Sprachen und wechselt per Klick samt Suchbegriff.
- **Suchmaschinen:** Die Suchseite sendet `X-Robots-Tag: noindex`.
- **Grenze:** Ohne Datenbank läuft jede Suche durch alle Seiten. Bei einigen hundert Seiten ist das unkritisch, bei einigen tausend wäre ein Index nötig.

### Bildergalerie
- **Raster:** alle Bilder gleich groß (4:3, mittig zugeschnitten), Klick öffnet die große Ansicht. Die Bilder liegen auf einem weichen Schatten und heben sich beim Darüberfahren (Maus/Stift) oder bei Tastaturfokus leicht an; auf dunklem Grund übernimmt eine feine helle Kante die Abgrenzung. Im Druck entfällt der Schatten.
- **Slideshow:** ein Bild je Fläche, seitlich wischbar. Das Foto bekommt denselben Schatten wie im Raster, allerdings als Schlagschatten an der echten Fotokante – der Rahmen ist fest, das Bild passt sich darin ein, und so liegt der Schatten bei Hoch-, Quer- und flachen Formaten immer direkt am Bild. Er ist kurz und leise gehalten und umläuft das Foto auf allen vier Seiten, auch bei voller Breite. Mit JavaScript zusätzlich Pfeile, Punkte und – wenn eingestellt – die Automatik; sie pausiert beim Darüberfahren, bei Tastaturfokus und nach eigenem Blättern.
- **Große Ansicht:** dunkler Dialog mit Zähler, Beschriftung, Pfeilen und Schließen — sie blendet weich ein und aus (wie ein echter Luupen-Zeiger (eigene kleine SVG-Grafik, Hotspot Linsenmitte) an den Bildern — das bloße Schlüsselwort `zoom-in` fällt in Firefox/Chromium je nach Plattform auf einen Standard-Pfeil zurück und ist leicht zu übersehen); bei reduzierter Bewegung sofort wie früher. ←/→ blättern, Escape schließt, der Fokus kehrt zum angeklickten Bild zurück. **Wischen** wechselt ebenfalls: mit Finger, Maus oder Stift das Bild nach links ziehen (nächstes) oder nach rechts (vorheriges). Ein kurzer Schwung genügt, das Bild folgt dabei leicht dem Zeiger; am ersten und letzten Bild gibt es nur ein kurzes Nachgeben. Senkrechtes Scrollen bleibt unberührt, und ein Wisch schließt die Ansicht nicht.
- **Seiten-Einblendung:** Die komplette Ansicht blendet bei jedem Laden weich ein — Einstellung **„Seite beim Laden einblenden“** in Millisekunden unter Einstellungen → Darstellung → Seite & Seitenleiste (Standard 500 = eine halbe Sekunde, 0 = aus; mit optionaler **Vorverzögerung** („Einblendung verzögern“, 0–1000 ms, Standard 0) bleibt die Seite erst unsichtbar und blendet dann erst ein), rein per CSS ohne JavaScript; bei reduzierter Bewegung sofort da.
- **Ohne JavaScript** bleibt beides nutzbar: Das Raster zeigt alle Bilder, die Slideshow lässt sich scrollen, ein Klick öffnet die Bilddatei direkt. Bei `prefers-reduced-motion` startet keine Automatik.
- **Lose Bilder:** Auch Bilder außerhalb einer Galerie (einfach eingefügte Screenshots oder ein von Hand kopiertes Bilder-Gitter, z. B. in einer Tabelle) öffnen per Klick die große Ansicht — zusammenhängende lose Bilder lassen sich darin blättern, ein einzelnes Bild öffnet ohne Pfeile. Schalter **„Lose Bilder groß ansehen“** unter Einstellungen → Darstellung → Seite & Seitenleiste (Standard an); ein einzelnes Bild lässt sich mit `class="no-lightbox"` ausnehmen. Unterschrift aus `figcaption`, sonst `alt`.
- Die Galerie bringt eigenes CSS und ein kleines Skript mit (`assets/css/site.css`, `assets/js/gallery.js`); Themes müssen nichts ergänzen. Der Schatten lässt sich über die Variablen `--ww-gallery-shadow` (Raster) und `--ww-gallery-drop` (Slideshow) ersetzen oder mit `none` abschalten.

### Seitenleiste
- Zeigt das **Sidebar-Menü** (veröffentlichte Seiten mit `show_in_sidebar`, aktuelle Sprache, verschachtelt).
- **Angemeldete Admins** sehen stattdessen den **kompletten Seitenbaum** der aktuellen Sprache und können ihn direkt per Drag & Drop/Alt+Pfeile umsortieren (Autosave).
- Ein-/Ausklappen über den Burger-Button; Zustand wird **getrennt für Desktop und Phone** gespeichert – auch für angemeldete Admins mit Seitenbaum (Standard dort: offen, bis man zuklappt).
- Auf dem Phone öffnet sie als Drawer mit Hintergrund-Overlay; Escape oder Klick auf den Hintergrund schließt sie; ein Navigationsklick schließt sie ebenfalls.
- Die aktive Seite und ihr Pfad werden automatisch aufgeklappt.
- Die Einrückung nimmt 9 px je Ebene (8 px Grundabstand), damit auch tiefe Menüs in der schmalen Leiste Platz behalten; der Admin-Seitenbaum nutzt dieselbe Staffelung.

### Inhalt
- Seitentitel (je nach Einstellung/Seitenoption), Tags als Links in den Fluss, Inhalt.
- Angemeldete sehen „Seite bearbeiten“.
- Upload-Adressen werden beim Speichern relativ als `data/uploads/…` abgelegt und beim Ausgeben (samt alten absoluten Adressen und `../data/uploads/…`) auf die aktuelle Installations-URL umgeschrieben.
- **Sprungmarken** (`#abschnitt`) landen nicht unter dem sticky Header: Die gemessene Header-Höhe wird als `scroll-padding-top` gesetzt, Überschriften bleiben frei sichtbar. Auf dem Phone, wo der Header mitscrollt, entfällt der Abstand.

### Footer
- Footer-Menü (flach), Copyright-Zeile (über Filter `site_footer_text` erweiterbar), optionaler Cookie-Button zum erneuten Öffnen.

### Nach-oben-Knopf
- Runder Pfeil-Button **unten rechts**, abschaltbar unter **Einstellungen → Darstellung** („Nach-oben-Knopf anzeigen“, Standard an).
- Erscheint erst, wenn die Seite etwa 320 px weit gescrollt ist; auf kurzen Seiten bleibt er unsichtbar.
- **Fortschrittsring:** Der Rand des Knopfes zeigt, wie weit die Seite durchgescrollt ist. Er beginnt oben (12 Uhr) und füllt sich im Uhrzeigersinn; bei halber Strecke steht er bis 6 Uhr, ganz unten ist er geschlossen. Der Ring rechnet mit der tatsächlich scrollbaren Strecke, kommt also auch bei unterschiedlich hohen Seiten auf genau 100 %. Die Farbe folgt dem Akzent (hell wie dunkel).
- Ein Klick springt an den Seitenanfang und setzt den Tastaturfokus auf die erste Überschrift.
- Bei aktivierter Bewegungsreduzierung (`prefers-reduced-motion`) springt er ohne Animation und der Ring folgt ohne Übergang; im Druck und ohne JavaScript erscheint er nicht.

### Fehlerseiten
- Unbekannter Slug oder Entwurf ohne Login → **404** mit Theme-Template.
- Keine Startseite in der Sprache → „Keine Inhalte vorhanden“.
- Offline → eigene 503-Seite (siehe Abschnitt 18).

---

## 15. Themes

Theme-Ordner: `themes/<name>/` mit `site/` (und optional `admin/`). Fehlt eine Template-Datei, fällt sie **pro Datei** auf `themes/default/` zurück.

| Theme | Besonderheiten |
|---|---|
| **default** | Klassisches Layout; Artikel, Tags, Sidebar, Header/Footer-Menü, Cookie-Banner. |
| **minimal** | Breadcrumb aus Elternseiten, Karten-Grid veröffentlichter **direkter Unterseiten** mit Textauszug („Weiterlesen“), **Vorherige/Nächste Seite** zwischen Geschwistern (im Root: alle Root-Einträge durchklickbar), mehrspaltiger Footer. |
| **editorial** | Buch/Magazin-Look: Rubrik/Elternseite, geschätzte **Lesezeit** (≈200 Wörter/Min., min. 1), Ornamente, **Vorherige/Nächste Seite** zwischen Geschwistern. |
| **docs** | Dokumentations-Look: Breadcrumb, **automatisches Inhaltsverzeichnis** aus H2/H3 mit Scroll-Spy; Sidebar folgt dem Schalter „Beim ersten Besuch geöffnet“. |
| **handbuch** | Handbuch/Doku-Look: ruhige Lesefläche, Kopfzeile mit **Lesezeit** und **Stand**, **automatisches Inhaltsverzeichnis** aus H2/H3 mit Scroll-Spy; Sidebar folgt dem Schalter „Beim ersten Besuch geöffnet“. Header/Sidebar exakt wie `default`. |
| **portfolio** | Portfolio/Bilder-Look: **Bilder zuerst** — mit gewähltem **Portfolio-Galerieordner** (Seiten-Editor, nur bei Theme `portfolio` sichtbar, mit Erklärzeile darüber; Ordner unter **Dateien → Galerie** oder im Editor-Galerie-Dialog anlegen; ein gesetzter Ordner bleibt beim Theme-Wechsel erhalten und wird von anderen Themes einfach ignoriert) wird das erste Ordner-Bild zum **Overlay-Kopfbild mit Titel** und die übrigen Bilder zur eigenen Portfolio-Galerie — fremde `ww-gallery`-Bilder mischen sich nie ein. Diese Ordner-Bilder wandern auch beim Demo-Export mit (sie gelten als verwendet, nicht nur Bilder im Inhalt) und sind im Dateimanager vor dem Löschen geschützt. Bildunterschriften kommen aus lesbaren Dateinamen — Galerie-Uploads behalten seit 1.104.66 einen bereinigten Originalnamen (`duenen2.webp`; Umlaute bleiben erhalten, Kamera-Namen wie `IMG_1234` bekommen weiter einen Zufallsnamen), sodass z. B. `Dünen.webp` → „Dünen“ und `duenen.webp` → „Duenen“ wird; auch der allgemeine Editor-Upload, Demo-Namen und Galerie-Ordnernamen behalten Umlaute (seit 1.104.68); reine Zufallsnamen aus dem Upload erscheinen nie als Unterschrift. Der Seiteninhalt braucht dann nur noch Text (keine Bilder mehr einfügen, sonst erscheinen sie doppelt). Ohne Ordner kein Cover, der Inhalt steht unverändert (kein Duplikat mehr). Dazu ruhige Bildflächen mit Bildunterschriften und Unterseiten-Karten mit **Vorschaubild** — das Kartenbild kommt aus dem Portfolio-Ordner der Unterseite (deren Kopfbild), ohne Ordner aus dem ersten Inhaltsbild. Header/Sidebar exakt wie `default`. |
| **tagebuch** | Tagebuch/Reise-Look: Serif-Lesekarte, **Datum** in der Kopfzeile (aus Erstell-/Änderungsdatum), Lesezeit, **Vorherige/Nächste Seite** als Weiterreisen, nur zwischen Geschwistern mit gleichem Theme und gleicher Elternseite. Header/Sidebar exakt wie `default`. |

- **Vorherige/Nächste-Seite-Navigation (Pagination, seit 1.106.0):** Alle sieben Themes und die gemeinsame Kontaktseiten-Vorlage (`themes/default/site/contact.php`) zeigen am Seitenende eine Pagination zu den veröffentlichten, sichtbaren Geschwistern gleicher Sprache und Elternseite, sortiert nach `order` und Slug (im `tagebuch`-Theme zusätzlich auf Seiten mit gleichem `page_theme` begrenzt). Der Pager zeigt den **Seitentitel** aus der Spalte „Seite“ von `/admin/menus` (`pages[].title`), nicht die Menü-Beschriftung. Der globale Schalter **„Vorherige/Nächste Seite anzeigen“** (`pager_enabled`, Standard an) steht in **Einstellungen → Theme-Werkstatt** direkt unter den Theme-Karten und speichert sofort; pro Seite steuert das Feld **„Pagination“** (`show_pager = default|show|hide`, neben „Theme für diese Seite“) die Teilnahme: `hide` entfernt die Seite aus der Geschwisterkette, sodass auch Nachbarseiten über sie hinwegspringen, `show` erzwingt den Pager unabhängig vom globalen Schalter. Die gemeinsame Logik liegt in `app/helpers.php` (`page_pager_neighbors()`, `render_page_pager()`), das Styling in `assets/css/site.css` (`.ww-pager`).
- **Theme-Werkstatt** unter **Einstellungen → Theme-Werkstatt** (nur Admins): ein bestehendes Theme kopieren (der gute Anfang) und die Kopie bearbeiten (mit `.bak`-Sicherung und PHP-Lint-Rückstellung bei Fehler), aktivieren oder löschen. Die mitgelieferten Themes aus dem Repo (`default`, `minimal`, `editorial`, `docs`, `handbuch`, `portfolio`, `tagebuch`) sind schreibgeschützt – sie können kopiert, aber nie bearbeitet, gelöscht oder überschrieben werden; das aktive Theme ist zusätzlich löschgeschützt. Eigene Themes (Kopien) überleben Selbst-Updates. Zusätzlich kann jede einzelne Seite ein **eigenes Theme** wählen (Seiten-Editor: „Theme für diese Seite“ zwischen Menü-Box und Zeitplan; leer = Standard-Theme) – Layout und Inhalt der Einzelseite erscheinen dann im gewählten Theme (z. B. langes README in `docs`), die Vorschau zeigt es schon im Entwurf; fehlt das Theme, gilt wieder das Standard-Theme. Fluss, Suche und Fehlerseiten bleiben immer im Standard-Theme. Alle sieben mitgelieferten Themes (`default`, `minimal`, `editorial`, `docs`, `handbuch`, `portfolio`, `tagebuch`) sind vollständig farbwelt-kompatibel – sie nutzen dieselben CSS-Variablen wie `site.css`/`palettes.css`, inklusive der Header-Farben der Farbwelt „Eigene“ (`--header-bg`, `--header-text`, `--header-nav-bg`, `--header-link` …), sodass eine Seite im abweichenden Theme exakt in der gewählten Farbwelt (hell/dunkel) erscheint.
- Jedes Theme kann eigenes CSS mitbringen (`themes/<name>/style.css`).
- Admin-Templates werden nur überschrieben, wenn das Theme einen `admin/`-Ordner enthält.

---

## 16. Cookie-Hinweis

Aktivierbar unter **Einstellungen → Extras → Cookie-Banner aktivieren**.

- Beim ersten Besuch erscheint ein Flyout (verzögert), sofern noch keine Einwilligung gespeichert ist.
- Buttons: **Alle akzeptieren**, **Nur notwendige**, **Auswahl speichern** (erscheint beim Aufklappen der Details).
- Details unterscheiden **notwendige Cookies** (immer aktiv: Sprache, Farbwelt, Modus, Session) und **optionale Cookies/externe Inhalte**.
- Einwilligung wird als `ww_consent` in **Cookie + localStorage** gespeichert (JSON mit `necessary`, `optional`, `v`).
- Beim Setzen wird `window.WW_CONSENT` aktualisiert und das Event **`ww:consent-changed`** ausgelöst (für Plugins/Theme-Code).
- Über den 🍪-Button im Footer lässt sich der Hinweis erneut öffnen.
- Das CMS lädt selbst **keine** externen Embeds allein aufgrund der optionalen Einwilligung; die Entscheidung steht Erweiterungen zur Verfügung.

---

## 17. Sicherung & Wiederherstellung

`/admin/backups` (nur Admin; benötigt `ZipArchive`)

### Integritätsprüfung & `.kaputt`-Sicherungen
- Geprüft werden alle `data/*.json` auf Lesbarkeit und gültiges JSON (Objekte/Arrays). Fehlende Dateien sind kein Fehler.
- **Beim Lesen** (`read_json()`) wird eine leere oder syntaktisch kaputte Datei erkannt: Der bisherige Inhalt landet bytegenau als `data/corrupt/<datei>.<JJJJMMTT-HHMMSS>.kaputt` (gleicher Inhalt wird nicht doppelt gesichert, höchstens 20 Kopien je Datei), danach liefert das CMS wie bisher den Standardwert. So kann ein späteres Speichern die kaputte Fassung nicht mehr überschreiben.
- **Warnung:** Auf allen Admin-Seiten erscheint bei beschädigten Dateien oben ein roter Warnblock mit Dateiname, Größe, Änderungszeit und Ursache; auf `/admin/security` und `/admin/backups` stehen die ausführlichen Blöcke.
- **Sicherheit → Datenintegrität:** Prüfstatus („Alle JSON-Dateien lesbar“ bzw. „x von y beschädigt“), Tabelle der beschädigten Dateien, aufklappbare Liste aller geprüften Dateien und der gesicherten `.kaputt`-Fassungen, Knopf „Erneut prüfen“.
- **Sicherung:** Kurzer Statusblock oben (lesbar / beschädigt) mit Link zu den Details.
- `data/corrupt/` ist per `.htaccess` gesperrt und wird nicht in Daten-/Komplett-Backups, Snapshots oder Demo-Exporte aufgenommen.

### Server-Snapshots
- **Snapshot erstellen:** ZIP von `data/` (ohne `data/snapshots/` und `data/corrupt/`) in `data/snapshots/`.
- Dateinamen: `wikiwise-snapshot-YYYY-MM-DD-HHMMSS.zip`; vor Wiederherstellungen zusätzlich `wikiwise-pre-restore-…zip`.
- **Aufbewahrung: 20 Snapshots** insgesamt; ältere werden automatisch gelöscht.
- Liste zeigt Name, Datum, Größe, Dateianzahl, Markierung „Automatisch vor Wiederherstellung“ und „Nicht lesbar“ bei defekten Archiven.
- Aktionen: **Herunterladen**, **Wiederherstellen** (aufklappbare Bestätigung), **Löschen** (endgültig, mit Bestätigung).
- Vor jeder Wiederherstellung wird automatisch ein **Sicherheits-Snapshot** des Ist-Stands angelegt. Schlägt das Schreiben fehl, wird zurückgerollt.

### Daten-Backup (Download)
- ZIP mit `data/`-Präfix: Seiten, Benutzer, Menüs, Einstellungen, Nachrichten, Uploads – **ohne** Snapshots, `data/corrupt/`, Backup-Lock, temporäre Restore-Ordner sowie `mail.json`, `install-size.json`, `ratelimit.json`, `login-log.json` und `stats.json`.

### Komplett-Backup (Download)
- ZIP des **gesamten Projektordners** (Code, Themes, Assets, `data/`) – ohne `.git/`, `data/snapshots/`, `data/corrupt/` und `data/.backup.lock`.
- Gedacht für Serverumzug/Komplettsicherung.

### Wiederherstellung per Upload
- Akzeptiert `wikiwise-backup-*.zip` (mit `data/`-Präfix oder Dateien direkt im Archiv-Root).
- Pflicht-Checkbox „Ich verstehe, dass die aktuellen Daten ersetzt werden …“.
- Max. Upload: **256 MB**, zusätzlich begrenzt durch `upload_max_filesize`/`post_max_size`.
- **Schutzprüfungen:**
  - nur Pfade innerhalb `data/`, keine `..`-Ausbrüche, keine Symlinks, keine Dotfiles,
  - keine aktiven Dateitypen in `uploads/`,
  - Pflichtdateien `pages.json`, `users.json`, `menus.json`, `settings.json`,
  - gültiges JSON, mindestens ein gültiger Admin-Benutzer,
  - Grenzen: max. 5.000 Dateien, 2 GB entpackt, 64 MB pro JSON, 128 MB JSON gesamt.
- **Nicht im Archiv / nicht eingespielt:** `mail.json` (SMTP-Zugangsdaten), `install-size.json`, `ratelimit.json`, `login-log.json` und `stats.json` (Laufzeitdaten). `uploads/.htaccess` bleibt immer erhalten.
- Enthält das Archiv **keinen** `uploads/`-Ordner, bleiben die vorhandenen Uploads unangetastet.
- Nach der Wiederherstellung wird die Sitzung gegen die neue Benutzerliste geprüft; fehlt der Benutzer, ist eine erneute Anmeldung nötig.
- Ein **Backup-Lock** verhindert parallele Sicherungen/Wiederherstellungen.

### Aktualisierung (`/admin/update`)
- **Ablauf:** Das Dashboard fragt beim Betreten die Tags des GitHub-Repositories (`heino17/WikiWise-CMS`) ab (eine Stunde zwischengespeichert in `data/update-check.json`); diese Seite zeigt die neueste stabile Version (`vX.Y.Z`) aus demselben Zwischenspeicher und fragt nur mit dem Knopf **Erneut prüfen** frisch ab. Der Knopf **Jetzt auf … aktualisieren** lädt das passende GitHub-Archiv (HTTPS, nur GitHub-Hosts, max. 100 MB) und kopiert die Programmdateien über die Installation.
- **Was ersetzt wird:** nur `app/`, `assets/`, `demos/`, `lang/`, `plugins/`, `themes/` sowie `index.php`, `.htaccess`, `.gitignore`, die README-Dateien, `CHANGELOG.md`, `LICENSE.md` und `SECURITY.md`. `data/` bleibt unangetastet, ebenso eigene Dateien wie `AGENTS.md` oder `config.local.php`. Es wird nur überschrieben, nichts gelöscht.
- **Sicherung und Rücknahme:** Vor dem Kopieren entsteht `data/updates/code-v<alte Version>-<Datum>.zip` mit allen Dateien, die ersetzt werden. Schlägt das Kopieren fehl, werden die bereits ersetzten Dateien automatisch aus dieser Sicherung zurückgeholt.
- **Voraussetzungen:** Admin-Recht, Schreibrechte auf die Programmordner (und `data/updates/`), PHP-Erweiterung `ZipArchive`, `curl` empfohlen (sonst `allow_url_fopen`). Nur Admins; CSRF-Schutz; Fehlermeldungen zu GitHub, Download, Archiv oder Schreibrechten stehen direkt auf der Seite.
- **Sicherungen begrenzt & löschbar:** Nach einem erfolgreichen Update bleiben in `data/updates/` nur die zwei neuesten Sicherungs-ZIPs; ältere werden automatisch entfernt. Unten auf der Seite listet eine Tabelle alle Sicherungen (Größe, Datum) mit Lösch-Knopf je Datei.
- **Badge in der Sidebar:** Liegt eine neuere Version bereit, zeigt der Link „Aktualisierung“ in der Admin-Sidebar ein buntes Badge mit der neuen Versionsnummer. Das **Dashboard** (`/admin`) löst beim Betreten die frische Prüfung aus (`update_check_on_dashboard()` → `update_latest_tag(false)`) — innerhalb einer Stunde (bei Fehlern 5 Minuten) wird sie aus dem Zwischenspeicher `data/update-check.json` beantwortet, sodass es netto bei einem GitHub-Aufruf pro Stunde bleibt; die Sidebar selbst liest nur den Zwischenspeicher (`update_available_cached()`) und fragt nie selbst ab. Damit steht das Badge schon beim ersten Blick da, statt erst nach dem Klick auf „Aktualisierung“. Es steht in einer **eigenen Zeile** unter Icon und Beschriftung (eingerückt wie der Text), damit Icon + Text + Badge nicht über die 200-px-Sidebar hinauslaufen und einen horizontalen Scrollbalken in der Navigation erzeugen. Auf `/admin/update` gilt derselbe Zwischenspeicher, der Knopf **Erneut prüfen** erzwingt eine frische Abfrage. Nur für Admins.
- **Nur stabile Tags:** Vorabversionen ohne `X.Y.Z`-Tag werden übergangen; die Prüfung lässt sich per **Nach Updates suchen** neu anstoßen. Der Filter `update_repo` ändert das Repository.

### Demo-Daten (Export und Import)
Ein Demo-Archiv zeigt Einsteigern eine eingerichtete Seite statt eines leeren Blatts. Systemseiten wie das Kontaktformular werden nicht mit exportiert; sie entstehen beim Aktivieren neu. Es ist ein normales ZIP-Archiv mit einer zusätzlichen `demo.json` im Wurzelverzeichnis; diese Markierung schaltet beim Import die Demo-Regeln ein. Nur Admins.

Die ganze Demo-Funktion lässt sich unter Einstellungen → **Extras** abschalten (siehe Abschnitt 10); dann verschwinden Karte und Sicherungs-Abschnitt, und nur die normale Sicherung bleibt übrig.

**Export** (Sicherung → Demo-Daten)
- **Demo-Name:** frei wählbar, vorbelegt mit `wikiwise-demo-<theme>` (ohne Datum, z. B. `wikiwise-demo-editorial`). Der Name wird Dateiname (`<name>.zip`) und steht zusammen mit dem Theme und der Version in der `demo.json`.
- **Vorschau vor dem Export:** Theme, Seitenzahl, Anzahl und Größe der Uploads sowie die fünf größten Dateien in `data/uploads/` (nicht verwendete sind als solche markiert). Systemseiten wie das Kontaktformular werden nicht exportiert.
- **Nur verwendete Dateien** (Standard an): Übernommen werden nur Uploads, auf die ein Seiteninhalt oder die Einstellungen (`site_logo`, `bg_light`, `bg_dark`) verweisen – auch Galeriebilder unter `gallery/`. Ohne Häkchen landen alle Dateien aus `data/uploads/` im Archiv.
- Übernommen werden: Seiten, Menüs, Uploads, **Seitentitel, Slogan und Logo** (inklusive Ausrichtung, Höhe und An/Aus), Theme, Farbwelt, eigene Farben, Hell/Dunkel, Hintergrundbilder samt Deckkraft, Texturen, Sticky-Header, Titel im Inhalt, Breiten von Rahmen, Sidebar und Textspalte, Sidebar-Verhalten sowie die Startseite.
- **Nicht enthalten:** Benutzerkonten, `ratelimit.json`, Offline-Status, Cookie-Hinweis und die Sprachauswahl.
- Titel und Slogan bleiben UTF-8-sicher – Emoji wie `🐦‍🔥 WikiWise CMS` überstehen Export und Import unbeschadet.
- Achtung beim Weitergeben: Durchsuchte dennoch alle übernommenen Dateien auf private Inhalte.

**README-Seiten aktualisieren** (Sicherung → Demo-Daten)
- Der Knopf holt `README.md` und `README_features.md` (Deutsch) sowie `README.en.md` und `README_features.en.md` (Englisch) zuerst aus dem Installationsordner (dort sind sie nach jedem Deploy aktuell), fragt nur wenn eine Datei dort fehlt das öffentliche GitHub-Repo (`raw.githubusercontent.com/heino17/WikiWise-CMS/main/`, Filter `demo_readme_github_base`), wandelt sie über den Markdown-Konverter in HTML und ersetzt den Inhalt der Seiten `cms-readme`, `readme-features`, `cms-readme-en` und `readme-features-en`. Fehlt eine Datei lokal, wird sie von GitHub geholt und als Kopie unter `data/readme-cache/` zwischengespeichert (der Installationsordner bleibt unberührt und gehört dem Deploy); die Seite meldet den Abruf als Hinweis („Stand kann abweichen“), das Zwischenspeichern als Erfolg, und ist GitHub nicht erreichbar, greift der Abgleich auf diese Kopie zurück. Die Zustandszeile zeigt „Datei fehlt lokal – GitHub-Rückfall“, solange die Datei im Installationsordner fehlt.
- **Fehlende Seiten werden angelegt:** Gibt es eine dieser Seiten noch nicht, entsteht sie in der fest zum Ziel gehörenden Sprache (Deutsch für `README.md`/`README_features.md`, Englisch für `README.en.md`/`README_features.en.md`) als veröffentlichte Seite mit dem Titel „CMS README“ bzw. „CMS README features“, ohne Menüeintrag und mit fortlaufender Reihenfolge. Vorhandene Seiten behalten Titel, Slug, Sprache, Status, Schlagworte, Menüzuordnung und Reihenfolge; bei echten Änderungen wird die bisherige Fassung als Version gesichert.
- **Links in den konvertierten Seiten:** Relative Links auf Markdown-Dateien werden beim Abgleich umgeschrieben (`demo_readme_rewrite_links()`): Gibt es eine passende Seite (`README.md` → `cms-readme`, `README.en.md` → `cms-readme-en`, `README_features.md` → `readme-features`, `README_features.en.md` → `readme-features-en` oder eine veröffentlichte Seite mit passendem Slug), zeigt der Link auf diese Seite samt Anker; übrige `.md`-Dateien wie `SECURITY.md`, `CHANGELOG.md` und `LICENSE.md` zeigen auf `https://github.com/heino17/WikiWise-CMS/blob/main/<datei>` (Filter `demo_readme_github_blob_base`). Anker (`#…`), externe Links und andere Dateien wie `assets/tinymce/license.txt` bleiben unverändert. Der Markdown-Konverter akzeptiert jetzt auch `#`-Anker hinter relativen Zielen; vorher blieb z. B. `README_features.md#…` als Rohtext stehen.
- Daneben zeigt die Seite je Datei an, ob die Quelle und die Seite vorhanden und ob die Seite aktuell ist („aktuell“, „Aktualisierung verfügbar“, „Seite fehlt – wird angelegt“). Der Abruf von GitHub passiert erst beim Klick, nicht beim Seitenaufruf.
- Ist weder GitHub noch die lokale Datei erreichbar, meldet der Knopf das.

**Import** – drei Wege, gleiche Regeln:
1. **Beim ersten Start**: im Installer unter „Mit Demo-Inhalten starten (optional)“ eine Demo wählen oder eine Datei anhängen – aus einem leeren Blatt wird direkt eine fertige Seite.
2. **Später im Dashboard**: Karte „Demo-Inhalte“ → „Demo-Datei einspielen“ (Auswahl oder Upload).
3. **Auf der Sicherungsseite**: Demo-Daten → „Demo-Daten importieren“ (Auswahl oder Upload).

- Vorher wird automatisch ein Snapshot des Ist-Stands angelegt; schlägt das Anwenden fehl, wird daraus zurückgerollt. Es gelten dieselben Größen- und Sicherheitsgrenzen wie bei der Wiederherstellung.
- **Benutzerkonten bleiben unverändert.** Die Demo braucht kein `users.json` und enthält kein Passwort.
- Marke, Seiten, Menüs, Uploads und Aussehen kommen aus der Demo; alles lässt sich per Snapshot zurückholen.

**Bibliothek: der Ordner `demos/`**
Demo-Archive, die im Projektordner unter `demos/` liegen, erscheinen beim Installieren, in der Dashboard-Karte und auf der Sicherungsseite als Auswahlliste – mit **Dateiname (ohne `.zip`)**, Theme, Seitenzahl und Größe aus der `demo.json`, ohne dass die Datei entpackt wird. Der Dateiname ist die Kennung, die auch im Ordner steht; nach ihm wird sortiert. Der Upload bleibt als Alternative daneben und hat Vorrang.

- Erlaubt sind nur flache `.zip`-Dateien mit einfachem Namen (Buchstaben, Ziffern, Punkt, Unterstrich, Minus).
- Dateien ohne gültige `demo.json` werden ignoriert und tauchen nicht in der Auswahl auf; Pfad-Ausbrüche wie `../` werden abgewiesen.
- Mitgeliefert sind zwei Archive: `demos/wikiwise-demo-default.zip` (ruhiger Einstieg, 16 Seiten) und `demos/wikiwise-demo-marjan.zip` mit eigenem Inhalt im Theme `default` (18 Seiten auf Deutsch und Englisch, Galerie, Audio- und Video-Vorschau, eigene Farbwelt). Namen ohne Datum, am Theme ausgerichtet (bei `marjan` mit eigenem Namenszusatz); Details in `demos/README.md`. Früher gab es je ein Archiv pro Theme (`-docs`, `-editorial`, `-minimal`) — sie enthielten denselben Inhalt und unterschieden sich nur im voreingestellten Theme; seit die Theme-Werkstatt die zentrale Schaltstelle ist, stellt man das Theme nach dem Import einfach um, deshalb sind sie entfernt. Die neueren Themes folgen demselben Weg: Demo einspielen, Theme in der Werkstatt wechseln.
- Die Archive sind per HTTP abrufbar (`.zip` ist nicht gesperrt, `Options -Indexes` verhindert das Auflisten) – gedacht zum Weitergeben, also nichts Vertrauliches hineinlegen.
- Im Repo liegen die Dateien dauerhaft in der Git-Historie; deshalb lieber einmal committen, wenn eine Demo fertig ist, statt bei jedem Zwischenstand.
- Referenziert die Demo ein Logo, das im Archiv fehlt, wird das Logo abgeschaltet statt ein kaputtes Bild anzuzeigen.
- Ältere Demo-Archive ohne Marken-Angaben überschreiben Titel, Slogan und Logo nicht.
- Sprachen werden nur aktiviert, wenn `lang/<code>.php` existiert; die eigene Standardsprache bleibt aktiv.
- Die Startseite wird auf eine tatsächlich vorhandene Demo-Seite gesetzt (sonst die erste veröffentlichte).
- Ein Demo-Archiv wird auch über die normale Wiederherstellung erkannt; umgekehrt lehnt der Demo-Import normale Backups mit „keine Demo-Datei“ ab.

> Snapshots liegen auf derselben Festplatte und schützen nicht gegen Server-/Plattenverlust. Die ZIP-Downloads sind die eigentliche Notfall-Absicherung.

---

## 18. Offline-Modus

Unter **Einstellungen → Allgemein → Seite offline** (grün = online, rot = offline).

- Öffentliche Frontend-Aufrufe antworten mit **HTTP 503**, `Retry-After: 3600`, `Cache-Control: no-store`, `X-Robots-Tag: noindex` und der Offline-Seite.
- **Erreichbar bleiben:** Adminbereich, Login, Einstellungen; Assets (CSS/JS) und Uploads.
- **Angemeldete Nutzer** sehen das Frontend weiterhin als Vorschau (Bearbeiten bleibt möglich).
- Der Schalter ist eine einfache Checkbox: Nur wenn sie angehakt ist, wird „offline“ mitgeschickt. Bleibt der Wert beim Speichern aus, gilt die Seite als online – ein zusätzliches verstecktes Feld braucht es dafür nicht.

---

## 19. Markdown-Import & -Export

### Import (`/admin/pages`, Bereich „Markdown importieren“)
- Drag-&-Drop-Zone oder Dateiauswahl; **mehrere** Dateien, auch gemischt.
- Erlaubt: `.md`, `.markdown`; **max. 1 MB pro Datei**, **max. 50 Dateien** pro Vorgang.
- Kodierung: UTF-8 (BOM wird entfernt), UTF-16 wird konvertiert, ungültiges UTF-8 wird als Windows-1252 interpretiert; nicht lesbarer Text wird abgelehnt.
- **YAML-Front-Matter** am Anfang (`--- … ---`) wird entfernt, aber nicht als Metadaten übernommen.
- **Titel** = Dateiname ohne Endung (`_`/`-` werden zu Leerzeichen).
- **Slug** = slugifizierter Dateiname; Kollisionen bekommen `-2`, `-3`, …; `fluss` wird übersprungen.
- Jede Datei wird als **Entwurf** in der **Standardsprache** angelegt, ohne Tags, ohne Menüzuordnung, am Ende der Reihenfolge.
- **Überschriften erhalten automatisch Anker** nach den GitHub-Regeln (klein, Satzzeichen entfernt, Leerzeichen zu Bindestrichen, Umlaute bleiben). Damit funktionieren Inhaltsverzeichnisse und Sprungmarken wie `#19-markdown-import---export` auch in der importierten Seite; gleichnamige Überschriften werden mit `-1`, `-2`, … eindeutig gehalten.
- Importierte Seiten werden sofort gespeichert und lösen `page_saved` aus.
- Fehler werden gesammelt und als Flash gemeldet (z. B. falscher Typ, zu groß, kein Text).
- **Unterstütztes Markdown:** Überschriften (ATX/Setext), Absätze, fett/kursiv/durchgestrichen, Inline-Code, Code-Fences mit Sprachklasse, eingerückter Code, Listen (verschachtelt, geordnet), Blockzitate, Tabellen, horizontale Linien, Links, Bilder, Referenz-Links, Autolinks.
- **Sicherheit:** Rohes HTML wird escaped; Links/Bilder nur `http(s)`, `mailto`, `tel` und relative Ziele; das erzeugte HTML läuft zusätzlich durch die serverseitige Allowlist.

### Export (`/admin/pages`, Bereich „Markdown-Export“)
- ZIP-Download `wikiwise-pages-YYYYmmdd-HHMMSS.zip` (nur mit `ZipArchive`).
- Pro Seite eine `.md`-Datei unter `<sprache>/<slug>.md`.
- Enthält Front-Matter: `title`, `slug`, `lang`, `status`, optional `parent`, `tags`, `updated_at`.
- HTML wird per DOMDocument (Fallback: Regex) nach Markdown konvertiert (Überschriften, Listen, Tabellen, Code, Links, Bilder, Betonungen).
- Sortierung nach Sprache/Slug; Namenskollisionen werden mit `-2` usw. vermieden.

---

## 20. Plugins, Hooks & Filter

- Jeder Unterordner in `plugins/` mit `plugin.php` ist ein Plugin und standardmäßig aktiv. Unter **Einstellungen → Plugins** lässt sich jedes Plugin einzeln ein-/ausschalten (`plugins` in `settings.json`; aus = `plugin.php` wird beim Start nicht geladen, Dateien und Schalter bleiben erhalten, neue Plugins ohne Eintrag sind an).
- Name und Beschreibung in der Plugin-Liste stehen optional in `plugins/<name>/plugin.json` (`description` als Text oder je Sprache); ohne Datei dient der Ordnername als Name.
- Beispiel: `plugins/hello/plugin.php` (in der Plugin-Liste „Powered by“) hängt „Powered by OpenCode & Freecode“ an den Footer und loggt `page_saved`.
- Mitgeliefertes Plugin `welcome`: Zeigt auf der Startseite der jeweiligen Sprache eine Begrüßungskarte – Besucher (nicht angemeldet) sehen eine Einladung zu WikiWise CMS mit GitHub-Link, ZIP-Download und Doku-Verweis, Admins eine Karte mit den ersten Schritten (Seite anlegen, Theme wählen, Demo verwalten, Plugins, Sicherheit) und Redakteure eine kurze Aufgabenübersicht. Nicht in der Entwurfsvorschau, abschaltbar unter Einstellungen → Plugins.
- Mitgeliefertes Plugin `bildnachweis`: Zeigt ganz unten im Footer (nach der Copyright-/Hello-Zeile) den Link „Bildnachweise“, der ein Fenster mit Urheber, Quelle, Lizenz und Änderungshinweisen samt Links öffnet. Die Angaben stehen in `plugins/bildnachweis/plugin.php` – jedes Bild ist ein Eintrag in `credits`; mehrere Urheber eines Bildes lassen sich als Liste bei `author` eintragen. Wer lieber einen einfachen Link (z. B. auf eine eigene Seite) möchte, trägt dort `external_url` ein. Die Oberflächentexte sind in allen acht Sprachen vorhanden, abschaltbar unter Einstellungen → Plugins.

**Actions**
| Hook | Argumente | Auslöser |
|---|---|---|
| `page_saved` | `$slug, $page` | Seite gespeichert, dupliziert oder importiert |
| `page_deleted` | `$slug` | Seite gelöscht |
| `user_saved` | `$username` | Benutzer angelegt/geändert/gesperrt |
| `user_deleted` | `$username` | Benutzer gelöscht |
| `menus_saved` | `$menus` | Menüauswahl gespeichert |
| `settings_saved` | `$settings` | Einstellungen gespeichert |
| `pages_reordered` | `$pages` | Seitenbaum per Drag & Drop gespeichert |
| `site_footer_after` | – | Nach der Copyright-Zeile im Footer (für eigene Footer-Zusätze) |

**Filter**
| Filter | Argumente | Wirkung |
|---|---|---|
| `site_footer_text` | `$text` | Copyright-/Footer-Text |
| `page_content` | `$content, $page, $context` | Seiteninhalt vor der Ausgabe (`$context['preview']`, `$context['settings']`) |
| `admin_editor_config` | `$config, $page` | Komplette TinyMCE-Konfiguration (Plugins, Toolbar, Features) |
| `gallery_max_width` | `$breite` | Größte Breite eines Galerie-Bildes (Standard 1920) |
| `gallery_max_height` | `$hoehe` | Größte Höhe eines Galerie-Bildes (Standard 1080) |
| `gallery_max_pixels` | `$pixel` | Größte Bildpunktzahl je Bild (Standard 60 Mio.) |
| `admin_files_config` | `$config` | Upload-Policy des Dateimanagers (`maxSize` = 0 für „nur PHP-Limits“, Sperrlisten) |
| `page_html_iframe_hosts` | `$hosts` | Erlaubte Iframe-Hosts in Seiteninhalten |

**Minimales Plugin**
```php
<?php
declare(strict_types=1);

add_filter('site_footer_text', function (string $text): string {
    return $text . ' · Mein Zusatz';
});
```

---

## 21. Sicherheitsverhalten (Kurzfassung)

- **CSRF-Token** in allen Admin-Formularen und JSON-Endpunkten.
- **Passwörter** mit `password_hash()` (PASSWORD_DEFAULT), Login-Rate-Limit (nur Fehlversuche zählen), Anmeldeprotokoll mit gehashter IP. **2FA (seit 1.105.0):** optionale Authenticator-App (TOTP) und/oder E-Mail-Code pro Benutzer, Notfall-Codes einmalig gehasht, Remember-Me umgeht aktive 2FA nicht.
- **Sessions:** HttpOnly, SameSite=Lax, Secure bei HTTPS, Session-ID-Regeneration nach Login/Logout/Restore.
- **Seiteninhalte:** serverseitige HTML-Allowlist beim Schreiben **und** Lesen; entfernt Skripte, Styles, SVGs, Formulare, Event-Handler, `data-mce-*`, gefährliche URLs; Iframes nur von erlaubten Video-Hosts, mit `sandbox`/`referrerpolicy`.
- **Uploads:** MIME-Prüfung, Größenlimits, Zufalls-/Sicherheitsnamen, aktive Formate gesperrt, `.htaccess`-Schutz.
- **Backups:** Pfad-/Symlink-/Typ-/JSON-/Admin-Prüfungen, Lock, automatischer Sicherheits-Snapshot, Rollback.
- **Datenintegrität:** Alle `data/*.json` werden auf gültiges JSON geprüft; beschädigte Dateien werden vor dem Überschreiben als `.kaputt`-Kopie unter `data/corrupt/` (gesperrt, nicht in Sicherungen) gesichert und im Admin gemeldet.
- **Offline-Modus:** 503 + noindex, Admin/Login bleiben erreichbar.
- **Besucherstatistik:** datensparsam, ohne Statistik-Cookies, IP-Adressen oder externe Dienste, höchstens ein Aufruf pro Browser-Sitzung; nur Tageszahlen je Seite in `data/stats.json`, 365 Tage Aufbewahrung, nicht in Sicherungen.
- **TinyMCE 6.8.5** ist lokal gepatcht, aber sicherheitstechnisch abgekündigt; die Server-Allowlist ist die eigentliche Grenze. Details und Restrisiko: `SECURITY.md`.

---

## 22. Barrierefreiheit

- **Sprunglink:** „Zum Inhalt springen“ ist der erste Fokuspunkt auf jeder öffentlichen Seite und im Adminbereich. Er liegt außerhalb des Bildes und erscheint erst, wenn man ihn per Tab anwählt – wer mit der Maus arbeitet, sieht ihn nie. Ein Druck auf Enter setzt den Fokus in `<main>`; der nächste Tab geht im Inhalt weiter. Im Admin spart das die Seitenleiste (je nach Rolle und Funktion 10 bis 13 Schritte), auf der Website Kopfzeile und Seitenstruktur.
- **Fokusringe:** Alle Bedienelemente zeigen beim Durchtabben einen sichtbaren Ring (`:focus-visible`). Zwei Stellen (Schlagwort-Feld, Fluss-Filter) ersetzen ihn bewusst durch einen farbigen Schatten.
- **Reihenfolge:** Die Tab-Reihenfolge folgt der sichtbaren Anordnung. Es gibt keine positiven `tabindex`-Werte; nur der Sprungziel-`<main>` hat `tabindex="-1"`, damit der Fokus wirklich dorthin wandert.
- **Dialoge:** Medienauswahl und Datei-Vorschau nutzen `<dialog>` mit `showModal()`. Der Fokus wird darin gefangen und landet beim Schließen wieder auf dem auslösenden Knopf.
- **Versteckte Bereiche:** Zugeklappte Menüzweige, die „Nach oben“-Schaltfläche vor dem Scrollen und nicht gewählte Einstellungs-Tabs sind aus der Tab-Reihenfolge heraus (`display: none` bzw. `visibility: hidden`).
- **Formulare:** Pflichtfelder sind als `required` markiert, Fehler tragen `role="alert"`, Zähler (Treffer, Schlagworte) nutzen `aria-live="polite"`.
- **Seitenstruktur:** Jede Zeile ist genau **ein** Tab-Stopp. In der Seitenleiste ist das der Link im Titel, im Admin die Zeile selbst – dort klappen `Enter` und `Leertaste` auf und zu, ←/→ ebenso. Der Aufklapp-Pfeil bleibt für die Maus klickbar, liegt aber nicht mehr in der Tab-Reihe (`tabindex="-1"`), und `aria-expanded` meldet Screenreadern den Zustand. Der aktive Eintrag trägt `aria-current="page"`.
- **Fokusring im Baum:** Weil der Titel `overflow: hidden` trägt (Auslassungspunkte), zeichnet die ganze Zeile den Ring, sobald der Link darin per Tastatur den Fokus hat. Nach einem Mausklick erscheint kein Ring.

**Bekannte Grenzen:** Kontraste werden nicht automatisch geprüft (die Farbwelten sind von Hand abgestimmt). In der klassischen Menüliste (Einstellungen → Darstellung → „Seitenstruktur“ aus) bleibt der Aufklapp-Pfeil ein eigener Tab-Stopp, weil es dort keine Pfeiltasten-Bedienung gibt – das betrifft nur Seiten mit Unterseiten und nur diese Ansicht.

---

## 23. Kontaktformular & Postfach

Einstellungen → **Kontakt** (nur Admin). Der Schalter legt je aktiver Sprache eine echte Seite an und veröffentlicht sie: Deutsch unter `/kontakt`, andere Sprachen unter `/contact` (auch künftige Sprachen nutzen `contact`). Titel, Einleitungstext und Schlagworte bearbeitest du im Seiten-Editor; Slug, Sprache, Status, Übersetzungen und Menüpunkte bleiben dort gesperrt. Beim Ausschalten werden die Seiten Entwurf, `/kontakt` antwortet mit 404, die Menüpunkte fallen weg. Die Inhalte bleiben für ein späteres Einschalten erhalten. Wie andere Seiten nehmen die Kontaktseiten an der **Pagination** teil (Feld „Pagination“ im Seiten-Editor, globaler Schalter in der Theme-Werkstatt).

### Einstellungen
- **Kontaktformular aktiv:** aus = Entwurf und 404; an = veröffentlicht und in den gewählten Menüs sichtbar.
- **Empfängeradresse:** Ziel der Benachrichtigung. Bleibt sie leer, wird nur ins Postfach gespeichert.
- **Betreff-Präfix:** etwa `[Website]`, wird dem Betreff vorangestellt.
- **Link zur Datenschutzerklärung:** relativer Pfad wie `/datenschutz` oder vollständige Adresse; leer = Einwilligungstext ohne Link.
- **In Menüs anzeigen:** Header, Sidebar, Footer. Dieselben Einträge erscheinen unter Menüs.
- **Zustellung per E-Mail:** SMTP (STARTTLS 587 oder SSL 465, AUTH LOGIN/PLAIN), PHP `mail()` oder „Nur Postfach“. Der Absender bleibt die eigene Domain (SPF/DMARC), die Besucher-Adresse steht in `Reply-To`. **Testmail senden** speichert zuerst und schickt dann an die Empfängeradresse.

### Formular
- Pflichtfelder: Name (mindestens 2 Zeichen), gültige E-Mail-Adresse, Nachricht (mindestens 10 Zeichen) und das Datenschutz-Häkchen. Der Betreff ist optional.
- Spam-Schutz ohne Captcha: unsichtbarer Honeypot, Zeitfalle (Absenden unter 2 Sekunden), Rate-Limit (8 pro IP und Stunde, 3 pro Adresse) und eine Prüfung auf viele Links bzw. typische Spam-Wörter.
- Verdächtige Nachrichten werden als **Spam** gespeichert, nicht verworfen – ein falsch positiver Treffer lässt sich im Postfach zurückholen.
- Die IP-Adresse wird nur als HMAC-Hash mit `contact_salt` gespeichert.

### Postfach
- `/admin/messages` (nur Admin): Filter Alle/Neu/Gelesen/Beantwortet/Spam, Detailansicht, „Kein Spam“, Löschen, CSV-Export und Antworten direkt aus dem CMS.
- Öffnen markiert eine Nachricht als gelesen; ungelesene Nachrichten erscheinen als Zähler an „Nachrichten“ in der Sidebar und als Karte im Dashboard.
- Nachrichten liegen in `data/messages.json`; die Mail ist nur eine Benachrichtigung. Fällt der Versand aus, bleibt die Nachricht im Postfach und zeigt „nicht gesendet“.
- Aufbewahrung: maximal 2.000 Nachrichten; ältere fallen am Ende heraus. Zusätzlich gilt die Löschfrist aus den Einstellungen (siehe unten).

### Antworten aus dem CMS
- Das Formular in der Detailansicht verschickt eine Mail an die Besucheradresse. Der Betreff ist mit `Re: …` vorbelegt, wenn die Nachricht einen Betreff hatte.
- Die Originalnachricht wird als Zitat mit Datum und Absender angehängt; `Reply-To` ist die eigene Empfängeradresse, damit die Antwort des Besuchers wieder bei dir landet.
- Nach erfolgreichem Versand steht die Nachricht auf **Beantwortet** und der Verlauf zeigt alle Antworten mit Zeitpunkt und Benutzername.
- Scheitert der Versand, wird der Text trotzdem gespeichert und mit der Fehlermeldung angezeigt; der Status bleibt unverändert. So geht kein geschriebener Text verloren.
- Ist kein Versand eingerichtet („Nur Postfach“), ist der Knopf gesperrt und ein Hinweis führt zu Einstellungen → Kontakt. „Im Mailprogramm antworten“ funktioniert weiterhin.

### Eingangsbestätigung
- Einstellungen → Kontakt → **Automatik und Aufbewahrung**: Schalter „Eingangsbestätigung senden“, eigener Betreff und Text.
- Platzhalter: `%name%` (voller Name), `%vorname%` bzw. `%firstname%` (erstes Wort), `%site%` (Seitentitel), `%subject%` (Betreff der Nachricht).
- Leere Felder nutzen eine Vorgabe in der Sprache der Seite (alle installierten Sprachen). Spam erhält keine Bestätigung; ohne eingerichteten Versand wird nichts verschickt.

### Löschfrist und CSV
- **Aufbewahrung (Tage):** `0` bedeutet nie löschen. Die Frist greift beim Öffnen des Postfachs und sofort nach dem Speichern der Einstellungen – ein Cronjob ist nicht nötig. Ein Hinweis meldet, wie viele Nachrichten entfernt wurden.
- **CSV exportieren:** Der Knopf über der Liste exportiert die aktuelle Auswahl (der Filter wird übernommen). Die Datei ist ein Semikolon-CSV mit UTF-8-BOM, damit Excel sie ohne Importdialog öffnet; Spalten sind Eingang, Name, E-Mail, Betreff, Nachricht, Status, Sprache, Seite und Antwortzahl.
- Zellen, die mit `=`, `+`, `-` oder `@` beginnen, bekommen ein vorangestelltes `'`, damit Excel sie nicht als Formel ausführt (Formel-Injection-Schutz).

### Zugangsdaten
- SMTP-Zugangsdaten stehen in `data/mail.json` (Rechte 0600), nicht in `settings.json`, und sind aus Backups, Snapshots und Demo-Exporten ausgenommen.
- Die Umgebungsvariable `WW_SMTP_PASSWORD` hat Vorrang und hält das Passwort ganz aus dem Projektordner.
- Ein leeres Passwortfeld lässt das gespeicherte Passwort unverändert; „Passwort löschen“ entfernt es.

## 24. Suchmaschinen, Sitemap & Weiterleitungen

WikiWise erzeugt die Angaben für Suchmaschinen und fürs Teilen bei jedem
Aufruf frisch aus den vorhandenen Daten. Es gibt keinen zweiten Speicher, der
veralten könnte.

### robots.txt

Liegt unter `/robots.txt` und wird vom Router erzeugt (keine Datei im
Projektordner). Gesperrt sind Verwaltung, Vorschau-Links, Suche und die
Umschalter für Sprache und Farbwelt:

```
User-agent: *
Disallow: /admin
Disallow: /vorschau
Disallow: /suche
Disallow: /search
Disallow: /lang
Disallow: /theme
```

Bilder unter `data/uploads/` bleiben erlaubt, damit sie in der Bildersuche
auftauchen. Ist der **Offline-Modus** aktiv, steht dort `Disallow: /`; die Datei
selbst bleibt erreichbar, sonst käme die Sperre nie an.

> **Unterordner-Installation:** Crawler lesen `robots.txt` nur im
> Wurzelverzeichnis der Domain. Liegt das CMS in `/cms-wikiwise`, lauten die
> Pfade `/cms-wikiwise/admin` usw. – dann muss dieselbe Datei zusätzlich im
> Wurzelverzeichnis liegen (z. B. `https://example.org/robots.txt`) und auf die
> erzeugte Fassung verweisen. Der Inhalt lässt sich unter
> `https://example.org/cms-wikiwise/robots.txt` ansehen und kopieren. Dasselbe
> gilt für die Sitemap: Die Zeile `Sitemap:` darin nennt die volle Adresse, die
> auch aus einem Unterordner heraus funktioniert.

### sitemap.xml

Liegt unter `/sitemap.xml` und wird – wie `robots.txt` – bei jedem Abruf frisch
gebaut. Es gibt **keine Datei zum Nachpflegen und keinen Knopf**: Wird eine
Seite umbenannt, gelöscht, veröffentlicht oder per Zeitplan freigeschaltet, ist
die Sitemap im nächsten Abruf schon richtig.

- **Inhalt:** alle veröffentlichten Seiten aller Sprachen, die Startseite der
  Standardsprache als `/`. Entwürfe und geplante Seiten fehlen, weil sie für
  Besucher 404 sind.
- **`lastmod`** kommt aus dem Änderungsdatum der Seite (W3C-Datumsformat).
- **Sprachfassungen** stehen als `xhtml:link` bei jeder Adresse – dieselben
  Paare wie die `hreflang`-Angaben im Seitenkopf, dazu `x-default`.
- **`changefreq` und `priority`** fehlen bewusst; Suchmaschinen werten sie nicht
  mehr aus, und geraten wäre geraten.
- **Zwischenspeicher:** eine Stunde (`Cache-Control`), dazu `Last-Modified` aus
  der jüngsten Änderung. Kennt ein Crawler den Stand schon, antwortet der
  Server mit `304 Not Modified`. Trotzdem ist der Inhalt nie veraltet, weil
  jede Änderung ein neues `Last-Modified` ergibt.
- **Offline-Modus:** Die Datei antwortet weiter, liefert dann aber eine leere
  Liste – so wie `robots.txt` dann `Disallow: /` meldet.

**Finden lassen:** In der `robots.txt` steht die Zeile `Sitemap: …`, das genügt
den meisten Crawlern. Zusätzlich lässt sich die Adresse in der Google Search
Console und bei Bing eintragen. Auf **Seiten** steht unten der Block „Sitemap“
mit der Adresse, der Zahl der enthaltenen Seiten und der jüngsten Änderung –
zum Nachsehen, nicht zum Anstoßen.

### RSS- und Atom-Feed

Unter `/feed.xml` (RSS 2.0) und `/atom.xml` (Atom 1.0) gibt es die
veröffentlichten Seiten als Feed – bei jedem Abruf frisch aus `pages.json`
gebaut, ohne eigene Datei.

- **Sprache:** Ohne Angabe erscheint die Standardsprache; mit `?lang=en` (bzw.
  jedem aktiven Sprachkürzel) die Fassung dieser Sprache. Ein unbekanntes
  Kürzel fällt auf die Standardsprache zurück. Die Feed-Adressen im Seitenkopf
  zeigen gleich auf die Sprache der gerade geöffneten Seite.
- **Inhalt:** nur veröffentlichte Seiten dieser Sprache, neueste Änderung
  zuerst, höchstens 20 Stück (per Filter `feed_limit`, 1–200). Entwürfe,
  geplante Seiten und Systemseiten wie das Kontaktformular fehlen.
- **Je Eintrag:** Titel, feste Adresse (Startseite der Standardsprache als
  `/`), Beschreibung mit demselben Fallback wie im Frontend, Schlagworte,
  Erstell- und Änderungsdatum sowie der vollständige Inhalt. Relative Adressen
  in Bildern und Links werden im Feed absolut gemacht, damit Feed-Leser sie
  öffnen können; Anker, `mailto:` und `tel:` bleiben, wie sie sind.
- **Kopfdaten:** Der Seitenkopf verlinkt beide Feeds als
  `<link rel="alternate" type="application/rss+xml">` bzw.
  `application/atom+xml` – solange der Feed eingeschaltet ist.
- **RSS-Knopf im Kopf:** In allen sieben Themes steht in der Werkzeugleiste ein
  kleiner Feed-Knopf (📡-Symbol) mit dem Titel „RSS-Feed abonnieren“. Ein Klick
  öffnet das Fenster **„Feed abonnieren“** (siehe unten); ohne JavaScript
  öffnet der Knopf direkt `/feed.xml` in der Sprache der gerade geöffneten
  Seite in einem neuen Tab. Feed-Leser und Mailprogramme erkennen die Adresse
  auch an den Kopfdaten. Ausgeschalteter Feed oder Offline-Modus blenden den
  Knopf aus. Unter **Einstellungen → Darstellung → „RSS-Knopf“** lässt sich der
  Knopf zusätzlich allein aus-/einblenden – der Feed selbst und die Kopfdaten
  bleiben davon unberührt.
- **Fenster „Feed abonnieren“:** Zeigt die RSS- und die Atom-Adresse passend
  zur Sprache der Seite (bei abweichender Sprache mit `?lang=…`), jeweils mit
  **Kopieren**-Knopf (kurze Rückmeldung „Kopiert!“; die Adresse wird beim
  Klick/Fokus komplett markiert, damit sie sich auch von Hand kopieren lässt).
  Darunter steht ein kurzer Hinweis, dass viele Feed-Leser den Feed auch über
  die Website-Adresse finden. Schließen per ×, „Schließen“, Esc oder Klick auf
  den Hintergrund; das Fenster folgt den Farben der Site (hell und dunkel).
- **Zwischenspeicher & Offline:** eine Stunde `Cache-Control`, `Last-Modified`
  aus der jüngsten Änderung und `304 Not Modified` über
  `If-Modified-Since`. Im Offline-Modus bleiben die Feeds erreichbar, liefern
  aber keine Einträge mehr.
- **Schalter:** Unter **Einstellungen → Extras** lässt sich der Feed
  ausschalten; danach antworten `/feed.xml` und `/atom.xml` mit 404 und der
  Seitenkopf verlinkt sie nicht mehr.

### Beschreibung je Seite

Im Seiten-Editor steht unter den Schlagworten das Feld **Beschreibung**. Es
erscheint bei Google unter dem Titel und beim Teilen in Chats. Gespeichert
werden bis zu 300 Zeichen, der Zähler darunter zeigt den Stand („x von 155
Zeichen“) – rund 155 Zeichen passen in eine Suchergebnis-Zeile.

Der ganze Block (Feld, Hinweis und SERP-Vorschau) ist **standardmäßig
zugeklappt**, damit der Editor übersichtlich bleibt. Ein Klick auf die
Kopfzeile „Meta-Beschreibung für Suchmaschinen“ öffnet ihn; ist bereits eine
Beschreibung gesetzt, steht ihre Zeichenzahl als kleine Marke daneben.

Bleibt das Feld leer, nimmt die Seite automatisch ihren **Textanfang** (155
Zeichen, an der Wortgrenze gekürzt, mit „…“). Gibt es auch keinen Text, greift
der Slogan aus den Einstellungen.

### SERP-Vorschau im Seiten-Editor

Direkt unter dem Beschreibungsfeld zeigt eine Karte, wie die Seite in der
Google-Suche untereinander erscheint: oben Favicon-Kreis, Seitentitel und
Adresse, darunter der blaue Titel und die Beschreibung. Die Vorschau zieht
beim Tippen **live** nach – bei Titel, Slug, Sprache, Beschreibung und auch
beim Inhalt im TinyMCE-Editor.

- **Fallback wie im Frontend:** Ohne eigene Beschreibung erscheint der
  Textanfang, ohne Text der Slogan; ganz ohne Text steht ein Hinweis, dass
  hier der Textanfang erscheinen wird.
- **Kürzung wie bei Google:** Der Titel wird bei etwa 60 Zeichen an der
  Wortgrenze gekürzt, die Beschreibung bei 155 Zeichen – der Zähler unter der
  Karte zeigt beide Längen („Titel x/60 · Beschreibung y/155 Zeichen“).
- **Adresse:** Die Adresse der Startseite der Standardsprache erscheint als
  Wurzel, alle anderen Seiten mit ihrem Slug; die Schreibweise folgt dem
  Slug-Feld und der gewählten Sprache.
- Die Karte bleibt bewusst **hell** – auch im dunklen Admin – damit sie dem
  Suchergebnis bei Google entspricht.

### Kopfdaten im Frontend

Alle sieben mitgelieferten Themes binden dieselbe Datei ein
(`themes/default/site/head_meta.php`), direkt nach dem `<title>`:

- `<meta name="description">` – eigene Beschreibung oder Textanfang
- `<link rel="canonical">` – die aktuelle Adresse der Seite
- `<link rel="alternate" hreflang="…">` – die Sprachfassungen, sobald es
  mindestens zwei gibt, dazu `x-default` auf die Standardsprache. Neben den
  eingetragenen Übersetzungen wird auch die Gegenrichtung gesucht: Wer nur auf
  einer Seite den Verweis setzt, bekommt trotzdem eine saubere Verbindung.
  Nur veröffentlichte Fassungen zählen.
- `og:site_name`, `og:title`, `og:description`, `og:url`, `og:type`,
  `og:locale` und `twitter:card`, `twitter:title`, `twitter:description`
- `og:image` und `twitter:image`: das **erste Bild** der Seite, sonst das
  aktive Logo. Ist beides nicht vorhanden, bleibt die Zeile weg – ein leeres
  Bild würde nur eine kaputte Vorschau erzeugen.
- `<script type="application/ld+json">`: strukturierte Daten als `@graph` aus
  `Organization` (Name, Adresse, Logo), `WebSite` (Name, Adresse, Sprache, bei
  aktiver Suche mit `SearchAction`) und `WebPage` (Titel, Beschreibung, Adresse,
  Sprache, `datePublished`/`dateModified`, Bild falls vorhanden, Schlagworte).
  Alles entsteht aus denselben Daten wie die Meta-Angaben (`seo_json_ld()` in
  `app/seo.php`); ein `</script>` im Text kann nicht ausbrechen, weil die
  JSON-Ausgabe entsprechend entschärft wird.

Vorschau-Links, Suche und 404-Seite bekommen **keine** dieser Angaben; sie
tragen ohnehin einen `noindex`-Kopf.

### Weiterleitungen (301)

Wird der Slug einer Seite geändert, bleibt die alte Adresse gültig und führt
dauerhaft auf die neue. Das gilt auch für Lesezeichen und Suchtreffer.
Gemerkt wird das in `data/redirects.json`:

```json
{
    "alte-adresse": { "to": "neue-adresse", "created": "2026-12-14T02:07:26+01:00" }
}
```

- **Ketten** entstehen nicht: Zeigten schon Einträge auf die alte Adresse,
  werden sie gleich auf das neue Ziel umgebogen (`a → b`, dann `b → c` ergibt
  `a → c` und `b → c`).
- Ein **Ziel muss veröffentlicht** sein. Zeigt eine Weiterleitung auf einen
  Entwurf oder eine gelöschte Seite, bleibt es beim 404 statt bei einer
  Weiterleitung ins Nichts.
- Beim **Löschen** einer Seite räumt das CMS ihre Einträge weg – sowohl die von
  ihr ausgehenden als auch die auf sie zeigenden.
- Anfrage-Parameter wandern mit (`?utm_source=…` bleibt erhalten).
- Unten auf **Seiten** steht der Block „Weiterleitungen“ mit alter Adresse,
  Ziel und Datum. Der Papierkorb entfernt einen Eintrag; die alte Adresse
  liefert danach wieder „nicht gefunden“.

## 25. Voraussetzungen & Grenzen

**Benötigt**
- PHP 8.1+ (7.4+ möglich)
- `ext-dom` (HTML-Sanitizing, Markdown), `ext-mbstring` (UTF-8), `ext-zip` (Backups/Export), `ext-fileinfo` (MIME-Prüfung)
- Apache mit `mod_rewrite` oder `FallbackResource`
- Schreibrechte auf `data/` und `data/uploads/`

**Harte Grenzen im Code**
- Editor-Upload: nur `upload_max_filesize` / `post_max_size` (keine eigene Grenze im Code)
- Dateimanager: nur `upload_max_filesize` / `post_max_size` (keine eigene Grenze im Code)
- Galerie: 1920 × 1080 Pixel, 60 Megapixel und die PHP-Upload-Grenzen je Bild; was schon passt, wird unverändert übernommen (serverseitige Verkleinerung nur mit GD)
- Backup-Upload: 256 MB bzw. effektives PHP-Limit; 5.000 Dateien, 2 GB entpackt
- Markdown-Import: 50 Dateien, 1 MB je Datei
- Medienbibliothek im Editor: max. 200 Einträge
- Tags: 50 Zeichen, 30 je Seite
- Snapshots: 20 Stück
- Login: 5 Versuche / 15 Minuten pro IP
- Upload-Anfrage über `post_max_size` hinaus: HTTP 413 mit Hinweis (PHP verwirft den Body, bevor das Formular ankommt)

**Bedienhinweise / Eigenheiten**
- Wird eine Seite gelöscht oder ihr Slug geändert, bleiben `parent`-Verweise von Unterseiten auf den alten Slug zeigen; diese Seiten erscheinen dann als Wurzeleinträge. Vor Umbenennen/Löschen die Struktur prüfen. **Die alte Adresse selbst bleibt nach einer Umbenennung als 301 erreichbar** (siehe Kapitel 24), Unterseiten-Verweise ziehen aber nicht automatisch mit.
- Entwürfe und geplante Seiten erscheinen nie in Menüs/Fluss und sind für Besucher 404 – direkte URLs funktionieren nur angemeldet.
- Die Suche liest bei jedem Aufruf alle Seiten; ein Index existiert nicht.
- Das Footer-Menü ist flach; verschachtelte Menüs gibt es in Header und Sidebar.
- Sprachen werden aus den Dateien in `lang/` erkannt; ohne passende Datei keine neue Oberflächensprache.
- Ein Theme kann einzelne Templates weglassen; fehlende Dateien fallen auf `default` zurück.

---

*Diese Dokumentation wurde aus dem Quellcode und den vorhandenen Dateien erstellt. `README.md` und `SECURITY.md` wurden dabei nicht verändert.*

