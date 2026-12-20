# Sicherheit

Überblick für Betrieb und Entwicklung. Lücken bitte vertraulich melden: [SECURITY.md](../SECURITY.md).

## Was geschützt wird

| Wert | Schutz |
|---|---|
| Betreff und Inhalt der Mails | AES-256-GCM in der Datenbank, höchstens 48 Stunden abrufbar |
| Passwort des Postfachs, Google-Schlüssel | AES-256-GCM, eigener Schlüssel je Zweck (HKDF), werden nie angezeigt |
| Hauptschlüssel, Datenbank-Zugang | nur in `storage/config.php`, vom Web aus gesperrt |
| Admin-Passwort | nur als Prüfwert (Argon2id) |
| Workshop-Link | neu bei jedem Start, ungültig nach dem Stopp |

## Wogegen

| Gefahr | Maßnahme |
|---|---|
| Schadcode in einer Mail | Anzeige in einem abgeschotteten Rahmen ohne Skripte; Teile, die beim Öffnen eine Verbindung aufbauen, werden entfernt |
| Eingeschleuster Code auf den Seiten | strenge Content-Security-Policy ohne `unsafe-inline`, alle Werte werden maskiert |
| SQL-Injection | nur gebundene Parameter |
| Erraten des Admin-Passworts | nach 8 Versuchen eine Minute Sperre je Netz; Browser, die schon angemeldet waren, zählen getrennt |
| Gestohlene Admin-Anmeldung | endet nach 30 Tagen; „Abmelden“ beendet alle Anmeldungen auf allen Geräten |
| Fremde Seiten lösen Aktionen aus | Prüfung der Herkunft bei jeder schreibenden Anfrage |
| Fremde übernehmen die Einrichtung | Schritt 1 nur eine Stunde nach dem Hochladen, danach nur im selben Browser, am Ende gesperrt |
| Postfach-Passwort an falschen Server | Bei neuem Server oder Benutzernamen muss es neu eingegeben werden |
| Unverschlüsselte Verbindung | Umleitung auf HTTPS, Eingaben ohne HTTPS werden abgelehnt |

## Bewusst so

- **Das Google-Passwort ist der Name vor dem @.** So müssen Teilnehmer:innen nur ein Wort abtippen. Wer die Adresse
  kennt, kann sich damit bei Google anmelden, solange das Konto besteht. Dort also nichts Persönliches speichern. Das
  steht auch im Datenschutz und in den Nutzungsbedingungen.
- **Wer den Workshop-Link hat, gehört dazu.** Teilnehmer:innen eines Workshops sind voreinander nicht streng getrennt.
- **Keine Begrenzung beim Anlegen von Adressen.** Schutz ist der geheime Workshop-Link, Google begrenzt die Zahl der
  Konten.
- **Der Admin-Login lässt sich in einem neuen Browser kurz blockieren.** Wer im selben Netz achtmal ein falsches
  Passwort eingibt, sperrt dort für eine Minute alle Browser, in denen sich noch nie jemand angemeldet hat. Melde dich
  deshalb vor dem Workshop einmal an.
- **Der Betreiber kann alles entschlüsseln**, weil das Programm selbst auf die Daten zugreifen muss.

## Löschen

„Workshop stoppen“ löscht alle Mails und Google-Konten sofort. Ist Google gerade nicht erreichbar oder läuft eine
Adresse vorher ab, übernimmt das Aufräumen: bei Seitenaufrufen und beim täglichen Aufruf von `/cron`.

Das bleibt danach noch:

- **Vergebene Adressen** ohne Mails und ohne Passwort, damit keine ein zweites Mal vergeben wird.
- **Google** hebt gelöschte Konten intern noch [bis zu 20 Tage](https://knowledge.workspace.google.com/admin/users/restore-a-recently-deleted-user?hl=de) auf, bevor sie endgültig weg sind. Darauf hat
  malziMAIL keinen Einfluss. Anmelden kann sich damit niemand mehr.
- **Server-Protokoll und Sicherungen des Webhosters.** Wie lange, bestimmt der Webhoster. Im Protokoll stehen IP-Adresse
  und Zeitpunkt jedes Aufrufs, beim Öffnen des Workshop-Links auch dieser.
