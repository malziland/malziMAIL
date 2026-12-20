<?= $include('setup/head') ?>
<div class="card setup-info">
  <p class="setup-info__title">Wozu dieser Schritt?</p>
  <p class="setup-info__text">Mit diesem Passwort meldest du dich später im Admin-Bereich an. Dort startest und stoppst du deine Workshops. Nur wer es kennt, kommt hinein.</p>
  <p class="setup-info__title">So gehst du vor</p>
  <ol class="setup-steps">
    <li>Denk dir ein <strong>neues Passwort</strong> aus, das du sonst nirgends verwendest. Mehrere Wörter hintereinander sind sicher und leicht zu merken.</li>
    <li>Trage es zweimal ein, damit sich kein Tippfehler einschleicht.</li>
    <li>Speichere es in deinem Passwort-Manager oder schreibe es an einem sicheren Ort auf. Es kann nicht per E-Mail zurückgesetzt werden.</li>
  </ol>
</div>
<div class="card">
  <form id="setupPwForm" method="POST" action="/setup">
    <input type="text" name="username" value="admin" autocomplete="username" hidden>
    <input type="hidden" name="step" value="3">
    <?= $fields->input('password', 'Admin-Passwort', 'Mindestens 10 Zeichen.', ['type' => 'password', 'autocomplete' => 'new-password', 'minlength' => '10']) ?>

    <?= $fields->input('password2', 'Passwort wiederholen', 'Dasselbe Passwort noch einmal.', ['type' => 'password', 'autocomplete' => 'new-password', 'minlength' => '10']) ?>

    <p id="pw-mismatch" class="form-error pw-mismatch">Die beiden Passwörter stimmen nicht überein.</p>
    <p class="form-actions--row"><button class="btn btn--primary" type="submit">Passwort festlegen &amp; weiter</button><?= $include('setup/back') ?></p>
  </form>
  <p class="muted muted-note">Gespeichert wird nur ein Prüfwert. Das Passwort selbst kann niemand auslesen, auch du nicht.</p>
</div>
