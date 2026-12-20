# Postfach einrichten

Alle Mails an deine Teilnehmer:innen landen in **einem** Postfach. malziMAIL meldet sich dort an, holt jede Mail ab,
ordnet sie der richtigen Person zu und löscht sie aus dem Postfach.

> Nimm dafür ein eigenes, leeres Postfach, nie dein persönliches. malziMAIL löscht dort jede abgeholte Mail.

## Anlegen

1. Öffne bei deinem Webhoster den Bereich **E-Mail** und lege für deine Domain ein neues Postfach an.
2. Gib als Adresse einen Stern vor dem @ ein: `*@deine-domain.at`. Das Postfach nimmt dann alle Adressen dieser Domain
   an. Bei manchen Hostern heißt das „Catch-all“ oder „Sammelpostfach“.
3. Vergib ein Passwort und notiere es.
4. Suche in der Hilfe deines Hosters den **Posteingangs-Server für IMAP**. Bei IONOS lautet er `imap.ionos.de`.

## Diese vier Angaben braucht die Einrichtung

| Angabe | Beispiel |
|---|---|
| E-Mail-Domain | `deine-domain.at` |
| Posteingangs-Server (IMAP) | `imap.ionos.de` |
| Benutzername des Postfachs | `*@deine-domain.at` |
| Passwort des Postfachs | das Passwort aus Punkt 3 |

## Später etwas ändern

- **Passwort beim Hoster geändert:** im Admin unter **Einstellungen → Postfach** das neue eintragen. Bis dahin kommen
  keine Mails an.
- **Anderer Webhoster:** auf derselben Seite alle Angaben überschreiben.
