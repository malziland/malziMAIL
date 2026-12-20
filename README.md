<div align="center">

# malziMAIL

**Wegwerf-Mail-Adressen und Google-Logins für Workshops.**<br>
Link öffnen, sofort loslegen. Nach dem Workshop ist alles wieder weg.

[![CI](https://img.shields.io/github/actions/workflow/status/malziland/malziMAIL/ci.yml?branch=main&style=flat-square&label=CI&logo=githubactions&logoColor=white)](https://github.com/malziland/malziMAIL/actions/workflows/ci.yml)
[![Version](https://img.shields.io/github/v/release/malziland/malziMAIL?style=flat-square&label=Version&color=17677f)](https://github.com/malziland/malziMAIL/releases/latest)
[![Lizenz: MIT](https://img.shields.io/badge/Lizenz-MIT-17677f?style=flat-square)](LICENSE)
[![Letzte Änderung](https://img.shields.io/github/last-commit/malziland/malziMAIL?style=flat-square&label=Letzte%20%C3%84nderung&color=17677f)](https://github.com/malziland/malziMAIL/commits/main)<br>
[![PHP 8.5 und 8.6](https://img.shields.io/badge/PHP-8.5%20%7C%208.6-777BB4?style=flat-square&logo=php&logoColor=white)](docs/installation.md)
[![JavaScript ohne Build-Schritt](https://img.shields.io/badge/JavaScript-ohne%20Build--Schritt-b8860b?style=flat-square&logo=javascript&logoColor=white)](docs/architektur.md)
[![MariaDB oder MySQL](https://img.shields.io/badge/MariaDB%20%7C%20MySQL-Datenbank-003545?style=flat-square&logo=mariadb&logoColor=white)](docs/installation.md)
[![PHPStan: Stufe max](https://img.shields.io/badge/PHPStan-Stufe%20max-17677f?style=flat-square)](docs/nachweise.md)
[![Stil: PSR-12](https://img.shields.io/badge/Stil-PSR--12-17677f?style=flat-square)](docs/nachweise.md)
[![Testabdeckung mindestens 80 %](https://img.shields.io/badge/Testabdeckung-mind.%2080%20%25-17677f?style=flat-square)](docs/nachweise.md)
[![Barrierefreiheit mit axe geprüft](https://img.shields.io/badge/Barrierefreiheit-mit%20axe%20gepr%C3%BCft-17677f?style=flat-square)](docs/nachweise.md)
[![Dependabot aktiv](https://img.shields.io/badge/Dependabot-aktiv-17677f?style=flat-square&logo=dependabot&logoColor=white)](.github/dependabot.yml)<br>
[![Verhaltenskodex: Contributor Covenant 2.1](https://img.shields.io/badge/Contributor%20Covenant-2.1-17677f?style=flat-square)](CODE_OF_CONDUCT.md)

[Installieren](docs/installation.md) · [Alle Anleitungen](docs/README.md) · [Häufige Fragen](docs/haeufige-fragen.md)

<picture><source media="(max-width: 600px)" srcset="docs/bilder/handy-mitmachen.png"><img src="docs/bilder/teilnehmer.png" width="860" alt="Ansicht für Teilnehmer:innen: links die Zugangsdaten, rechts der Posteingang"></picture>

</div>

## Wozu?

In Workshops zu KI und digitalen Werkzeugen geht viel Zeit verloren, bis alle angemeldet sind. Manche haben kein
Google-Konto, andere kein Passwort dabei, und niemand möchte die private Mail-Adresse bei einem Test-Dienst eintragen.

Mit malziMAIL öffnen alle denselben Link und bekommen sofort eine eigene Mail-Adresse, die zugleich ein Google-Login
ist. Gedacht ist das für Trainer:innen, Lehrkräfte, Vereine und Bildungseinrichtungen.

## Was es kann

**Für Teilnehmer:innen**

- **Nichts zu installieren, kein Konto nötig:** Workshop-Link oder QR-Code öffnen genügt.
- **Eigene Mail-Adresse:** Bestätigungsmails und Codes erscheinen von selbst auf der Seite.
- **Google-Login inklusive:** für Gemini, NotebookLM und „Mit Google anmelden“ ([Altersgrenzen](docs/google-einrichtung.md#wer-darf-die-dienste-verwenden) beachten).
- **Für Handy, Tablet und Computer**, hell und dunkel, mit Tastatur und Vorleseprogramm bedienbar.

**Für die Workshop-Leitung**

- **Ein Knopf zum Starten, einer zum Stoppen.** Beim Stoppen werden alle Mails und Google-Konten gelöscht.
- **Automatisches Ende:** Vergisst du das Stoppen, läuft jede Adresse nach höchstens 48 Stunden ab.
- **System-Check:** zeigt auf einen Blick, ob Mail-Empfang, Google, Verschlüsselung und Aufräumen funktionieren.

**Für den Betrieb**

- **Gewöhnliches Webhosting reicht.** Kein eigener Server, kein Terminal.
- **Einrichtung im Browser** in vier Schritten, jeder erklärt, was einzutragen ist.
- **Verschlüsselt gespeichert:** Mails und Zugangsdaten liegen nie lesbar in der Datenbank.
- **Vorlagen für Impressum, Datenschutz und AGB** sind dabei.

## So läuft ein Workshop ab

1. **Starten:** Du startest den Workshop und zeigst den Link oder den QR-Code.
2. **Mitmachen:** Alle öffnen den Link und haben sofort ihre Zugangsdaten.
3. **Mails lesen:** Bestätigungen und Codes kommen automatisch an.
4. **Stoppen:** Ein Knopf, und alle Mails und Google-Konten sind gelöscht.

<p align="center">
<img src="docs/bilder/handy-starten.png" width="270" alt="Starten: Admin-Bereich mit laufendem Workshop, Workshop-Link und QR-Code">
<img src="docs/bilder/handy-mitmachen.png" width="270" alt="Mitmachen: Zugangsdaten und Posteingang am Handy">
<img src="docs/bilder/handy-mail.png" width="270" alt="Mails lesen: geöffnete Mail mit einem Bestätigungscode">
</p>

## So arbeitet es

<p align="center"><img src="docs/bilder/aufbau.svg" width="560" alt="Ablauf: Absender schicken Mails an das Sammelpostfach deiner Domain. malziMAIL auf deinem Webhosting holt sie ab, speichert sie verschlüsselt in der Datenbank und zeigt sie den Teilnehmer:innen im Browser. In deinem Google-Bereich legt es Konten an und löscht sie wieder."></p>

Alles läuft bei dir: deine Domain, dein Webhosting, dein Google-Bereich. Es gibt keinen zentralen Dienst, über den Daten
laufen. Mehr dazu: [Aufbau](docs/architektur.md).

## Selbst betreiben

**Das brauchst du:** Webhosting mit PHP ab 8.5 und MariaDB oder MySQL, eine eigene Domain mit Sammelpostfach und einen
kostenlosen Google-Bereich.

| Schritt | Anleitung |
|---|---|
| 1. Postfach anlegen | [Postfach einrichten](docs/postfach-einrichten.md) |
| 2. Google vorbereiten, einige Tage Vorlauf einplanen | [Google einrichten](docs/google-einrichtung.md) |
| 3. malziMAIL hochladen und einrichten | [Installation](docs/installation.md) |
| 4. Eigene Angaben eintragen | [Impressum, Datenschutz und AGB](docs/rechtstexte.md) |

<picture><source media="(max-width: 600px)" srcset="docs/bilder/handy-einrichtung.png"><img src="docs/bilder/einrichtung.png" width="640" alt="Schritt 2 der Einrichtung: Postfach"></picture>

Wenig technische Erfahrung? Eine KI kann dich [Schritt für Schritt begleiten](docs/installation-mit-ki.md).

> **Verantwortung:** malziMAIL wird ohne Betreiberdaten ausgeliefert. Wer eine Instanz betreibt, ist selbst für Impressum,
> Datenschutz und AGB verantwortlich.

## Sicherheit und Datenschutz

- Mail-Inhalte und Zugangsdaten sind mit AES-256-GCM verschlüsselt, das Admin-Passwort liegt nur als Argon2id-Prüfwert vor.
- Fremde Mails werden in einem abgeschotteten Rahmen ohne Skripte gezeigt und verraten dem Absender nicht, dass sie geöffnet
  wurden.
- Keine Werbung, keine Statistik-Dienste, keine Schriften oder Skripte von fremden Servern.

Alle Maßnahmen, bewusste Entscheidungen und Grenzen: [Sicherheit](docs/sicherheit.md). Eine Lücke gefunden? Bitte
[vertraulich melden](SECURITY.md).

## Technik und Qualität

PHP ohne Framework, zwei Laufzeit-Bibliotheken, JavaScript ohne Build-Schritt. Jede Änderung durchläuft statische Analyse auf der
strengsten Stufe, automatische Tests gegen eine echte Datenbank, einen vollständigen Durchlauf in einem echten Browser samt
Barrierefreiheit und eine Suche nach versehentlich gespeicherten Geheimnissen. Was gemessen wurde und mit welchem Ergebnis,
steht in den [Nachweisen](docs/nachweise.md).

## Was es nicht ist

- **Kein dauerhaftes Postfach.** Mails lassen sich nur empfangen, nicht verschicken, und verschwinden nach dem Workshop.
- **Kein öffentlicher Wegwerf-Dienst.** Ohne Workshop-Link bekommt niemand eine Adresse.
- **Keine Verwaltung mehrerer Trainer:innen.** Eine Instanz, ein Betreiber, ein Workshop zur selben Zeit.

## Mitmachen

Fehler, Ideen und Verbesserungen sind willkommen: [Mitmachen](CONTRIBUTING.md) · [Hilfe bekommen](SUPPORT.md) ·
[Verhaltenskodex](CODE_OF_CONDUCT.md) · [Änderungen](CHANGELOG.md)

## Lizenz

Der Code steht unter der [MIT-Lizenz](LICENSE), © 2026 Christoph Krieger (malziland – learning | training | consulting e.U.).
Namen, Logos und Markendateien von malziland und malziMAIL sind ausgenommen, siehe [TRADEMARKS.md](TRADEMARKS.md).
Verwendete Bausteine: [THIRD-PARTY-LICENSES.md](THIRD-PARTY-LICENSES.md).

Die Software wird ohne Gewährleistung bereitgestellt. Die mitgelieferten Rechtstexte sind Vorlagen und ersetzen keine
Rechtsberatung.
