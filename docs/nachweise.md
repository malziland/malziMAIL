# Nachweise

Was geprüft ist, womit und mit welchem Ergebnis. Stand: 20.12.2026, Version 1.0.0, macOS mit PHP 8.5.8 und Node 24.
Ungültig wird eine Zeile, sobald sich der betroffene Teil ändert. Dann wird sie neu gemessen.

| Anforderung | Befehl | Ergebnis |
|---|---|---|
| Code fehlerfrei nach strengster Stufe | `vendor/bin/phpstan analyse` (Stufe max, ohne Ausnahmen) | 0 Fehler |
| Einheitlicher Stil | `vendor/bin/phpcs`, `npm run lint` | 0 Fehler, 0 Warnungen |
| Verhalten | `vendor/bin/phpunit`, zufällige Reihenfolge, echte MariaDB | 297 Tests, 8882 Prüfungen bestanden |
| Testabdeckung, mindestens 80 % | `vendor/bin/phpunit --coverage-filter src --coverage-clover clover.xml` mit der Erweiterung pcov; die CI bricht unter 80 % ab | 94,94 % der Zeilen |
| Kleine Dateien und Funktionen | `tests/Quality/CodeLimitsTest.php` | eingehalten |
| Ganzer Ablauf im Browser: Einrichtung, Workshop, Mail, Stopp | `npm run test:browser` | bestanden |
| Darstellung auf Computer, Tablet, Handy | im Browsertest bei 1280, 820 und 375 Pixel | nichts ragt hinaus |
| Barrierefreiheit, hell und dunkel, samt Farbkontrast | axe-core im Browsertest, alle Seiten | 0 Verstöße |
| Schadcode in Mails wird blockiert | im Browsertest mit Skript in der Mail | blockiert |
| Bekannte Schwachstellen in Bausteinen | `npm audit`, `composer audit` | keine |
| Keine Geheimnisse im Projekt | gitleaks | keine gefunden |

Grenzen: Google und der Mail-Server sind in den Tests nachgebildet. Beides wurde zusätzlich an einer echten Instanz
auf Webhosting erprobt: Mail von einem anderen Anbieter empfangen, Anmeldung bei Google mit einem Wegwerf-Konto.
