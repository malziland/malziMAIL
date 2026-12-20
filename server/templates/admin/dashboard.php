<h1 class="visually-hidden">Admin-Bereich</h1>
<?php if ($flash !== '') : ?>
<div class="card alert-accent"><p class="alert-accent__text"><?= $e($flash) ?></p></div>
<?php endif ?>
<?= $include($link !== '' ? 'admin/workshop-running' : 'admin/workshop-idle') ?>
<div class="card">
  <h2 class="h2">Einstellungen</h2>
  <p class="muted"><?php if ($isMailboxDown) : ?><strong>Beim Mail-Empfang gibt es ein Problem.</strong> Was zu tun ist, steht unten im System-Check.<?php else : ?><strong>Alles ist eingerichtet, hier ist nichts zu tun.</strong> Ändere nur etwas, wenn einer dieser Fälle eintritt:<?php endif ?></p>
  <ul class="settings">
    <?php foreach ([
        ['mailbox', 'Postfach', 'Server, Benutzername oder Passwort haben sich geändert.'],
        ['google', 'Google-Zugang', 'Du hast eine neue Schlüsseldatei oder ein anderes Admin-Konto.'],
        ['password', 'Admin-Passwort', 'Du möchtest dich hier mit einem anderen Passwort anmelden.'],
    ] as [$path, $name, $reason]) : ?>
    <li>
      <div><h3><?= $e($name) ?></h3><p class="muted"><?= $e($reason) ?></p></div>
      <a class="btn" href="/admin/<?= $e($path) ?>" aria-label="<?= $e($name) ?> ändern">Ändern</a>
    </li>
    <?php endforeach ?>
  </ul>
</div>
<div class="card">
  <h2 class="h2">System-Check</h2>
  <dl class="kvp kvp--check">
    <?php foreach (['mail' => 'Mail-Empfang', 'google' => 'Google-Konten', 'encryption' => 'Verschlüsselung', 'cleanup' => 'Tägliches Aufräumen'] as $id => $label) : ?>
    <dt><?= $e($label) ?></dt><dd id="sc-<?= $e($id) ?>"><span class="gdot gdot--<?= $e($check[$id]->state) ?>"><?= $e($check[$id]->text) ?></span> <span class="muted"><?= $e($check[$id]->note) ?></span></dd>
    <?php endforeach ?>
  </dl>
</div>
<form method="POST" action="/admin/logout" class="admin-links">
  <button type="submit" class="link-muted link-button">Abmelden</button>
</form>
