# Mitmachen bei malziMAIL

Fehler und Ideen kannst du als [Issue](https://github.com/malziland/malziMAIL/issues) melden, Änderungen als Pull Request
schicken. Sicherheitslücken bitte vertraulich melden, siehe [SECURITY.md](SECURITY.md).

## Entwicklung einrichten

Nötig sind PHP ab 8.5, [Composer](https://getcomposer.org/), Node.js (Version in `.nvmrc`) und eine MariaDB nur für Tests:

```bash
npm install
composer install --working-dir=server
docker run -d --name malzimail-db -p 127.0.0.1:33911:3306 -e MARIADB_ROOT_PASSWORD=local-test-only \
  -e MARIADB_DATABASE=malzimail_test -e MARIADB_USER=malzimail_test -e MARIADB_PASSWORD=local-test-only mariadb:10.11
npm run check
```

`npm run test:browser -- <leerer Ordner>` spielt den ganzen Ablauf in einem echten Chrome durch. Unter Linux
oder Windows steht der Pfad zu Chrome in der Variable `CHROME`. Für den Test braucht es
zusätzlich eine leere Datenbank `malzimail_demo`. Dieser Befehl legt sie an und leert sie vor jedem weiteren Lauf:

```bash
docker exec malzimail-db mariadb -uroot -plocal-test-only -e "DROP DATABASE IF EXISTS malzimail_demo;
  CREATE DATABASE malzimail_demo; GRANT ALL ON malzimail_demo.* TO malzimail_test;"
```

## Regeln

1. **Tests:** Jede Änderung am Verhalten bringt einen Test mit. Die CI muss grün sein, Warnungen zählen wie Fehler.
2. **Größe:** Dateien bis 300 Zeilen, Funktionen bis 50 Zeilen und 4 Parameter. Ein Test prüft das.
3. **Sprache:** Oberfläche und Doku auf Deutsch, Code, Kommentare und Commits auf Englisch
   ([Conventional Commits](https://www.conventionalcommits.org/)).
4. **Umfang:** Eine Instanz, ein Betreiber, ein Workshop zur selben Zeit. Keine Verwaltung mehrerer Trainer:innen.
5. **Keine persönlichen Daten** im Code, in Tests oder in Bildern. Beispiele sind erfunden.
6. **Datenbank:** Änderungen nur als neue Datei in `server/migrations`, die etwas ergänzt und sich wiederholen lässt. Die
   letzte Zeile heißt `-- end of migration`, daran erkennt malziMAIL eine vollständig hochgeladene Datei.
