# Impressum, Datenschutz und AGB anlegen

malziMAIL wird **ohne Betreiberdaten** ausgeliefert. Wo noch etwas fehlt, steht auf den Seiten eine Lücke wie
`[Vor- und Nachname]`. Fülle sie aus, bevor andere den Dienst benutzen.

**Verantwortlich bist du als Betreiber.** Die Texte sind Vorlagen für Österreich und ersetzen keine Rechtsberatung.
Betreibst du den Dienst in einem anderen Land, musst du sie anpassen.

## 1. Deine Angaben eintragen

Alle drei Seiten holen sich deine Angaben aus **einer** Datei. Du trägst also nichts doppelt ein.

1. Öffne auf deinem Webspace den Ordner `storage/legal`. Benenne dort die Datei `angaben-vorlage.txt` in `angaben.txt`
   um. Das machst du nur einmal: Gibt es `angaben.txt` schon, lass die Vorlage einfach liegen.
2. Öffne `angaben.txt` mit einem einfachen Textprogramm.
3. Schreibe hinter jeden Doppelpunkt deine Angabe, zum Beispiel `Ort: Linz`, und speichere.
4. Öffne `/impressum`, `/datenschutz` und `/nutzungsbedingungen` und lies alles einmal durch.

Eine neue Version von malziMAIL bringt nur die leere Vorlage mit. Deine `angaben.txt` bleibt, wie sie ist.

| Zeile in der Datei | Pflicht | Steht dann in |
|---|---|---|
| Name des Dienstes | ja | Impressum, Datenschutz, AGB |
| Vor- und Nachname | ja | Impressum, Datenschutz, AGB |
| Straße und Hausnummer, PLZ, Ort, Land | ja | Impressum, AGB |
| Kontakt-E-Mail | ja | Impressum, Datenschutz, AGB |
| Webhoster | ja | Datenschutz, AGB |
| Stand (Datum der letzten Änderung) | ja | Datenschutz, AGB |
| Firma | nur Firma oder Verein | Impressum, Datenschutz, AGB |
| Funktion, zum Beispiel „Geschäftsführerin“ | nur Firma oder Verein | Impressum, Datenschutz, AGB |
| UID, Firmenbuchnummer, ZVR-Zahl und eigene Zeilen | nur Firma oder Verein | Impressum, AGB |

Was du nicht ausfüllst, bleibt auf der Seite als Lücke sichtbar, zum Beispiel `[Stand]`. Nur Zeilen für Firmen und
Vereine verschwinden, wenn sie leer sind.

## 2. Das musst du selbst erledigen

malziMAIL kann dir diese Punkte nicht abnehmen. Im Zweifel hilft dir eine Rechtsberatung.

1. **Vertrag mit dem Webhoster:** Schließe einen Vertrag zur Auftragsverarbeitung (Art. 28 DSGVO) ab. Viele Hoster
   bieten ihn auf der Zugangsseite an. Frage auch, wie lange Server-Protokolle und Sicherungen gespeichert werden.
2. **Vertrag mit Google:** In der Admin-Konsole unter **Konto → Kontoeinstellungen → Rechtliches und Compliance** steht
   der „Zusatz zur Verarbeitung von Cloud-Daten“. Prüfe, ob er gilt, oder stimme ihm dort zu.
   ([Hilfe](https://knowledge.workspace.google.com/admin/compliance/privacy-compliance-and-records-for-google-workspace-and-cloud-identity?hl=de))
3. **Vertragspartner bei Google:** Im Datenschutz steht Google Cloud EMEA Limited (Irland). Das gilt nicht überall:
   Frankreich, Italien und Polen haben eigene Gesellschaften. Sieh in der
   [Liste von Google](https://cloud.google.com/terms/google-entity) nach.
4. **Rechtsgrundlagen prüfen:** Die Vorlage stützt sich meist auf das berechtigte Interesse. Ob das bei dir passt, hängt
   davon ab, wer du bist. Für Schulen und Behörden können andere Regeln gelten.
5. **Datenschutzbeauftragte:** Prüfe, ob du jemanden benennen musst (Art. 37 DSGVO), und ergänze dann die Kontaktdaten
   im Datenschutz.
6. **Verzeichnis führen:** Prüfe, ob du den Dienst in dein Verzeichnis der Verarbeitungstätigkeiten aufnehmen musst
   (Art. 30 DSGVO).
7. **Postfach und Webseite bei verschiedenen Anbietern:** Die Vorlage nennt nur einen Webhoster. Ergänze den zweiten im
   Datenschutz in der Tabelle „Wer ist beteiligt?“ und unter „Das Rechtliche“. Auch mit ihm brauchst du einen Vertrag.
8. **Vereine in Österreich:** Trage den Vereinsnamen bei `Firma`, die Funktion bei `Funktion` und die ZVR-Zahl bei
   `ZVR-Zahl` ein. Vereine müssen die ZVR-Zahl nach außen angeben
   ([§ 18 Vereinsgesetz](https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20001917)).
9. **Einwilligungen einholen:** bei Teilnehmer:innen unter 14 von den Eltern, und von allen das Einverständnis, bevor
   sie Gemini oder NotebookLM verwenden. Mehr dazu:
   [Wer darf die Dienste verwenden?](google-einrichtung.md#wer-darf-die-dienste-verwenden)
10. **Täglicher Cronjob:** Der Datenschutz sagt zu, dass einmal am Tag aufgeräumt wird. Das stimmt nur, wenn du den
    Cronjob eingerichtet hast ([Installation, Schritt 5](installation.md#installieren)).

### Jemand verlangt Auskunft, Löschung oder Widerspruch

- **„Workshop stoppen“ löscht alle Mails und Google-Konten sofort**, aber immer für alle Teilnehmer:innen. Für eine
  einzelne Adresse gibt es keine Funktion. Versprich sie also nicht.
- **Vergebene Adressen bleiben gespeichert**, damit keine zweimal vergeben wird. Sie stehen in der Datenbank in der
  Tabelle `addresses`. Musst du eine davon löschen, geht das nur dort von Hand und erst, wenn der Workshop gestoppt ist
  und im Admin-Bereich kein Google-Konto mehr belegt ist.
- **Antworte innerhalb eines Monats** (Art. 12 DSGVO).

## 3. Die Texte selbst ändern

1. Öffne auf deinem Webspace den Ordner `templates/legal`. Dort liegen die Vorlagen:

   | Seite | Datei |
   |---|---|
   | Impressum | `impressum.php` |
   | Datenschutz | `datenschutz.php` |
   | AGB | `nutzungsbedingungen.php` |

2. Kopiere die gewünschte Datei in den Ordner `storage/legal`.
3. Öffne die Kopie mit einem einfachen Textprogramm und ändere den Text. malziMAIL zeigt ab sofort deine Fassung.

Ändere nie die Vorlage selbst: Eine neue Version von malziMAIL überschreibt sie. Deine Kopie in `storage/legal` bleibt
erhalten. Änderungen an unserer Vorlage kommen dann aber nicht bei dir an, vergleiche sie also nach jedem Update. Willst
du zur Vorlage zurück, lösche deine Kopie.

### Was darf ich ändern?

Alles, was du als normalen Satz lesen kannst. Was zwischen `<` und `>` steht, lässt du stehen:

- `<p>…</p>` ist ein Absatz, `<h2>…</h2>` eine Überschrift, `<li>…</li>` ein Punkt in einer Liste.
- `<?= $e($c['name']) ?>` ist ein Platzhalter. Dort setzt malziMAIL deine Angabe aus `angaben.txt` ein.
- Ein ganzer Abschnitt reicht von `<section>` bis `</section>`. Du kannst ihn kopieren oder löschen.

Beispiel, vorher und nachher:

```html
<p>Die Nutzung außerhalb dieses Kontextes ist nicht vorgesehen.</p>
<p>Die Nutzung ist nur im Unterricht unserer Schule erlaubt.</p>
```

Zeigt die Seite danach einen Fehler, wurde ein Zeichen zu viel gelöscht. Lösche deine Kopie und beginne neu.

### Diese Stellen passen nur für Österreich

- **AGB, Abschnitte 3 und 9:** Altersgrenze 14 Jahre (in Deutschland zum Beispiel 16)
- **AGB, Abschnitt 11:** anwendbares Recht und Gerichtsstand
- **Datenschutz, „Das Rechtliche“:** Altersgrenze 14 Jahre und Vertragspartner bei Google
- **Datenschutz, „Wer ist beteiligt?“:** Vertragspartner bei Google
- **Datenschutz, „Deine Rechte“:** zuständige Behörde für Beschwerden
