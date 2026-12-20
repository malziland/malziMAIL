# malziMAIL installieren

Du brauchst kein Terminal, nur einen Browser und ein Programm zum Hochladen, zum Beispiel
[FileZilla](https://filezilla-project.org/) oder [Cyberduck](https://cyberduck.io/).

## Das brauchst du

- Webhosting mit **PHP 8.5 oder neuer** und einer **MariaDB- oder MySQL-Datenbank**. Die nötigen
  PHP-Erweiterungen (curl, iconv, mbstring, openssl, pdo_mysql) sind meist schon eingeschaltet. Schritt 1 der
  Einrichtung prüft sie.
- eine eigene **Domain** mit **SSL-Zertifikat** (die Adresse beginnt mit `https://`)
- ein **Sammelpostfach** (Catch-all) mit IMAP-Zugang für diese Domain:
  [Anleitung Postfach einrichten](postfach-einrichten.md)
- einen **Google-Bereich** mit Schlüsseldatei: [Anleitung Google einrichten](google-einrichtung.md)

## Installieren

1. **Herunterladen.** Lade unter [Releases](https://github.com/malziland/malziMAIL/releases/latest) die Datei
   `malzimail-….zip` herunter und entpacke sie. Nimm nicht den grünen Knopf „Code“, dort fehlen Bausteine.
2. **Hochladen.** Lade den Inhalt des Ordners `malzimail` in einen eigenen Ordner deines Webspace, auch die
   unsichtbaren Dateien `.htaccess`.
3. **Domain verbinden.** Lass die Domain beim Hoster auf den Unterordner `public` zeigen. Geht das nicht, nimm den
   Ordner darüber. Ein Unterordner einer bestehenden Webseite funktioniert nicht.
4. **Domain im Browser öffnen**, spätestens eine Stunde nach dem Hochladen. Die Einrichtung startet von selbst und
   erklärt vier Schritte: Datenbank, Postfach, Admin-Passwort, Google.
5. **Tägliches Aufräumen einrichten.** Suche auf der Zugangsseite deines Hosters nach **Cronjob** (manchmal „Geplante
   Aufgaben“) und lege einen an, der einmal am Tag `https://deine-domain/cron` aufruft. Ohne ihn bleiben abgelaufene
   Mails und Google-Konten so lange liegen, bis jemand die Seite besucht. Öffnest du die Adresse selbst im Browser,
   steht dort nur „ok“.

Damit läuft der Dienst.

## Danach

- **Vor dem ersten Einsatz:** [Impressum, Datenschutz und AGB anlegen](rechtstexte.md). Bis dahin zeigen die Seiten Lücken.
- **Im laufenden Betrieb:** [Sichern, Aktualisieren, Störungen](betrieb.md)
