# malziMAIL betreiben

- **Ausprobieren:** Starte einen Workshop, öffne den Workshop-Link in einem privaten Fenster und schicke dir eine
  Probe-Mail.
- **Täglicher Cronjob:** Er löscht Abgelaufenes auch dann, wenn niemand die Seite besucht, und prüft die Verbindung zu
  Google. So richtest du ihn ein: [Installation, Schritt 5](installation.md#installieren).
- **Zugangsdaten ändern:** im Admin unter **Einstellungen**. Nur die Datenbank steht in der Datei `storage/config.php`.
- **Sicherung:** die Datenbank und der ganze Ordner `storage`. Ohne `storage/config.php` sind verschlüsselte Daten
  unlesbar. Sichere nur, wenn kein Workshop läuft. Sonst bleiben in der Sicherung Mails und Zugänge liegen, die nach dem
  Workshop gelöscht sein sollen. Hast du eine neue Sicherung, lösche die alten.
- **Neue Version:** Aktualisiere nur, wenn kein Workshop läuft, und mach vorher eine Sicherung. Entpacke die neue
  ZIP-Datei und lade alles über die alten Dateien hoch. Lösche auf dem Webspace nichts: Im Ordner `storage` liegen deine
  Zugangsdaten und deine Angaben für das Impressum, die in der ZIP-Datei nicht enthalten sind. Die Datenbank passt sich
  beim ersten Aufruf selbst an. Fehlt noch eine Datei, steht auf der Seite „Störung“, bis sie ganz oben ist.
  Möglicherweise musst du dich im Admin-Bereich neu anmelden.
- **Welche Version läuft?** Das steht auf dem Webspace in der Datei `VERSION`.
- **Umzug:** Dateien, Datenbank und `storage` mitnehmen, in `storage/config.php` die neuen Datenbank-Angaben eintragen.
- **Störung:** Sieh zuerst im Admin-Bereich unter **System-Check** nach. Dort siehst du auch, ob der Cronjob läuft.
  Genaueres steht in der Datei `storage/error.log`. Lässt sich eine Mail nicht speichern, bleibt sie im Sammelpostfach
  und wird immer wieder versucht, bis ihre Adresse abgelaufen oder der Workshop beendet ist. Erst dann wird sie gelöscht.
  Sofort verworfen werden nur Mails über 25 MiB. Beides steht im System-Check. War das Postfach selbst so lange nicht
  erreichbar, siehst du dort nur die Störung und nicht die einzelnen Mails.
