<?= $include('admin/settings-head') ?>
<p>Aus diesem Postfach holt malziMAIL die Mails deiner Teilnehmer:innen. Hat sich etwas geändert, überschreibe es hier. Sonst musst du nichts tun.</p>
<div class="card">
  <form method="POST" action="/admin/mailbox">
    <?= $include('fields/mailbox-access') ?>
    <?= $fields->input('password', 'Passwort des Postfachs', 'Nur ausfüllen, wenn du ein neues hast. Leer bleibt das bisherige.', ['type' => 'password', 'autocomplete' => 'off', 'optional' => true]) ?>

    <p class="form-actions--row"><button class="btn btn--primary" type="submit">Prüfen und speichern</button><a href="/admin" class="link-muted">Abbrechen</a></p>
  </form>
  <p class="muted muted-note">malziMAIL probiert die Anmeldung zuerst aus. Klappt sie nicht, wird nichts geändert.</p>
</div>
<p class="muted"><a href="https://github.com/malziland/malziMAIL/blob/main/docs/postfach-einrichten.md" target="_blank" rel="noopener">Anleitung: Postfach einrichten</a></p>
