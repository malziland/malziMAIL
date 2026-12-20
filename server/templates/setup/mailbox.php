<?= $include('setup/head') ?>
<div class="card setup-info">
  <p class="setup-info__title">Wozu dieser Schritt?</p>
  <p class="setup-info__text">Jede teilnehmende Person bekommt eine eigene Adresse, zum Beispiel <code>fuchs1234@<?= $e($mailDomain) ?></code>. Damit du diese Adressen nicht einzeln anlegen musst, nimmt ein einziges <strong>Sammelpostfach</strong> alle Mails an deine Domain an. malziMAIL holt sie dort ab und verteilt sie.</p>
  <p class="setup-info__title">So gehst du vor</p>
  <?= $include('guides/mailbox') ?>
</div>
<div class="card alert-danger">
  <p class="alert-danger__text"><strong>Wichtig:</strong> Nimm ein eigenes, leeres Postfach. malziMAIL löscht jede Mail aus diesem Postfach, sobald sie abgeholt ist. Verwende hier nie dein persönliches Postfach.</p>
</div>
<div class="card">
  <form method="POST" action="/setup">
    <input type="hidden" name="step" value="2">
    <?= $include('fields/mailbox-access') ?>
    <?= $include('fields/mailbox-password') ?>
    <p class="form-actions"><button class="btn btn--primary" type="submit">Postfach testen &amp; weiter</button></p>
  </form>
  <p class="muted muted-note">Das Passwort wird verschlüsselt gespeichert. Es wird keine Mail verschickt.</p>
</div>
<details class="card setup-help">
  <summary>Es klappt nicht?</summary>
  <ul>
    <li><strong>Anmeldung abgelehnt:</strong> Melde dich mit denselben Daten im Webmail deines Hosters an. Klappt es dort auch nicht, setze das Passwort neu.</li>
    <li><strong>Neues Postfach:</strong> Nach dem Anlegen kann es einige Minuten dauern, bis die Anmeldung möglich ist.</li>
    <li><strong>Mein Hoster erlaubt keinen Stern:</strong> Frage ihn nach einem „Catch-all-Postfach mit IMAP-Zugang“. Eine reine Weiterleitung reicht nicht.</li>
  </ul>
</details>
