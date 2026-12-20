# Aufbau

Das Programm liegt im Ordner `server/`. Es ist PHP ohne Framework, die Seiten laden ein wenig JavaScript ohne Build-Schritt. Warum
das so ist, steht in den [Grundsatzentscheidungen](adr/ADR-0001-grundsatzentscheidungen.md).

## Bestandteile

| Ordner | Aufgabe |
|---|---|
| `public/` | einziger Ordner, den der Browser erreicht: `index.php`, JavaScript, Gestaltung, Schrift |
| `src/App` | nimmt jede Anfrage an, verteilt sie und räumt danach auf |
| `src/Setup`, `src/Configuration` | Einrichtung im Browser; dieselben Formulare dienen später den Einstellungen |
| `src/Admin`, `src/Workshop` | Anmeldung, Workshop starten und stoppen, System-Check |
| `src/Participant`, `src/Address` | Adressen vergeben, Posteingang, sichere Anzeige von Mails |
| `src/Mail` | Sammelpostfach abholen, Mails lesen und zuordnen |
| `src/Google` | Wegwerf-Konten anlegen, prüfen und löschen |
| `src/Security`, `src/Http`, `src/Database` | Verschlüsselung, Verbindungen, Datenbankzugriff |
| `src/Legal`, `templates/` | Rechtsseiten und alle Seitenvorlagen |
| `src/Settings`, `src/Status`, `src/Support`, `src/View` | gemeinsame Helfer: Einstellungen, Zustand, Uhr und Sperren, Seitenaufbau |
| `migrations/` | Aufbau der Datenbank, wird von selbst angewendet |
| `storage/` | Zugangsdaten, eigene Angaben und Fehlerprotokoll dieser Instanz, vom Web aus gesperrt |

## Der Weg einer Mail

1. Ein Absender schickt eine Mail, zum Beispiel an `eule8173@deine-domain.at`. Sie landet im Sammelpostfach.
2. Die Seite der teilnehmenden Person fragt regelmäßig bei malziMAIL nach.
3. malziMAIL holt neue Mails über eine verschlüsselte Verbindung (IMAP) ab.
4. Es ordnet jede Mail ihrer Adresse zu und speichert sie verschlüsselt.
5. Es löscht die Mail im Sammelpostfach.
6. Die Mail erscheint im Posteingang.

Erst wenn eine Mail gespeichert ist, wird sie im Postfach gelöscht. Geht unterwegs etwas schief, wird sie beim nächsten Mal wieder
versucht. Mails an unbekannte oder abgelaufene Adressen werden verworfen.

## Der Lebenslauf einer Adresse

1. **Vergeben:** Jemand öffnet den Workshop-Link. malziMAIL vergibt eine neue Adresse und legt das Google-Konto an.
2. **Aktiv:** Mails kommen an, der Google-Login funktioniert.
3. **Gelöscht:** Der Workshop wird gestoppt, oder 48 Stunden sind vorbei.

Vor jeder Anfrage an Google merkt sich malziMAIL das geplante Konto. So bleibt auch dann keines übrig, wenn die Verbindung mitten
im Anlegen abreißt. Gelöscht werden nur Konten, die malziMAIL selbst angelegt hat.

## Hintergrundarbeit

Webhosting kennt keine dauernd laufenden Programme. malziMAIL arbeitet deshalb nach Seitenaufrufen und einmal täglich über `/cron`.
Sperren in der Datenbank verhindern, dass zwei Aufrufe dasselbe gleichzeitig tun.

## Datenbank

| Tabelle | Inhalt |
|---|---|
| `workshops` | Workshop-Link, Beginn und Ende |
| `addresses` | vergebene Adressen mit Ablaufzeit und Google-Login |
| `messages` | Mails, Betreff und Inhalt verschlüsselt |
| `settings` | Einstellungen, Geheimnisse verschlüsselt |
| `mail_attempts`, `google_account_states` | Merkzettel für Mails und Konten, bei denen etwas noch einmal versucht werden muss |
| `schema_migrations` | welche Dateien aus `migrations/` schon angewendet sind |
