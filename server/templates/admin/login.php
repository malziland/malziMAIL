<h1>Admin</h1>
  <p class="muted">Gib einmal das Passwort ein – danach bleibst du 30 Tage angemeldet.</p>
  <div class="card">
    <form method="POST" action="/admin">
      <input type="text" name="username" value="admin" autocomplete="username" hidden>
      <label class="field-label" for="password">Passwort</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required autofocus class="input"<?php if ($error !== '') : ?> aria-invalid="true" aria-describedby="login-error"<?php endif ?>>
      <?php if ($error !== '') : ?><p class="form-error" id="login-error" role="alert"><?= $e($error) ?></p><?php endif ?>
      <p class="form-actions">
        <button class="btn btn--primary" type="submit">
          Anmelden
        </button>
      </p>
    </form>
  </div>
