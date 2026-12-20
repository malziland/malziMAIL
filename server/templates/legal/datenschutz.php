<h1>Datenschutz</h1>
<p class="legal__subtitle">Verständlich erklärt · Stand: <?= $e($c['legalDate']) ?></p>

<div class="legal__highlight">
  <p><strong><?= $e($c['serviceName']) ?></strong> ist ein interner Mail-Dienst für Bildungs-Workshops. Empfangene Mails werden ausschließlich auf dem Webhosting von <?= $e($c['host']) ?> gespeichert. Beendet die Workshop-Leitung den Workshop, werden alle Mails sofort gelöscht. Sonst sind sie spätestens nach <?= $e($c['hours']) ?> Stunden nicht mehr abrufbar und werden beim nächsten Aufräumen gelöscht.</p>
</div>

<section>
  <h2>Verantwortlicher</h2>
  <p><?= $e($c['name']) ?><?php if ($c['name'] !== $c['owner']) : ?>, <?= $e($c['role']) ?> <?= $e($c['owner']) ?><?php endif ?>. Alle Kontaktdaten findest du im <a href="/impressum">Impressum</a>.</p>
  <p>Datenschutz-Kontakt: <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a></p>
</section>

<section>
  <h2>Was passiert konkret?</h2>
  <ol>
    <li><strong>Du öffnest einen Workshop-Link.</strong> Du bekommst eine zufällige Mail-Adresse zugewiesen (z. B. <code><?= $c['google'] ? 'fuchs2407' : 'ws-abc12345' ?>@<?= $e($c['mailDomain']) ?></code>). Gespeichert werden die Adresse, der Zeitpunkt und der Workshop-Link. Nach deinem Namen fragen wir nicht. Der Webhoster hält außerdem fest, dass deine IP-Adresse die Seite aufgerufen hat, siehe „Server-Protokoll“.</li>
    <li><strong>Du nutzt die Adresse bei einem externen Dienst.</strong> Was du dort tust, liegt außerhalb des Verantwortungsbereichs von <?= $e($c['serviceName']) ?>.</li>
    <li><strong>Mails kommen an.</strong> Ein Sammelpostfach nimmt die Mails an deine temporäre Adresse entgegen. <?= $e($c['serviceName']) ?> holt sie dort ab, speichert Absender, Empfangszeit, Betreff und Inhalt in der Datenbank (Betreff und Inhalt verschlüsselt) und löscht sie aus dem Sammelpostfach. Das dauert normalerweise wenige Sekunden. Bei einer Störung bleibt die Mail im Sammelpostfach und wird später erneut abgeholt. Ist keine Seite offen, geschieht es spätestens beim täglichen Aufräumen. Anhänge werden nicht gespeichert.</li>
    <li><strong>Dein Browser zeigt die Mails an.</strong> Er fragt dafür alle paar Sekunden beim Server nach. Der Inhalt einer Mail erscheint in einem abgeschotteten Rahmen, in dem keine Skripte laufen.</li>
    <li><strong>Spätestens nach <?= $e($c['hours']) ?> Stunden ist Schluss</strong>, früher, sobald die Workshop-Leitung den Workshop beendet. Deine Adresse ist dann abgelaufen und der Posteingang nicht mehr abrufbar. Was danach noch gespeichert bleibt, steht unter „Speicherdauer“.</li>
  </ol>
</section>

<section>
  <h2>Was bei uns nicht existiert</h2>
  <div class="legal__highlight">
    <ul>
      <li><strong>Kein <?= $e($c['serviceName']) ?>-Konto.</strong> Du wählst kein Passwort und meldest dich beim Mail-Dienst nicht an.<?php if ($c['google']) : ?> Deine temporäre Adresse ist zugleich dein <strong>Wegwerf-Google-Login</strong> für Gemini und NotebookLM, siehe „Wer ist beteiligt?“.<?php endif ?></li>
      <li><strong>Kein Tracking.</strong> Kein Analytics, kein Facebook Pixel, kein Google Tag Manager und keine Cookies dafür. Was dein Browser speichert, steht unter „Cookies und Browserspeicher“.</li>
      <li><strong>Keine Namensliste.</strong> Wir fragen nicht nach deinem Namen und speichern nicht, wer welche Adresse bekommen hat. Eine Mail kann aber Angaben über dich enthalten, zum Beispiel deinen Namen.</li>
      <li><strong>Keine Werbung, kein Datenverkauf, keine Analyse der Mail-Inhalte.</strong></li>
    </ul>
  </div>
</section>

<section>
  <h2>Server-Protokoll</h2>
  <p>Der Webhoster <?= $e($c['host']) ?> protokolliert jeden Aufruf dieser Seite für begrenzte Zeit, um Störungen und Angriffe zu erkennen. Im Protokoll können die IP-Adresse, der Zeitpunkt, die aufgerufene Seite und Angaben zum Browser stehen, beim Öffnen des Workshop-Links auch dieser Link. Deine Mail-Adresse steht dort nicht. Über den Zeitpunkt des Aufrufs ließe sich aber ein Bezug zwischen einer IP-Adresse und einer Wegwerf-Adresse herstellen. Wie lange das Protokoll gespeichert wird und ob IP-Adressen gekürzt werden, bestimmt der Webhoster.</p>
  <p><?= $e($c['serviceName']) ?> selbst speichert eine IP-Adresse nur, wenn sich jemand am Admin-Bereich anmelden will. Das bremst das Erraten des Passworts. Nach einer Stunde wird sie beim nächsten Aufräumen gelöscht.</p>
</section>

<section>
  <h2>Wer ist beteiligt?</h2>
  <table>
    <thead>
      <tr><th>Dienst</th><th>Was er bekommt</th><th>Betreiber</th></tr>
    </thead>
    <tbody>
      <tr>
        <td>Webhosting mit Datenbank und E-Mail-Postfach</td>
        <td>Empfängt Mails an <code>*@<?= $e($c['mailDomain']) ?></code> und speichert vergebene Adressen mit Zeitpunkten und Workshop-Link sowie empfangene Mails. Führt das Server-Protokoll mit IP-Adressen.</td>
        <td><?= $e($c['host']) ?></td>
      </tr><?php if ($c['google']) : ?>
      <tr>
        <td>Google Cloud Identity / Admin SDK</td>
        <td>Für jede teilnehmende Person wird ein <strong>temporäres Google-Konto</strong> angelegt. Google bekommt dafür die temporäre Adresse als Login, den Anzeigenamen „Workshop“ mit dem Namen vor dem @ und das Passwort. Nutzt du das Konto, erfährt Google auch deine IP-Adresse und was du dort tust.</td>
        <td>Google Cloud EMEA Limited (Irland), Verarbeitung auch durch Google LLC (USA), siehe „Das Rechtliche“</td>
      </tr><?php endif ?>
    </tbody>
  </table>
</section>

<?php if ($c['google']) : ?><section>
  <h2>Gemini und NotebookLM</h2>
  <p>Mit deinem Wegwerf-Google-Konto kannst du Gemini und NotebookLM verwenden. Ob du das tust und was du dort eingibst, entscheidest du selbst. Beide Dienste betreibt Google (in Europa: Google Ireland Limited) nach eigenen Regeln. <?= $e($c['serviceName']) ?> bekommt davon nichts mit.</p>
  <ul>
    <li><strong>Gemini:</strong> Google kann deine Chats von Menschen prüfen lassen und zur Verbesserung seiner Dienste verwenden. Geprüfte Chats bewahrt Google getrennt vom Konto bis zu drei Jahre auf, also auch dann noch, wenn dein Wegwerf-Konto schon gelöscht ist.</li>
    <li><strong>NotebookLM</strong> (heißt bei Google auch „Gemini Notebook“): Google verwendet deine Daten laut eigener Angabe nicht zum Training, außer du gibst eine Rückmeldung ab. Dann kann Google den ganzen Verlauf samt deinen Dateien ansehen.</li>
  </ul>
  <div class="legal__highlight">
    <p><strong>Gib dort nichts Persönliches oder Vertrauliches ein</strong>, weder über dich noch über andere.</p>
  </div>
  <p>Das Passwort ist der Teil deiner Adresse vor dem @. Wer die Adresse kennt, kann sich damit bei Google anmelden, solange das Konto besteht. Speichere dort deshalb nichts Persönliches.</p>
  <p>Mehr dazu bei Google: <a href="https://support.google.com/gemini/answer/13594961?hl=de" target="_blank" rel="noopener">Datenschutz bei Gemini</a>, <a href="https://support.google.com/notebooklm/answer/16337734?hl=de" target="_blank" rel="noopener">NotebookLM mit einem Arbeitskonto</a>. Ab welchem Alter du die Dienste verwenden darfst, steht in den <a href="/nutzungsbedingungen">Nutzungsbedingungen</a>.</p>
</section>

<?php endif ?><section>
  <h2>Das Rechtliche</h2>
  <p>Wir verarbeiten deine Daten auf diesen Grundlagen:</p>
  <ul>
    <li><strong>Mail-Adresse und empfangene Mails:</strong> unser berechtigtes Interesse, Workshops anzubieten, in denen niemand die eigene Mail-Adresse hergeben muss (Art. 6 Abs. 1 lit. f DSGVO).</li>
    <?php if ($c['google']) : ?><li><strong>Wegwerf-Google-Konto:</strong> unser berechtigtes Interesse, Übungen mit Google-Diensten ohne private Konten zu ermöglichen (Art. 6 Abs. 1 lit. f DSGVO). Ob du das Konto verwendest, entscheidest du selbst.</li>
    <?php endif ?><li><strong>Dauerhaft gespeicherte Adressen:</strong> unser berechtigtes Interesse, dass niemand die Adresse einer anderen Person und damit deren Mails bekommt (Art. 6 Abs. 1 lit. f DSGVO).</li>
    <li><strong>Server-Protokoll und Schutz der Admin-Anmeldung:</strong> unser berechtigtes Interesse an einem sicheren Betrieb (Art. 6 Abs. 1 lit. f DSGVO).</li>
    <li><strong>Teilnehmer:innen unter 14 Jahren:</strong> die Einwilligung der Erziehungsberechtigten (Art. 6 Abs. 1 lit. a DSGVO). Die Workshop-Leitung holt sie vorher ein.</li>
  </ul>
  <p>Niemand ist verpflichtet, seine Daten anzugeben. Ohne die Verarbeitung bekommst du aber keine Workshop-Adresse. Entscheidungen, die ein Programm allein über dich trifft, gibt es nicht.</p>
  <p><strong><?= $e($c['host']) ?></strong> betreibt das Webhosting und verarbeitet die Daten als <strong>Auftragsverarbeiter</strong> (Art. 28 DSGVO).</p>
  <?php if ($c['google']) : ?><p>Auch für das Anlegen und Löschen der Konten ist Google unser Auftragsverarbeiter: <strong>Google Cloud EMEA Limited (Irland)</strong>, unterstützt von Google LLC in den USA. Damit können Daten in ein <strong>Land außerhalb der EU</strong> gelangen. Google ist im EU-US Data Privacy Framework zertifiziert, ergänzend gelten Standardvertragsklauseln (Art. 46 DSGVO). Für das, was du in Gemini und NotebookLM tust, gelten die eigenen Regeln von Google.</p><?php endif ?>
</section>

<section>
  <h2>Speicherdauer</h2>
  <p>Beendet die Workshop-Leitung den Workshop, werden alle Mails<?php if ($c['google']) : ?> und Google-Konten<?php endif ?> sofort gelöscht. Mails, die gerade erst im Sammelpostfach eingetroffen sind, werden beim nächsten Abholen gelöscht. Läuft eine Adresse vorher ab, passiert das beim nächsten Aufräumen. Aufgeräumt wird, wenn jemand die Seite aufruft, und zusätzlich einmal am Tag.</p>
  <ul>
    <li><strong>Empfangene Mails:</strong> abrufbar bis zum Ende des Workshops, höchstens <?= $e($c['hours']) ?> Stunden ab Vergabe der Adresse.</li>
    <?php if ($c['google']) : ?><li><strong>Google-Konto:</strong> so lange wie die Adresse. Ist Google beim Löschen nicht erreichbar, wird es beim Aufräumen erneut versucht. Nach dem Löschen kann sich niemand mehr damit anmelden. Google hebt das gelöschte Konto intern noch <a href="https://knowledge.workspace.google.com/admin/users/restore-a-recently-deleted-user?hl=de" target="_blank" rel="noopener">bis zu 20 Tage</a> auf. Danach ist es endgültig gelöscht.</li>
    <?php endif ?><li><strong>Vergebene Adressen:</strong> dauerhaft, aber ohne Mails und ohne Passwort. Gespeichert bleiben die Adresse, die Zeitpunkte von Vergabe, Ablauf und erster Mail sowie der Workshop-Link. Der Grund: Viele Dienste verknüpfen eine Adresse mit genau einem Konto. Deshalb darf keine Adresse ein zweites Mal vergeben werden.</li>
    <li><strong>Antwort auf deine Adressanfrage:</strong> verschlüsselt, bis zum Ende des Workshops oder bis zum ersten Aufräumen nach einer Stunde. So bekommst du bei einer gestörten Verbindung dieselbe Adresse noch einmal.</li>
    <li><strong>Server-Protokoll und Sicherungen des Webhosters:</strong> so lange, wie der Webhoster es festlegt.</li>
    <li><strong>Einstellungen des Betreibers,</strong> zum Beispiel der Zugang zum Postfach: solange der Dienst betrieben wird.</li>
  </ul>
</section>

<section>
  <h2>Cookies und Browserspeicher</h2>
  <p><?= $e($c['serviceName']) ?> speichert in deinem Browser nur, was für den Betrieb nötig ist. Nichts davon dient der Werbung oder der Beobachtung.</p>
  <ul>
    <li><strong>Cookie <code>mzm_t</code>:</strong> dein Workshop-Link, damit du nach dem Schließen der Seite wieder hineinkommst. Gilt <?= $e($c['hours']) ?> Stunden ab dem letzten Öffnen der Seite.</li>
    <li><strong>Browserspeicher (<code>localStorage</code>):</strong> der Workshop-Link, deine zuletzt verwendete Adresse<?php if ($c['google']) : ?> samt Google-Login und Passwort oder dem Grund, warum es keinen Google-Login gibt<?php endif ?>, die gewählte Ansicht (hell oder dunkel) und eine Versionsnummer der Seite. Bis deine Adresse geladen ist, kommt eine Zufallsnummer dazu. Endet der Workshop, während die Seite offen ist, entfernt sie Workshop-Link, Adresse und Login selbst. Alles andere bleibt, bis du die Websitedaten im Browser löschst.</li>
    <li><strong>Nur für den Betreiber:</strong> im Admin-Bereich <code>mzm_admin</code> (Anmeldung, 30 Tage) und <code>mzm_known</code> (erkennt den Browser bei der nächsten Anmeldung, ein Jahr), während der Einrichtung <code>mzm_setup</code> (24 Stunden).</li>
  </ul>
  <p>Adresse und Workshop-Link sendet der Browser nur an <?= $e($c['serviceName']) ?>, um deinen Posteingang zu laden. An einem gemeinsam genutzten Gerät lösche am Ende die Websitedaten im Browser.</p>
</section>

<section>
  <h2>Workshops</h2>
  <p><?= $e($c['serviceName']) ?> ist für den Einsatz in <strong>Bildungs-Workshops</strong> gedacht. Die zugeteilten Mail-Adressen sind nicht für die langfristige oder geschäftliche Kommunikation geeignet. Die Verantwortung für die Aufklärung der Teilnehmer:innen über Zweck und Funktionsweise des Dienstes liegt bei der durchführenden Person.</p>
</section>

<section>
  <h2>Deine Rechte</h2>
  <p>Schreib uns an <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a> und nenne dabei deine Wegwerf-Adresse. Wir wissen nicht, wem welche Adresse gehört, und finden deine Daten nur über sie.</p>
  <ul>
    <li><strong>Auskunft</strong> (Art. 15 DSGVO): Du erfährst, was zu deiner Adresse gespeichert ist.</li>
    <li><strong>Berichtigung</strong> (Art. 16 DSGVO): Falsche Angaben über dich lässt du berichtigen.</li>
    <li><strong>Löschung</strong> (Art. 17 DSGVO): Mails<?php if ($c['google']) : ?> und Google-Konten<?php endif ?> löschen wir, indem wir den Workshop beenden. Das geht nur für alle Teilnehmer:innen gemeinsam und wirkt sofort. Ohne dein Zutun endet deine Adresse nach höchstens <?= $e($c['hours']) ?> Stunden. Verlangst du auch die Löschung der dauerhaft gespeicherten Adresse, prüfen wir das im Einzelfall.</li>
    <li><strong>Einschränkung</strong> (Art. 18 DSGVO): Unter bestimmten Voraussetzungen dürfen wir deine Daten nur noch aufbewahren, zum Beispiel während wir einen Widerspruch prüfen.</li>
    <li><strong>Datenübertragbarkeit</strong> (Art. 20 DSGVO): Dieses Recht gilt für Daten, die wir mit Einwilligung oder aufgrund eines Vertrags verarbeiten. Kopiere Mails, die du behalten willst, vor dem Ende des Workshops selbst heraus.</li>
    <li><strong>Einwilligung widerrufen</strong> (Art. 7 Abs. 3 DSGVO): Eine Einwilligung kann jederzeit für die Zukunft widerrufen werden.</li>
    <li><strong>Beschwerde</strong> (Art. 77 DSGVO): Österreichische Datenschutzbehörde, Barichgasse 40–42, 1030 Wien (<a href="https://dsb.gv.at" target="_blank" rel="noopener">dsb.gv.at</a>)</li>
  </ul>
  <div class="legal__highlight">
    <p><strong>Widerspruch (Art. 21 DSGVO):</strong> Du kannst der Verarbeitung, die sich auf unser berechtigtes Interesse stützt, jederzeit aus Gründen widersprechen, die sich aus deiner besonderen Situation ergeben. Schreib uns dazu. Ist dein Widerspruch berechtigt, beenden wir den Workshop und löschen damit deine Mails<?php if ($c['google']) : ?> und dein Google-Konto<?php endif ?> sofort. Für die dauerhaft gespeicherte Adresse prüfen wir ihn gesondert.</p>
  </div>
</section>

<section>
  <h2>Hinweis zu eingehenden Mails</h2>
  <p>Du nutzt <?= $e($c['serviceName']) ?> auf eigene Verantwortung. Sicherheitskritische Vorgänge (Passwort-Resets, Banking-Bestätigungen, behördliche Mitteilungen) sollten <strong>nicht über eine temporäre Workshop-Adresse</strong> abgewickelt werden, da der Posteingang von allen einsehbar ist, die die Adresse und den Workshop-Link kennen.</p>
</section>
