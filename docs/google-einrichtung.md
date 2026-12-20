# Google einrichten

malziMAIL legt für jede teilnehmende Person ein Wegwerf-Konto bei Google an. Dafür brauchst du einmalig einen
eigenen, kostenlosen Google-Bereich und eine Schlüsseldatei. Am Ende hast du drei Angaben für die Einrichtung:
**Admin-Konto**, **Konto-Domain** und **Schlüsseldatei**.

**Plane einige Tage ein.** Google braucht bis zu 72 Stunden, um deine Domain zu bestätigen, und danach manchmal noch
bis zu 24 Stunden, bis Gemini und die Freigabe aus Schritt 5 wirken.

Google ändert Menüs gelegentlich. Findest du einen Punkt nicht, hilft die Suche oben auf der jeweiligen Seite.
Stand der Links: 20.12.2026.

## 1. Google-Bereich anlegen (Cloud Identity Free)

1. Öffne die [Anmeldung für Cloud Identity Free](https://workspace.google.com/gcpidentity/signup?sku=identitybasic).
   Nimm genau diesen Link, er führt zur kostenlosen Ausgabe.
2. Gib Name, Firma, Land und eine E-Mail-Adresse an, die du schon hast. Sie dient nur als Notfall-Kontakt.
3. Trage deine Domain ein, dieselbe wie für die Mails.
4. Lege das Admin-Konto fest, zum Beispiel `admin@deine-domain.at`. **Das ist später dein „Google-Admin-Konto“.**

Offizielle Hilfe: [Cloud Identity einrichten](https://docs.cloud.google.com/identity/docs/how-to/set-up-cloud-identity-admin)

## 2. Domain bestätigen

1. Öffne die [Admin-Konsole](https://admin.google.com) und melde dich mit dem neuen Admin-Konto an.
2. Gehe zu **Konto → Domains → Domains verwalten** und starte die Bestätigung. Kopiere den Text, der mit
   `google-site-verification=` beginnt.
3. Lege bei dem Anbieter, der die DNS-Einstellungen deiner Domain verwaltet, einen neuen Eintrag an:
   Typ **TXT**, Name **@** (oder leer), Wert der kopierte Text.
4. Zurück bei Google auf **Bestätigen** klicken. Es kann bis zu 72 Stunden dauern, bis Google den Eintrag findet.

> **Die MX-Einträge nicht ändern**, auch wenn Google es vorschlägt. Sonst landen die Mails bei Google statt in
> deinem Sammelpostfach, und malziMAIL empfängt nichts mehr.

Offizielle Hilfe: [Domain für Cloud Identity bestätigen](https://docs.cloud.google.com/identity/docs/how-to/verify-domain)

## 3. Gemini und NotebookLM einschalten

1. Öffne die [Einstellungen der Gemini-App](https://admin.google.com/ac/managedsettings/47208553126). Schalte den
   Dienst für alle ein und erlaube unter **Nutzerzugriff** die Nutzung unabhängig von der Lizenz.
2. Öffne die [Einstellungen von NotebookLM](https://admin.google.com/ac/managedsettings/692380834322) (heißt bei
   Google inzwischen auch „Gemini Notebook“) und schalte den Dienst für alle ein.

Bei Gemini kann es bis zu 24 Stunden dauern, bis die Änderung wirkt.

Offizielle Hilfe: [Gemini](https://knowledge.workspace.google.com/admin/gemini/turn-the-gemini-app-on-or-off) ·
[NotebookLM](https://knowledge.workspace.google.com/admin/users/access/turn-notebooklm-on-or-off-for-users)

### Wer darf die Dienste verwenden?

Die Wegwerf-Konten sind für Google Arbeitskonten ohne Workspace-Lizenz. Google prüft das Alter der Teilnehmer:innen
dabei nicht. Darauf musst du als Betreiber achten:

| Alter (Österreich) | Gemini | NotebookLM |
|---|---|---|
| ab 18 | ja | ja |
| 14 bis 17 | **nein** | ja, einzelne Funktionen erst ab 18 |
| unter 14 | **nein** | **nein**, nur die Mail-Adresse, und nur mit Einwilligung der Eltern |

- **Gemini** ist mit einem Arbeitskonto [erst ab 18](https://support.google.com/gemini/answer/14620100?hl=de) erlaubt.
  Für Jüngere braucht es Schulkonten (Google Workspace for Education). Sind deine Workshops nur für Minderjährige,
  lass Gemini ausgeschaltet.
- **NotebookLM** ist [ab dem Alter erlaubt, ab dem man in deinem Land selbst zustimmen darf](https://support.google.com/notebooklm/answer/16164461?hl=de).
  In Österreich sind das 14 Jahre ([§ 4 Abs. 4 DSG](https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10001597)),
  in Deutschland 16.
- **Zustimmung:** Google verlangt, dass du [das Einverständnis deiner Teilnehmer:innen](https://workspace.google.com/terms/additional_services/)
  einholst, bevor sie Gemini oder NotebookLM verwenden.
- **Unter 14:** Das Google-Konto entsteht automatisch für alle. Sag Jüngeren, dass sie sich damit nicht anmelden und nur
  die Mail-Adresse verwenden. Auch dafür brauchst du vorher die Einwilligung der Eltern.
- **Datenschutz:** Chats mit Gemini können bei diesen Konten von Menschen geprüft werden. Nichts Persönliches eingeben.
- **Nicht weiterverkaufen:** Biete deinen Workshop an, aber nie die Google-Konten selbst.

## 4. Schlüsseldatei erstellen

Melde dich überall mit dem neuen Admin-Konto an.

1. **Projekt:** [Neues Projekt anlegen](https://console.cloud.google.com/projectcreate), Name zum Beispiel „malzimail“.
   ([Hilfe](https://developers.google.com/workspace/guides/create-project))
2. **Schnittstelle:** [Admin SDK API öffnen](https://console.cloud.google.com/apis/library/admin.googleapis.com),
   oben das neue Projekt wählen, **Aktivieren** klicken. ([Hilfe](https://developers.google.com/workspace/guides/enable-apis))
3. **Dienstkonto:** [Dienstkonten öffnen](https://console.cloud.google.com/iam-admin/serviceaccounts), ein neues
   erstellen, keine Rolle vergeben. Das Dienstkonto öffnen und auf dem Tab **Details** die **Eindeutige ID** notieren,
   eine lange Zahl. In Schritt 5 heißt dieselbe Zahl **Client-ID**.
   ([Hilfe](https://knowledge.workspace.google.com/admin/users/create-a-service-account?hl=de))
4. **Schlüssel:** Im Dienstkonto unter **Schlüssel** einen neuen Schlüssel vom Typ **JSON** erstellen. Die Datei wird
   heruntergeladen. ([Hilfe](https://docs.cloud.google.com/iam/docs/keys-create-delete))

Die Datei ist wie ein Passwort: nicht weitergeben, nicht ins Internet stellen. Lösche sie von deinem Computer, sobald
die Einrichtung abgeschlossen ist.

### Google verweigert die Schlüsseldatei

Erscheint die Meldung, dass das Erstellen von Schlüsseln deaktiviert ist? Google sperrt das bei Bereichen, die seit
3. Mai 2024 angelegt wurden, von Haus aus. So hebst du die Sperre nur für dein Projekt auf:

1. Öffne [IAM](https://console.cloud.google.com/iam-admin/iam), wähle oben deine **Organisation** (deine Domain, nicht
   das Projekt) und gib deinem Admin-Konto zusätzlich die Rolle **Administrator für Organisationsrichtlinien**
   (Organization Policy Administrator).
2. Öffne die [Organisationsrichtlinien](https://console.cloud.google.com/iam-admin/orgpolicies) und wähle oben dein
   **Projekt**.
3. Suche nach `disableServiceAccountKeyCreation`. Es kann zwei Einträge geben, mit und ohne `managed` im Namen.
   Ändere jeden, der als aktiv angezeigt wird.
4. Klicke auf **Richtlinie verwalten**, wähle **Richtlinie der übergeordneten Ressource überschreiben**, füge eine
   Regel hinzu, stelle die Erzwingung auf **Aus** und speichere.
5. Warte etwa 15 Minuten und erstelle den Schlüssel noch einmal.

Diese Klickfolge ist aus der Google-Hilfe zusammengestellt und noch nicht an einem frischen Google-Bereich erprobt.
Offizielle Hilfe: [Einschränkungen für Dienstkonten](https://docs.cloud.google.com/resource-manager/docs/organization-policy/restricting-service-accounts) ·
[Richtlinien verwalten](https://docs.cloud.google.com/resource-manager/docs/organization-policy/creating-managing-policies)

## 5. Dienstkonto freigeben

1. Öffne die [domainweite Delegierung](https://admin.google.com/ac/owl/domainwidedelegation) und klicke auf
   **Neu hinzufügen**.
2. Trage bei **Client-ID** die lange Zahl ein, die du in Schritt 4 als **Eindeutige ID** notiert hast.
3. Trage bei den **OAuth-Bereichen** genau diese Zeile ein: `https://www.googleapis.com/auth/admin.directory.user`
4. Klicke auf **Autorisieren**. Das kann bis zu 24 Stunden brauchen, meist geht es schneller.

Offizielle Hilfe: [Domainweite Delegierung](https://knowledge.workspace.google.com/admin/apps/control-api-access-with-domain-wide-delegation?hl=de)

## Gut zu wissen

- **Anzahl der Konten:** Cloud Identity Free beginnt mit 50 Konten. Deine Grenze steht unter
  [Abos](https://admin.google.com/ac/billing/subscriptions). Mehr kannst du beim
  [Google-Support](https://support.google.com/a/contact/cloud_id_increase) anfragen.
  ([Hilfe](https://docs.cloud.google.com/identity/docs/how-to/how-licensing-works-for-cloud-identity))
- **Zweistufige Anmeldung:** Google verlangt sie für Admin-Konten. Richte sie gleich ein, sonst sperrt Google das
  Konto nach einer Frist aus. ([Hilfe](https://knowledge.workspace.google.com/admin/security/about-2sv-enforcement-for-admins))
- **Neue Schlüsseldatei später:** Schritt 4, Punkt 4 wiederholen und die Datei im Admin unter **Google-Zugang**
  hochladen. Den alten Schlüssel erst danach bei Google löschen.
