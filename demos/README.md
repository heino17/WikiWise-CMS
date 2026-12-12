# Demo-Archive

Hier liegen die mitgelieferten Demo-Inhalte. Beim Installieren, in der
Dashboard-Karte „Demo-Inhalte“ und auf der Sicherungsseite erscheinen sie als
Auswahlliste – man muss die Datei also nicht erst suchen und hochladen.
Angezeigt wird der Dateiname ohne `.zip`, dazu die Seitenzahl aus der
`demo.json`.

## Eine Demo ablegen

1. In der Zielinstallation **Sicherung → Demo-Daten → „Als Demo exportieren“**.
2. Die Datei `wikiwise-demo-YYYYmmdd-HHMMSS.zip` hier ablegen und **umbenennen**:

```
demos/handbuch.zip
demos/verein.zip
demos/portfolio.zip
```

Stabile Namen statt Datum: So bleibt erkennbar, welche Fassung gilt, und ein
Update ersetzt dieselbe Datei, statt eine zweite anzulegen.

3. Kurz prüfen, ob die Demo erkannt wird – die Auswahlliste zeigt den
   Dateinamen und die Seitenzahl aus der `demo.json` im Archiv:

```
unzip -p demos/handbuch.zip demo.json
```

## Regeln

- **Nur `.zip`**, flach im Ordner, Name ohne Leerzeichen und ohne Unterordner
  (erlaubt sind Buchstaben, Ziffern, Punkt, Unterstrich, Minus).
- **Muss eine `demo.json` enthalten.** Dateien ohne gültige Markierung werden
  ignoriert und erscheinen nicht in der Auswahl. Ein normales Backup ist keine
  Demo.
- **Klein halten.** Ein paar hundert KB bis etwa 2 MB sind ideal. Git behält
  jede Fassung für immer; eine 2-MB-Demo zehnmal neu exportiert sind 20 MB
  Geschichte. Also lieber einmal committen, wenn die Demo fertig ist.
- **Inhalt prüfen.** Der Export nimmt *alle* Dateien aus `data/uploads/` mit –
  auch PDFs. Hier darf nichts Vertrauliches hinein.

## Öffentlich abrufbar

Die `.htaccess` im Projekt sperrt `data/`, `app/` und Dateiendungen wie `.json`
oder `.md`, aber nicht `.zip`. `demos/handbuch.zip` ist damit direkt
herunterladbar – praktisch zum Weitergeben, aber eben auch für jeden anderen.
Genau dafür sind Demos gedacht; vertrauliche Daten gehören nicht hierher.
Das Auflisten des Ordners ist per `Options -Indexes` abgeschaltet.

## Entfernen

Datei löschen, committen – fertig. Der Eintrag verschwindet aus der Auswahl,
weil die Liste bei jedem Aufruf neu aus dem Ordner gelesen wird.
