<?= $include('admin/back-link') ?>
<h1>Admin-Passwort ändern</h1>
<?php if ($error !== '') : ?>
<div class="card alert-danger" role="alert"><p class="alert-danger__text"><strong>Nicht gespeichert, es gilt weiter das bisherige Passwort.</strong> <?= $e($error) ?></p></div>
<?php endif ?>
<div class="card setup-info">
  <p><strong>Wofür ist das?</strong> Mit diesem Passwort meldest du dich im Admin-Bereich an.</p>
  <p><strong>Was ist zu tun?</strong> Trage das bisherige und zweimal das neue Passwort ein. Es kann nicht per E-Mail zurückgesetzt werden, bewahre es also sicher auf.</p>
</div>
<div class="card">
  <form method="POST" action="/admin/password">
    <input type="text" name="username" value="admin" autocomplete="username" hidden>
    <?= $fields->input('current', 'Aktuelles Passwort', 'Das Passwort, mit dem du dich bisher anmeldest.', ['type' => 'password', 'autocomplete' => 'current-password']) ?>

    <?= $fields->input('password', 'Neues Passwort', 'Mindestens 10 Zeichen.', ['type' => 'password', 'autocomplete' => 'new-password', 'minlength' => '10']) ?>

    <?= $fields->input('password2', 'Neues Passwort wiederholen', 'Dasselbe Passwort noch einmal.', ['type' => 'password', 'autocomplete' => 'new-password', 'minlength' => '10']) ?>

    <p class="form-actions--row"><button class="btn btn--primary" type="submit">Speichern</button><a href="/admin" class="link-muted">Abbrechen</a></p>
  </form>
</div>
