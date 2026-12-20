# Häufige Fragen

## Im Workshop

**Wie lange gilt eine Adresse?** Bis du den Workshop stoppst, höchstens 48 Stunden. Die Restzeit steht auf der Seite der
Teilnehmer:innen.

**Was passiert beim Stoppen?** Alle Mails und Google-Konten werden gelöscht, und der Workshop-Link ist ungültig. Beim nächsten
Start entsteht ein neuer Link.

**Kann jemand die Seite neu laden oder schließen?** Ja. Derselbe Browser zeigt danach wieder dieselbe Adresse.

**Es kommt keine Mail an.** Warte kurz, die Seite fragt von selbst nach. Hilft das nicht, sieh im Admin-Bereich im
**System-Check** nach, ob der Mail-Empfang funktioniert. Manche Dienste lehnen unbekannte Domains ab oder verschicken
verzögert.

**Es erscheint kein Google-Login.** Dann sind alle Konten vergeben, oder Google ist gerade nicht erreichbar. Der Grund steht auf
der Seite. Die Mail-Adresse funktioniert trotzdem.

**Wie viele Personen können mitmachen?** Mail-Adressen sind nicht begrenzt. Google-Konten gibt es so viele, wie dein
Google-Bereich erlaubt, am Anfang [meist 50](google-einrichtung.md#gut-zu-wissen).

**Dürfen Kinder und Jugendliche das verwenden?** Für Gemini und NotebookLM gelten
[Altersgrenzen](google-einrichtung.md#wer-darf-die-dienste-verwenden).

**Kann man Mails verschicken?** Nein, nur empfangen.

## Betrieb

**Was kostet es?** malziMAIL ist kostenlos, ebenso die Google-Ausgabe, die du dafür brauchst. Du zahlst nur Webhosting und Domain.

**Läuft es bei meinem Webhoster?** Nötig sind PHP ab 8.5, MariaDB oder MySQL und ein Sammelpostfach (Catch-all) mit IMAP. Die
Einrichtung prüft in Schritt 1, ob alles da ist.

**Kann ich meine bestehende Domain nehmen?** Nur, wenn du dort keine eigenen Mails empfängst. malziMAIL leert das Sammelpostfach.
Am besten nimmst du eine eigene Domain dafür.

**Kann ich mehrere Workshops gleichzeitig halten?** Nein. Eine Instanz führt einen Workshop zur selben Zeit. Für zwei gleichzeitig
brauchst du zwei Instanzen mit je einer Domain.

**Ich habe das Admin-Passwort vergessen.** Es lässt sich nicht per Mail zurücksetzen. Bewahre es deshalb in einem
Passwort-Manager auf. Ist es weg, lösche `storage/config.php`, leere die Datenbank und beginne
mit der [Installation](installation.md) von vorn.

**Darf ich das Programm verändern?** Ja, der Code steht unter der [MIT-Lizenz](../LICENSE). Für Name und Logo gelten eigene
[Regeln](../TRADEMARKS.md).
