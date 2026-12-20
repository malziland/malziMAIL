# ADR-0001: Grundsatzentscheidungen

Status: akzeptiert · Datum: 2026-12-20

## Ziel

Der Dienst soll auf gewöhnlichem Webhosting laufen, ohne eigenen Server, mit wenigen Abhängigkeiten, leicht auf einen
anderen Anbieter übertragbar und ohne Terminal einzurichten.

## Entscheidungen

1. **PHP ab 8.5 und MariaDB, ohne Framework.** Zwei Laufzeit-Bibliotheken: Mail-Parser und QR-Code.
2. **Ein Sammelpostfach.** Einfaches Webhosting kann Mails nicht an ein Programm übergeben. malziMAIL holt sie per IMAP ab,
   solange eine Seite offen ist. Der Zugriff ist selbst geschrieben, weil die PHP-Erweiterung `imap` oft fehlt.
3. **Hintergrundarbeit hängt an Seitenaufrufen und `/cron`.** Cronjobs sind auf Webhosting oft nur täglich möglich. Eine
   Sperre in der Datenbank verhindert doppelte Läufe.
4. **Einrichtung im Browser, nur mit dem Nötigsten.** Datenbank, Postfach, Admin-Passwort, Google. Danach sperrt sie sich.
5. **Keine Betreiberdaten im Paket.** Angaben für die Rechtsseiten stehen in `storage/legal/angaben.txt`.
6. **Geheimnisse:** Datenbank-Zugang und Hauptschlüssel liegen in `storage/config.php`, alles andere verschlüsselt in der
   Datenbank.
7. **Funktion folgt Konfiguration.** Es gibt keine Schalter, die etwas anderes anzeigen können, als wirklich passiert.
8. **Eine Instanz, ein Betreiber, ein Workshop.** Keine Verwaltung mehrerer Trainer:innen.
9. **Oberfläche und Doku auf Deutsch**, Code und Commits auf Englisch.
10. **Kein Branch-Schutz auf `main`.** Der Betreiber arbeitet direkt darauf. Automatische Updates werden nur übernommen,
    wenn alle Prüfungen grün sind.
