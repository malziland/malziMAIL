<ol class="setup-steps">
  <li>Öffne bei deinem Webhoster den Bereich <strong>E-Mail</strong> und lege für deine Domain ein neues Postfach an.</li>
  <li>Gib als Adresse einen Stern vor dem @ ein: <code>*@<?= $e($mailDomain) ?></code>. Bei manchen Hostern heißt das stattdessen „Catch-all“ oder „Sammelpostfach“.</li>
  <li>Vergib ein Passwort und notiere es für das Feld unten.</li>
  <li>Suche in der Hilfe deines Hosters den <strong>Posteingangs-Server für IMAP</strong>. Bei IONOS lautet er <code>imap.ionos.de</code>.</li>
</ol>
