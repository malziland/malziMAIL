# Neue Version veröffentlichen

1. Version in `package.json` setzen und im [Changelog](../CHANGELOG.md) als obersten Eintrag beschreiben, committen.
2. `npm run check`, `npm run test:browser -- <leerer Ordner>` und `scripts/geheimnisse.sh` müssen grün sein. Das letzte
   sucht in allen Commits nach Passwörtern und Schlüsseln und braucht [gitleaks](https://github.com/gitleaks/gitleaks).
3. Hochladen und warten, bis die Prüfungen auf GitHub grün sind.
4. Auf `main` wechseln. `scripts/paket.sh X.Y.Z <Zielordner>` baut, was gerade ausgecheckt ist: die ZIP-Datei und eine
   Prüfsumme (`.sha256`), nur aus eingecheckten Dateien. Passt die Version nicht, fehlt etwas oder startet die Einrichtung nicht, entsteht keine Datei.
5. Tag `vX.Y.Z` auf den Commit setzen, den das Skript nennt, hochladen und auf GitHub ein Release mit beiden Dateien
   anlegen.

## Prüfungen auf GitHub

Sie laufen bei jedem Hochladen auf `main`, bei jedem Pull Request und jeden Montag. Der Montagslauf prüft auch, was seit dem letzten
Mal automatisch übernommen wurde.

- **Automatisch übernommen** werden Updates der Entwicklungswerkzeuge sowie kleine Updates der Bibliotheken und der
  GitHub-Bausteine, wenn alles grün ist. Neue Versionen warten vorher 14 Tage, Sicherheits-Updates nicht. Große Sprünge
  bleiben für dich offen.
- **Pause nach 60 Tagen:** Tut sich im Repository 60 Tage nichts, schaltet GitHub den Montagslauf ab
  ([Quelle](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#schedule)).
  Wieder einschalten: auf GitHub **Actions**, links **CI**, dann **Enable workflow**.
- **gitleaks** aktualisiert sich nicht von selbst. Version und Prüfsumme stehen in `.github/workflows/ci.yml`.

## Eine Instanz aktualisieren

Nur aktualisieren, wenn kein Workshop läuft. Neue ZIP-Datei entpacken und alles über die alten Dateien hochladen, nichts vorher löschen. `storage/config.php` und
`storage/legal/angaben.txt` sind nicht in der ZIP-Datei und bleiben unverändert. Danach prüfen: Startseite, `/admin` zeigt
„Anmelden“, Impressum zeigt die eigenen Angaben, `VERSION` nennt die neue Nummer. Anschließend einen Workshop starten und
eine Probe-Mail schicken.

**Zurück zur alten Version:** die ZIP-Datei der alten Version genauso hochladen. Änderungen an der Datenbank dürfen
deshalb immer nur ergänzen, nie etwas entfernen.
