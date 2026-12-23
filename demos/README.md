# Demo-Archive

Hier liegen die mitgelieferten Demo-Inhalte. Beim Installieren, in der
Dashboard-Karte „Demo-Inhalte“ und auf der Sicherungsseite erscheinen sie als
Auswahlliste – man muss die Datei also nicht erst suchen und hochladen.
Angezeigt wird der Dateiname ohne `.zip`, dazu Theme, Seitenzahl und Größe aus
der `demo.json`.

## Eine Demo ablegen

Die vier Theme-Archive (`wikiwise-demo-default`, `-docs`, `-editorial`,
`-minimal`) teilen sich denselben Inhalt und unterscheiden sich nur im Theme.
Dazu kommt `wikiwise-demo-marjan` mit eigenem Inhalt im Theme `default`
(18 Seiten auf Deutsch und Englisch, Galerie, Audio- und Video-Vorschau,
eigene Farbwelt) – eine persönlich gestaltete Liebeserklärung an WikiWise CMS.

1. In der Zielinstallation das gewünschte Theme und die Inhalte einstellen.
2. **Sicherung → Demo-Daten**: Demo-Name steht schon auf `wikiwise-demo-<theme>`.
   Vor dem Export zeigt die Seite Größe und größte Dateien; **Nur verwendete
   Dateien** ist standardmäßig angehakt. Der Export lädt `<name>.zip` herunter.
3. Die Datei unter dem Theme-Namen hier ablegen. Mitgeliefert sind:

```
demos/wikiwise-demo-default.zip
demos/wikiwise-demo-docs.zip
demos/wikiwise-demo-editorial.zip
demos/wikiwise-demo-minimal.zip
demos/wikiwise-demo-marjan.zip
```

Stabile Namen statt Datum: So bleibt erkennbar, welche Fassung gilt, und ein
Update ersetzt dieselbe Datei, statt eine zweite anzulegen.

4. Kurz prüfen, ob die Demo erkannt wird – die Auswahlliste zeigt den
   Dateinamen, das Theme, die Seitenzahl und die Größe aus der `demo.json`:

```
unzip -p demos/wikiwise-demo-default.zip demo.json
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
- **Inhalt prüfen.** Der Export nimmt standardmäßig nur Uploads mit, die in
  Seiten oder Einstellungen verwendet werden; ohne Häkchen sind es alle. Hier
  darf nichts Vertrauliches hinein.

## Öffentlich abrufbar

Die `.htaccess` im Projekt sperrt `data/`, `app/` und Dateiendungen wie `.json`
oder `.md`, aber nicht `.zip`. `demos/wikiwise-demo-default.zip` ist damit direkt
herunterladbar – praktisch zum Weitergeben, aber eben auch für jeden anderen.
Genau dafür sind Demos gedacht; vertrauliche Daten gehören nicht hierher.
Das Auflisten des Ordners ist per `Options -Indexes` abgeschaltet.

## Entfernen

Datei löschen, committen – fertig. Der Eintrag verschwindet aus der Auswahl,
weil die Liste bei jedem Aufruf neu aus dem Ordner gelesen wird.
