# Design

malziMAIL folgt dem malziland Design System 2027. Alle Werte und gemeinsamen Teile (Farben, Abstände, Kopf, Footer,
Karten, Knöpfe) stehen nur in `server/public/tokens.css`.

- **Farben nach Bedeutung:** Teal für Text-Akzente und alles Positive, nie Grün. Gelb heißt gestoppt, Rot heißt Fehler,
  Rost steht für Löschen und Stoppen.
- **Schrift:** Poppins in 400 und 700, selbst gehostet.
- **Hell ist Standard**, Dunkel über den Umschalter (`data-theme="dark"`, gespeichert als `ml_theme`).
- **Kein Inline-Code.** Einzige Ausnahme ist das kleine Skript für die Ansicht. Es steht wortgleich in drei Vorlagen:
  `templates/theme-init.html`, `templates/app.html` und `templates/landing.html`. Ändere es immer in allen dreien und
  berechne den Hash in `src/Http/SecurityHeaders.php` neu. Sonst blockiert der Browser das Skript.
- **Marke:** Der Name wird „malziMAIL“ geschrieben. Das m-Wasserzeichen und „powered by malziland“ stehen auf jeder
  Instanz. Rechte: [TRADEMARKS.md](../TRADEMARKS.md).
